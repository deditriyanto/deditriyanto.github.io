// Meneruskan alamat simulasi/app/... ke PHP yang berjalan di halaman simulasi, seolah-olah ada server.
const AKAR = new URL('./', self.location).pathname; // .../simulasi/
const APP = AKAR + 'app/';
const ASET_LMS = ['kelola.css', 'kelola.js', 'lembar.js', 'obe-server.js'];

self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (e) => e.waitUntil(self.clients.claim()));

self.addEventListener('fetch', (e) => {
  const u = new URL(e.request.url);
  if (u.origin !== self.location.origin || !u.pathname.startsWith(APP)) return;
  const nama = u.pathname.slice(APP.length) || 'kuliah.php';
  if (nama === 'kuliah.html' || nama === 'obe.html') e.respondWith(Response.redirect(APP + nama.replace('.html', '.php') + u.search, 302));
  else if (/^[a-z]+\.php$/.test(nama)) e.respondWith(jalankan(e.request, nama, u.search));
  else e.respondWith(fetch(nama.startsWith('aset/') && ASET_LMS.includes(nama.slice(5)) ? `${AKAR}../server/publik/${nama}` : `${AKAR}../${nama}`));
});

async function jalankan(req, nama, cari) {
  const isi = {
    nama, cari, metode: req.method, tubuh: req.method === 'GET' || req.method === 'HEAD' ? null : await req.arrayBuffer(),
    kepala: Object.fromEntries([...req.headers].filter(([k]) => ['content-type', 'x-simpan'].includes(k))),
  };
  const jendela = (await self.clients.matchAll({ type: 'window', includeUncontrolled: true })).filter((c) => [AKAR, AKAR + 'index.html'].includes(new URL(c.url).pathname));
  const jawab = await new Promise((beres) => {
    if (!jendela.length) { beres(null); return; }
    setTimeout(() => beres(null), 60000);
    // Hanya tab yang memegang simulasi yang menjawab.
    for (const c of jendela) {
      const s = new MessageChannel();
      s.port1.onmessage = (m) => beres(m.data);
      c.postMessage(isi, [s.port2]);
    }
  });
  if (!jawab) {
    return new Response(`<!DOCTYPE html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Simulasi LMS</title><p>Simulasi belum berjalan. <a href="${AKAR}" target="_top">Buka halaman simulasi</a>.</p></html>`, { status: 503, headers: { 'Content-Type': 'text/html; charset=utf-8' } });
  }
  if (jawab.ke) return Response.redirect(new URL(jawab.ke, self.location.origin + APP).href, 303);
  return new Response([204, 304].includes(jawab.kode) ? null : jawab.tubuh, { status: jawab.kode, headers: jawab.kepala });
}
