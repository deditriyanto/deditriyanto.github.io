// Halaman simulasi: menjalankan kode PHP dari folder server/ di browser, dengan database SQLite yang tersimpan di browser ini.
import { buatPhp } from './php/php.js';

// Tambahkan di sini bila ada berkas PHP baru di folder server/.
const BERKAS = {
  '../server/publik/': ['ai', 'berkas', 'dosen', 'kegiatan', 'keluar', 'kuliah', 'lms', 'muat', 'obe', 'periksa', 'sandi'].map((x) => `${x}.php`),
  '../server/aplikasi/': ['inti.php', 'lms.php', 'ai.php', 'skema.sql', 'isi-awal.sql'],
  './': ['simulasi.php', 'usulan.php', 'benih.php'],
};
const LETAK = { '../server/publik/': '/lms/publik/', '../server/aplikasi/': '/lms/aplikasi/', './': '/lms/simulasi/' };
const DB = '/lms/data/simulasi.db';
const LAMPIRAN = '/lms/aplikasi/berkas';
const PERAN = { DOSEN: 'lms.php?mk=1', SIM001: 'kuliah.php?mk=big-data', SIM002: 'kuliah.php?mk=big-data' };

const $ = (x) => document.querySelector(x);
const bingkai = $('iframe');
const kabar = $('#kabar');
let php;
let kuki = '';
let antre = Promise.resolve();
const urut = (f) => (antre = antre.then(f, f)); // PHP hanya bisa melayani satu permintaan pada satu waktu

/* Penyimpanan di browser */

const gudang = new Promise((beres, gagal) => {
  const r = indexedDB.open('simulasi-lms', 1);
  r.onupgradeneeded = () => r.result.createObjectStore('isi');
  r.onsuccess = () => beres(r.result);
  r.onerror = () => gagal(r.error);
}).catch(() => null); // mode privat tertentu: simulasi tetap jalan, tetapi tidak tersimpan
const simpanan = async (mode, f) => {
  const g = await gudang;
  if (!g) return undefined;
  return new Promise((beres, gagal) => {
    const t = g.transaction('isi', mode);
    const r = f(t.objectStore('isi'));
    t.oncomplete = () => beres(r.result);
    t.onerror = t.onabort = () => gagal(t.error);
  });
};
const simpan = async () => {
  const lampiran = {};
  for (const n of php.listFiles(LAMPIRAN)) lampiran[n] = php.readFileAsBuffer(`${LAMPIRAN}/${n}`);
  try {
    await simpanan('readwrite', (s) => s.put({ db: php.readFileAsBuffer(DB), lampiran }, 'lms'));
  } catch { kabar.textContent = 'Penyimpanan browser penuh, jadi perubahan terakhir tidak akan tersimpan.'; }
};

/* Menjalankan PHP */

const minta = async ({ nama, cari = '', metode = 'GET', tubuh = null, kepala = {} }) => {
  const h = await php.run({
    scriptPath: `/lms/publik/${nama}`, relativeUri: `/${nama}${cari}`, method: metode,
    headers: { host: location.host, ...kepala, ...(kuki && { cookie: kuki }) },
    ...(tubuh && { body: new Uint8Array(tubuh) }),
    $_SERVER: { REMOTE_ADDR: '127.0.0.1', QUERY_STRING: cari.slice(1), SCRIPT_NAME: `/${nama}` },
  });
  const kukiBaru = (h.headers['set-cookie'] || []).at(-1);
  if (kukiBaru) kuki = kukiBaru.split(';')[0];
  if (metode !== 'GET') await simpan();
  const hasil = { kode: h.httpStatusCode, kepala: {}, tubuh: h.bytes, ke: h.headers.location?.[0] };
  for (const k of ['content-type', 'content-disposition', 'x-content-type-options', 'referrer-policy', 'cache-control']) if (h.headers[k]) hasil.kepala[k] = h.headers[k][0];
  const csp = h.headers['content-security-policy']?.at(-1);
  if (csp) hasil.kepala['content-security-policy'] = csp.replace("frame-ancestors 'none'", "frame-ancestors 'self'");
  if (h.errors) console.warn(h.errors);
  return hasil;
};

const jalankanKode = async (kode) => {
  const h = await php.run({ code: `<?php define('APLIKASI', '/lms/aplikasi'); ${kode}` });
  if (h.exitCode || h.httpStatusCode >= 500) throw new Error(h.text + h.errors);
  return h;
};

const pilihPeran = (username, ke = PERAN[username]) => urut(async () => {
  const h = await jalankanKode(`require APLIKASI . '/inti.php'; mulai(); simpanSesi(kueri('SELECT * FROM pengguna WHERE username = ?', ['${username}'])->fetch());`);
  kuki = h.headers['set-cookie'].at(-1).split(';')[0];
  document.querySelectorAll('[data-peran]').forEach((b) => b.setAttribute('aria-pressed', String(b.dataset.peran === username)));
  bingkai.src = `app/${ke}`;
});

