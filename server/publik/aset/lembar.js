// Lembar jawaban: simpan otomatis, hitung mundur, dan kirim saat waktu habis.
(() => {
  const f = document.querySelector('[data-lembar]');
  if (!f) return;
  const kabar = f.querySelector('[data-simpan]');
  let tunda = null;
  let kotor = false;
  let mengirim = false;
  let jalan = false;

  const simpan = async () => {
    clearTimeout(tunda);
    if (!kotor || mengirim) return;
    if (jalan) { tunda = setTimeout(simpan, 1000); return; }
    jalan = true;
    kotor = false;
    const isi = new FormData(f);
    f.querySelectorAll('input[type=file]').forEach((x) => isi.delete(x.name));
    isi.set('aksi', 'simpan');
    try {
      const h = await fetch(location.href, { method: 'POST', body: isi, headers: { 'X-Simpan': '1' } });
      const j = await h.json();
      kabar.textContent = j.galat || `Tersimpan pukul ${j.tersimpan}.`;
      kabar.classList.toggle('galat', !!j.galat);
    } catch {
      kotor = true;
      kabar.textContent = 'Belum tersimpan. Periksa koneksi internet; sistem mencoba lagi otomatis.';
      kabar.classList.add('galat');
      tunda = setTimeout(simpan, 10000);
    }
    jalan = false;
  };

  f.addEventListener('input', (e) => {
    if (e.target.type === 'file') { kabar.textContent = 'Berkas diunggah saat Anda menyimpan draf atau mengirim.'; return; }
    kotor = true;
    clearTimeout(tunda);
    tunda = setTimeout(simpan, 2500);
  });
  document.addEventListener('visibilitychange', () => { if (document.hidden) simpan(); });
  f.addEventListener('submit', (e) => {
    const tanya = e.submitter?.dataset.kirim;
    if (tanya && !confirm(tanya)) { e.preventDefault(); return; }
    mengirim = true;
  });
  addEventListener('beforeunload', (e) => {
    const berkas = [...f.querySelectorAll('input[type=file]')].some((x) => x.files.length);
    if (!mengirim && (kotor || berkas)) e.preventDefault();
  });

  const jam = f.querySelector('[data-jam]');
  if (!jam) return;
  const akhir = performance.now() + Number(f.dataset.sisa) * 1000;
  const detik = () => {
    const s = Math.max(0, Math.round((akhir - performance.now()) / 1000));
    const [j, m, d] = [Math.floor(s / 3600), Math.floor(s / 60) % 60, s % 60].map((x) => String(x).padStart(2, '0'));
    jam.textContent = s >= 86400 ? `Sisa ${Math.floor(s / 86400)} hari` : `Sisa ${j}:${m}:${d}`;
    jam.classList.toggle('galat', s < 300);
    if (s === 0 && !mengirim) {
      mengirim = true;
      f.insertAdjacentHTML('beforeend', '<input type="hidden" name="aksi" value="kirim">');
      f.submit();
      return;
    }
    setTimeout(detik, 1000);
  };
  detik();
})();
