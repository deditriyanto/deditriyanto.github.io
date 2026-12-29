document.addEventListener('submit', (e) => {
  const tanya = e.target.dataset.yakin;
  if (tanya && !confirm(tanya)) e.preventDefault();
});

// Kolom isian soal mengikuti jenisnya.
document.querySelectorAll('[data-soal]').forEach((f) => {
  const jenis = f.elements.jenis;
  const atur = () => f.querySelectorAll('[data-untuk]').forEach((x) => { x.hidden = !x.dataset.untuk.split(' ').includes(jenis.value); });
  jenis.addEventListener('change', atur);
  atur();
});

document.querySelectorAll('[data-salin]').forEach((b) => b.addEventListener('click', async () => {
  const kotak = b.closest('details').querySelector('[data-perintah]');
  try { await navigator.clipboard.writeText(kotak.value); b.textContent = 'Tersalin'; } catch { kotak.select(); b.textContent = 'Tekan Ctrl+C untuk menyalin'; }
}));

// Satu permintaan per kiriman, supaya satu kegagalan tidak menggagalkan yang lain.
document.querySelectorAll('form[data-ai]').forEach((f) => f.addEventListener('submit', async (e) => {
  e.preventDefault();
  const daftar = f.dataset.ai.split(',');
  const kabar = f.querySelector('[data-kabar]');
  f.querySelector('button').disabled = true;
  let beres = 0;
  const gagal = [];
  for (const id of daftar) {
    kabar.textContent = daftar.length > 1 ? `Memeriksa ${beres + gagal.length + 1} dari ${daftar.length}. Biarkan halaman ini terbuka.` : 'Sedang memeriksa, bisa sampai beberapa menit.';
    const isi = new FormData(f);
    isi.set('kiriman', id);
    try {
      const h = await fetch('ai.php', { method: 'POST', body: isi });
      const j = await h.json();
      if (j.beres) beres++; else gagal.push(j.galat);
    } catch { gagal.push('Server tidak menjawab tepat waktu. Coba lagi.'); }
    if (gagal.length >= 3 && !beres) break;
  }
  if (!gagal.length) { location.reload(); return; }
  kabar.classList.add('galat');
  kabar.textContent = `${beres ? `${beres} selesai, ` : ''}${gagal.length} gagal: ${[...new Set(gagal)].join(' ')} `;
  if (beres) kabar.insertAdjacentHTML('beforeend', '<a href="">Muat hasilnya</a>');
  f.querySelector('button').disabled = false;
}));