const isiAwal = async () => {
  if (php.fileExists(DB)) php.unlink(DB);
  for (const n of php.listFiles(LAMPIRAN)) php.unlink(`${LAMPIRAN}/${n}`);
  const h = await jalankanKode("require '/lms/simulasi/benih.php';");
  if (h.text !== 'siap') throw new Error(h.text);
  await simpan();
};

/* Memulai */

const unduhPhp = async () => {
  const h = await fetch('php/php.wasm.gz');
  if (!h.ok) throw new Error('php.wasm.gz');
  const total = Number(h.headers.get('content-length')) || 7e6;
  let sudah = 0;
  const alir = h.body.pipeThrough(new TransformStream({
    transform(x, c) {
      sudah += x.length;
      kabar.textContent = `Menyiapkan simulasi, ${Math.min(99, Math.round((sudah / total) * 100))}%. Kunjungan pertama mengunduh sekitar 7 MB.`;
      c.enqueue(x);
    },
  }));
  return new Response(alir.pipeThrough(new DecompressionStream('gzip'))).arrayBuffer();
};

const mulai = async () => {
  if (!('serviceWorker' in navigator) || !('DecompressionStream' in window) || !navigator.locks) {
    throw Object.assign(new Error(), { pesan: 'Browser ini belum mendukung simulasi. Pakai Chrome, Edge, Firefox, atau Safari versi terbaru, dan jangan memakai mode privat.' });
  }
  // Satu tab saja, supaya dua salinan data tidak saling menimpa.
  const dapat = await new Promise((beres) => {
    navigator.locks.request('simulasi-lms', { ifAvailable: true }, (kunci) => { beres(!!kunci); return kunci ? new Promise(() => {}) : undefined; });
  });
  if (!dapat) throw Object.assign(new Error(), { pesan: 'Simulasi sudah terbuka di tab lain. Lanjutkan di tab itu, atau tutup dulu lalu muat ulang halaman ini.' });

  const daftar = Object.entries(BERKAS).flatMap(([asal, nama]) => nama.map((n) => [asal + n, LETAK[asal] + n]));
  const [wasm, ...kode] = await Promise.all([unduhPhp(), ...daftar.map(async ([dari]) => {
    const h = await fetch(dari, { cache: 'no-cache' });
    if (!h.ok) throw new Error(`${dari}: ${h.status}`);
    return new Uint8Array(await h.arrayBuffer());
  })]);
  php = await buatPhp(wasm, { upload_max_filesize: '6M', post_max_size: '24M', memory_limit: '256M', 'session.save_path': '/lms/sesi', upload_tmp_dir: '/tmp' });
  ['/lms/publik', '/lms/simulasi', '/lms/data', '/lms/sesi', LAMPIRAN].forEach((d) => php.mkdirTree(d));
  daftar.forEach(([, ke], i) => php.writeFile(ke, kode[i]));
  php.writeFile('/lms/aplikasi/konfigurasi.php', "<?php return require '/lms/simulasi/simulasi.php';");

  const lama = await simpanan('readonly', (s) => s.get('lms')).catch(() => null);
  if (lama) {
    php.writeFile(DB, lama.db);
    Object.entries(lama.lampiran).forEach(([n, isi]) => php.writeFile(`${LAMPIRAN}/${n}`, isi));
  } else await isiAwal();

  navigator.serviceWorker.addEventListener('message', (e) => urut(async () => {
    try { e.ports[0].postMessage(await minta(e.data)); } catch (x) {
      console.error(x);
      e.ports[0].postMessage({ kode: 500, kepala: { 'content-type': 'text/plain; charset=utf-8' }, tubuh: 'Simulasi bermasalah. Muat ulang halaman, atau pakai tombol Atur ulang.' });
    }
  }));
  const r = await navigator.serviceWorker.register('sw.js', { updateViaCache: 'none' });
  const s = r.active || r.waiting || r.installing;
  if (s.state !== 'activated') await new Promise((beres) => s.addEventListener('statechange', () => s.state === 'activated' && beres()));

  await pilihPeran('DOSEN');
  kabar.textContent = '';
  document.body.classList.add('siap');
};

document.querySelectorAll('[data-peran]').forEach((b) => b.addEventListener('click', () => pilihPeran(b.dataset.peran)));
document.querySelectorAll('[data-ke]').forEach((a) => a.addEventListener('click', () => {
  $('#panduan').open = false;
  pilihPeran(a.dataset.sebagai, a.dataset.ke);
}));
$('#ai').addEventListener('change', (e) => urut(() => {
  const f = '/lms/data/salin-tempel';
  if (e.target.value === 'salin') php.writeFile(f, '1'); else if (php.fileExists(f)) php.unlink(f);
  bingkai.contentWindow.location.reload();
}));
$('#ulang').addEventListener('click', async () => {
  if (!confirm('Kembalikan simulasi ke data awal? Semua yang Anda coba di browser ini dihapus.')) return;
  try { await urut(isiAwal); await pilihPeran('DOSEN'); } catch (x) { gagal(x); }
});
const gagal = (x) => {
  console.error(x);
  document.body.classList.remove('siap');
  kabar.textContent = x.pesan || 'Simulasi gagal dimuat. Periksa koneksi internet, lalu muat ulang halaman ini.';
};
mulai().catch(gagal);
