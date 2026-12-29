// Rumus penilaian OBE, sama dengan file Excel "Rekap Capaian CPL-CPMK".
// Tidak menyentuh tampilan, sehingga bisa dipakai lagi di versi server.
const OBE = (() => {
  const angka = (v) => (v === '' || v == null || !Number.isFinite(Number(v)) ? null : Number(v));
  const sah = (v) => v !== null && v >= 0 && v <= 100;
  const bulat = (v) => Math.round(v * 1e4) / 1e4;
  const jumlah = (a) => a.reduce((x, y) => x + y, 0);
  const bobot = (mk, cpmk, komponen) => angka(mk.bobot[cpmk]?.[komponen]) || 0;
  const bobotCpmk = (mk, cpmk) => jumlah(mk.komponen.map((k) => bobot(mk, cpmk, k.id)));
  const bobotKomponen = (mk, komponen) => jumlah(mk.cpmk.map((c) => bobot(mk, c.kode, komponen)));
  const bobotTotal = (mk) => bulat(jumlah(mk.komponen.map((k) => bobotKomponen(mk, k.id))));

  // Kolom isian nilai. Bila mk.pisah, komponen yang mengukur beberapa CPMK dipecah per CPMK.
  const kolom = (mk) => mk.komponen.flatMap((k) => {
    const pakai = mk.cpmk.filter((c) => bobot(mk, c.kode, k.id) > 0).map((c) => c.kode);
    if (!pakai.length) return [];
    if (!mk.pisah || pakai.length < 2) return [{ id: k.id, nama: k.nama, cpmk: pakai, komponen: k.id }];
    return pakai.map((c) => ({ id: `${k.id}|${c}`, nama: `${k.nama} ${c}`, cpmk: [c], komponen: k.id }));
  });

  const status = (mk, mhs, kol = kolom(mk)) => {
    const n = kol.map((k) => angka(mhs.n[k.id]));
    if (n.every((v) => v === null)) return '';
    if (n.some((v) => v !== null && !sah(v))) return 'Nilai di luar 0-100';
    return n.includes(null) ? 'Belum lengkap' : 'OK';
  };

  const rerata = (pasangan) => {
    const total = jumlah(pasangan.map(([b]) => b));
    return total ? jumlah(pasangan.map(([b, v]) => b * v)) / total : null;
  };

  const hitungMahasiswa = (mk, mhs, kol = kolom(mk)) => {
    if (status(mk, mhs, kol) !== 'OK') return null;
    const nilai = {};
    mk.cpmk.forEach((c) => {
      nilai[c.kode] = rerata(kol.filter((k) => k.cpmk.includes(c.kode)).map((k) => [bobot(mk, c.kode, k.komponen), Number(mhs.n[k.id])]));
    });
    const ada = mk.cpmk.filter((c) => nilai[c.kode] !== null);
    const akhir = rerata(ada.map((c) => [bobotCpmk(mk, c.kode), nilai[c.kode]]));
    mk.cpl.forEach((l) => {
      nilai[l.kode] = rerata(ada.filter((c) => c.cpl.includes(l.kode)).map((c) => [bobotCpmk(mk, c.kode), nilai[c.kode]]));
    });
    return { no: mhs.no, nilai, akhir };
  };

  const lulus = (mk, v) => bulat(v) >= mk.ambang;

  const rekap = (mk) => {
    const kol = kolom(mk);
    const hasil = mk.nilai.map((m) => hitungMahasiswa(mk, m, kol)).filter(Boolean);
    const ringkas = (jenis) => (x) => {
      const v = hasil.map((h) => h.nilai[x.kode]).filter((n) => n !== null);
      const l = v.filter((n) => lulus(mk, n)).length;
      const persen = v.length ? (l / v.length) * 100 : null;
      return { jenis, kode: x.kode, isi: x.isi, aspek: x.aspek, lulus: l, total: v.length, persen,
        rerata: v.length ? jumlah(v) / v.length : null,
        capai: persen === null ? null : bulat(persen) >= mk.target };
    };
    return { hasil, cpmk: mk.cpmk.map(ringkas('CPMK')), cpl: mk.cpl.map(ringkas('CPL')) };
  };

  // Mengubah cara mengisi nilai tanpa kehilangan nilai yang sudah ada.
  const aturPisah = (mk, pisah) => {
    if (mk.pisah === pisah) return;
    const terpisah = kolom({ ...mk, pisah: true }).filter((k) => k.id.includes('|'));
    mk.nilai.forEach((m) => {
      if (pisah) {
        terpisah.forEach((k) => { if (m.n[k.komponen] !== undefined) m.n[k.id] = m.n[k.komponen]; });
        terpisah.forEach((k) => delete m.n[k.komponen]);
      } else {
        [...new Set(terpisah.map((k) => k.komponen))].forEach((id) => {
          const bagian = terpisah.filter((k) => k.komponen === id);
          if (bagian.every((k) => sah(angka(m.n[k.id])))) {
            m.n[id] = Math.round(rerata(bagian.map((k) => [bobot(mk, k.cpmk[0], id), Number(m.n[k.id])])) * 100) / 100;
          }
          bagian.forEach((k) => delete m.n[k.id]);
        });
      }
    });
    mk.pisah = pisah;
  };

  const periksa = (mk) => {
    const t = [];
    const total = bobotTotal(mk);
    if (total !== 100) t.push({ berat: true, teks: `Total bobot ${total}%, seharusnya 100%.` });
    mk.cpmk.forEach((c) => {
      const k = mk.komponen.filter((x) => bobot(mk, c.kode, x.id) > 0);
      if (!k.length) t.push({ berat: true, teks: `${c.kode} belum diukur oleh komponen mana pun.` });
      else if (k.length === 1) t.push({ teks: `${c.kode} hanya diukur oleh ${k[0].nama}. Satu nilai saja menentukan ketercapaiannya.` });
      if (!c.cpl.length) t.push({ berat: true, teks: `${c.kode} belum terhubung ke CPL.` });
    });
    mk.cpl.filter((l) => !mk.cpmk.some((c) => c.cpl.includes(l.kode))).forEach((l) => t.push({ berat: true, teks: `${l.kode} belum memiliki CPMK.` }));
    if (!mk.pisah) {
      mk.komponen.forEach((k) => {
        const c = mk.cpmk.filter((x) => bobot(mk, x.kode, k.id) > 0).map((x) => x.kode);
        if (c.length > 1) t.push({ teks: `Satu nilai ${k.nama} dipakai untuk ${c.join(' dan ')}, sehingga ${k.nama} tidak membedakan capaian keduanya. Pisahkan nilainya di Pengaturan bila perlu.` });
      });
    }
    return t;
  };

  return { angka, sah, bobot, bobotCpmk, bobotKomponen, bobotTotal, kolom, status, rekap, lulus, aturPisah, periksa };
})();
if (typeof module !== 'undefined') module.exports = OBE;
