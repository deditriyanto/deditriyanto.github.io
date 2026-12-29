// Menyambungkan halaman Penilaian OBE ke database. Nilainya berasal dari LMS, jadi hanya susunan OBE yang disimpan dari sini.
const OBE_SERVER = (() => {
  const isi = JSON.parse(document.getElementById('obe-isi').textContent);
  const csrf = document.querySelector('#obe-csrf [name=csrf]').value;
  const kirim = (alamat, data) => {
    const f = new FormData();
    f.set('csrf', csrf);
    Object.entries(data).forEach(([k, v]) => f.set(k, v));
    return fetch(alamat, { method: 'POST', body: f });
  };
  let tunda = null;
  let jalan = Promise.resolve();
  let menunggu = false;
  const simpan = (mk, gagal) => {
    clearTimeout(tunda);
    menunggu = true;
    tunda = setTimeout(() => {
      const { nilai, ...susunan } = mk;
      const teks = JSON.stringify(susunan);
      // Berurutan, supaya simpanan lama tidak menimpa yang baru.
      jalan = jalan.then(async () => {
        try {
          const h = await kirim(location.pathname + location.search, { data: teks });
          if (!h.ok) throw new Error(String(h.status));
          menunggu = false;
        } catch { gagal(); }
      });
    }, 600);
  };
  addEventListener('beforeunload', (e) => { if (menunggu) e.preventDefault(); });
  const ai = isi.ai ? async (perintah) => {
    const h = await kirim('ai.php', { aksi: 'draf', perintah });
    const j = await h.json();
    if (j.galat) throw Object.assign(new Error(j.galat), { pesan: j.galat });
    return { text: j.teks };
  } : null;
  return { mk: isi.mk, nomor: isi.nomor, temuan: isi.temuan, simpan, ai };
})();
const OBE_CONTOH = OBE_SERVER.mk;
