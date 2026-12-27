// Menampilkan isi dari isi.js. Berkas ini biasanya tidak perlu diubah.
(() => {
  const $ = (s) => document.querySelector(s);
  const aman = (t) => String(t ?? '').replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);
  const isi = (s, html) => document.querySelectorAll(s).forEach((e) => { e.innerHTML = html; });
  const luar = (u) => (/^https?:/.test(u) ? ' target="_blank" rel="noopener"' : '');
  const link = (u, teks, label) => (u ? `<a href="${aman(u)}"${luar(u)}${label ? ` aria-label="${aman(label)}"` : ''}>${teks}</a>` : '');
  const { kontak, tautan, scopus, kuliah, publikasi } = ISI;

  const surel = kontak.email ? `<a href="mailto:${aman(kontak.email)}">${aman(kontak.email)}</a>` : '';
  const isiKontak = (s, html) => { const e = $(s); if (e && html) { e.hidden = false; e.lastElementChild.innerHTML = html; } };
  isiKontak('[data-email]', surel);
  isiKontak('[data-jam]', aman([kontak.jamKonsultasi, kontak.ruang].filter(Boolean).join(', ')));
  isi('[data-tanya]', surel ? `Ada pertanyaan? ${surel}` : '<a href="index.html#kontak">Kontak dan konsultasi</a>');

  const foto = $('[data-foto]');
  if (foto && ISI.foto) { foto.src = ISI.foto; foto.hidden = false; }

  isi('[data-tautan]', link(tautan.scopus, 'Scopus') + link(tautan.googleScholar, 'Google Scholar')
    + link(tautan.sinta, 'SINTA') + link(tautan.orcid, 'ORCID') + link(tautan.cv, 'Unduh CV'));

  const pub = (h) => (p) => {
    const volume = p.volume ? `, ${p.volume}${p.nomor ? `(${p.nomor})` : ''}` : '';
    const halaman = p.halaman ? `, ${/[–-]/.test(p.halaman) ? 'hlm. ' : ''}${p.halaman}` : '';
    const ket = [p.kuartil ? `Scopus ${p.kuartil}` : p.jenis === 'prosiding' ? 'Prosiding Scopus' : '', p.sitasi ? `${p.sitasi} sitasi` : ''].filter(Boolean);
    const doi = p.doi ? ` ${link(`https://doi.org/${p.doi}`, 'DOI', `DOI ${p.judul}`)}` : '';
    return `<li class="pub"><div><${h}${p.jenis === 'nasional' ? '' : ' lang="en"'}>${aman(p.judul)}</${h}><p class="redup">${aman(p.penulis)}</p><p>${aman(`${p.terbitan}${volume}${halaman}. ${p.tahun}.`)}${doi}</p></div><p class="redup">${ket.map((t) => `<span>${aman(t)}</span>`).join('<br>')}</p></li>`;
  };
  isi('[data-pilihan]', publikasi.filter((p) => p.jenis === 'jurnal').slice(0, 3).map(pub('h4')).join(''));
  document.querySelectorAll('[data-pub]').forEach((e) => {
    const daftar = publikasi.filter((p) => p.jenis === e.dataset.pub);
    e.innerHTML = daftar.map(pub('h3')).join('');
    e.parentElement.hidden = !daftar.length;
  });
  isi('[data-angka]', `<dl><div><dt>Dokumen</dt><dd>${aman(scopus.dokumen)}</dd></div><div><dt>Sitasi</dt><dd>${aman(scopus.sitasi)}</dd></div><div><dt>H-index</dt><dd>${aman(scopus.hIndex)}</dd></div></dl><p>Data Scopus per ${aman(scopus.tanggal)}</p>`);

  const wadah = $('[data-mk]');
  if (!wadah) return;

  const SIMPAN = 'mata-kuliah';
  let sudahMasuk = NIM.sidik.includes(sessionStorage.getItem(SIMPAN));

  const tampilMasuk = () => {
    document.title = 'Masuk ke mata kuliah | Dedi Triyanto';
    if (!NIM.sidik.length) {
      wadah.innerHTML = '<section class="wadah kosong"><h1>Mata kuliah</h1><p class="redup">Halaman mata kuliah sedang disiapkan. Nanti mahasiswa bisa masuk dengan NIM.</p><a href="index.html">Kembali ke beranda</a></section>';
      return;
    }
    wadah.innerHTML = `<section class="wadah dua masuk"><div><h1>Mata kuliah</h1><p class="redup">Halaman ini khusus mahasiswa. Masuk dengan NIM Anda.</p></div>
<form><label for="nim">NIM</label><input id="nim" name="nim" autocomplete="username" autocapitalize="characters" spellcheck="false" maxlength="40" required>
<label for="sandi">Password</label><input id="sandi" name="password" type="password" autocomplete="current-password" maxlength="100" required>
<p class="salah" role="alert"></p><button class="tombol">Masuk</button></form></section>`;
    const form = wadah.querySelector('form');
    form.addEventListener('submit', async (e) => {
      e.preventDefault();
      const tombol = form.querySelector('button');
      const salah = form.querySelector('.salah');
      salah.textContent = '';
      tombol.disabled = true;
      tombol.textContent = 'Memeriksa…';
      try {
        const sidik = await sidikNim(form.nim.value, NIM.garam);
        if (rapiNim(form.nim.value) === rapiNim(form.password.value) && NIM.sidik.includes(sidik)) {
          sessionStorage.setItem(SIMPAN, sidik);
          sudahMasuk = true;
          tampil();
          scrollTo(0, 0);
          return;
        }
        salah.textContent = 'NIM atau password tidak cocok. Periksa lagi, lalu coba masuk.';
      } catch {
        salah.textContent = 'Login tidak bisa dijalankan di browser ini. Coba browser lain yang lebih baru.';
      }
      tombol.disabled = false;
      tombol.textContent = 'Masuk';
    });
  };

  const keluar = $('[data-keluar]');
  keluar.addEventListener('click', () => {
    sessionStorage.removeItem(SIMPAN);
    sudahMasuk = false;
    history.replaceState(null, '', location.pathname);
    tampil();
  });

  const tanggalLokal = (t) => { const [y, m, d] = t.split('-').map(Number); return new Date(y, m - 1, d); };
  const tugasBerikut = (daftar) => {
    const hariIni = new Date(); hariIni.setHours(0, 0, 0, 0);
    const bertanggal = daftar.filter((t) => t.tanggal && tanggalLokal(t.tanggal) >= hariIni)
      .sort((a, b) => tanggalLokal(a.tanggal) - tanggalLokal(b.tanggal));
    return bertanggal[0] || daftar.find((t) => !t.tanggal);
  };

  const tampil = () => {
    if (location.hash === '#isi' && wadah.innerHTML) return;
    keluar.hidden = !sudahMasuk;
    if (!sudahMasuk) { tampilMasuk(); return; }
    const k = kuliah.find((x) => x.id === decodeURIComponent(location.hash.slice(1)));
    if (!k) {
      document.title = 'Mata kuliah | Dedi Triyanto';
      wadah.innerHTML = `<section class="wadah dua"><div><h1>Mata kuliah</h1></div><ul class="daftar mk">${kuliah.map((x) => `<li><a href="#${aman(x.id)}"><span><b>${aman(x.nama)}</b><small>${aman(x.ringkasan)}</small></span><small>${aman(x.jenjang)}</small></a></li>`).join('')}</ul></section>`;
      return;
    }
    document.title = `${k.nama} | Dedi Triyanto`;
    const waktu = [k.jadwal, k.ruang].filter(Boolean).join(', ');
    const t = tugasBerikut(k.tugas);
    const tenggat = t?.tanggal ? `, dikumpulkan ${tanggalLokal(t.tanggal).toLocaleDateString('id-ID', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' })}` : '';
    wadah.innerHTML = `<section class="pita"><div class="wadah"><div><h1>${aman(k.nama)}</h1><p>${aman(k.pengantar || k.ringkasan)}</p></div>${waktu || k.kelas ? `<div>${waktu ? `<p>${aman(waktu)}</p>` : ''}${k.kelas ? `<p>${aman(k.kelas)}</p>` : ''}</div>` : ''}</div></section>`
      + (t ? `<section class="tugas"><div class="wadah"><p><strong>Tugas berikutnya:</strong> ${aman(t.judul)}${tenggat}.</p>${link(t.petunjuk, 'Lihat petunjuk tugas')}</div></section>` : '')
      + (k.materi.length ? `<section class="wadah dua"><div><h2>Materi per pertemuan</h2>${k.topikSementara ? '<p class="redup">Daftar topik masih sementara dan dapat berubah.</p>' : ''}</div><ol class="daftar materi">${k.materi.map((m, i) => `<li><span class="no">${i + 1}</span><b>${aman(m.topik)}</b><span>${link(m.slide, 'Slide', `Slide ${m.topik}`)}${link(m.latihan, 'Latihan', `Latihan ${m.topik}`)}</span></li>`).join('')}</ol></section>` : '')
      + (k.penilaian.length ? `<section class="nilai"><div class="wadah"><h2>Penilaian proyek kelompok</h2><div class="kisi">${k.penilaian.map((n) => `<div>${n.bobot ? `<p class="bobot">${aman(n.bobot)}%</p>` : ''}<h3>${aman(n.nama)}</h3><p>${aman(n.isi)}</p></div>`).join('')}</div></div></section>` : '')
      + (!k.materi.length && !k.penilaian.length ? '<section class="wadah kosong"><h2>Materi sedang disiapkan</h2><p class="redup">Materi, tugas, dan penilaian mata kuliah ini akan ditampilkan di sini.</p><a href="#">Lihat mata kuliah lain</a></section>' : '');
  };
  addEventListener('hashchange', () => { tampil(); scrollTo(0, 0); });
  tampil();
})();
