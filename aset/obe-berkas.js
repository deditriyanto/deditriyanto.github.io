// Membaca berkas Excel (.xlsx) atau CSV langsung di browser. Berkas tidak dikirim ke mana pun.
const BERKAS = (() => {
  const rapi = (t) => String(t ?? '').toLowerCase().replace(/[^a-z0-9]/g, '');
  const el = (x, n) => [...x.getElementsByTagNameNS('*', n)];

  const bukaZip = async (buf) => {
    const d = new DataView(buf);
    let e = buf.byteLength - 22;
    while (e >= 0 && d.getUint32(e, true) !== 0x06054b50) e--;
    if (e < 0) throw new Error('Berkas ini bukan Excel .xlsx yang utuh.');
    const isi = {};
    let p = d.getUint32(e + 16, true);
    for (let i = d.getUint16(e + 10, true); i > 0; i--) {
      const nama = new TextDecoder().decode(new Uint8Array(buf, p + 46, d.getUint16(p + 28, true)));
      isi[nama] = { cara: d.getUint16(p + 10, true), besar: d.getUint32(p + 20, true), awal: d.getUint32(p + 42, true) };
      p += 46 + d.getUint16(p + 28, true) + d.getUint16(p + 30, true) + d.getUint16(p + 32, true);
    }
    return async (nama) => {
      const f = isi[nama];
      if (!f) return null;
      const mulai = f.awal + 30 + d.getUint16(f.awal + 26, true) + d.getUint16(f.awal + 28, true);
      let s = new Blob([new Uint8Array(buf, mulai, f.besar)]).stream();
      if (f.cara === 8) s = s.pipeThrough(new DecompressionStream('deflate-raw'));
      return new DOMParser().parseFromString(await new Response(s).text(), 'application/xml');
    };
  };

  const xlsx = async (buf) => {
    const baca = await bukaZip(buf);
    const buku = await baca('xl/workbook.xml');
    const rel = await baca('xl/_rels/workbook.xml.rels');
    if (!buku || !rel) throw new Error('Berkas ini bukan Excel .xlsx.');
    const tujuan = Object.fromEntries(el(rel, 'Relationship').map((r) => [r.getAttribute('Id'), r.getAttribute('Target').replace(/^\/?(xl\/)?/, 'xl/')]));
    const bersama = await baca('xl/sharedStrings.xml');
    const teks = bersama ? el(bersama, 'si').map((s) => el(s, 't').map((t) => t.textContent).join('')) : [];
    const lembar = {};
    for (const s of el(buku, 'sheet')) {
      const x = await baca(tujuan[s.getAttribute('r:id')]);
      if (!x) continue;
      const baris = [];
      el(x, 'c').forEach((c) => {
        const [, huruf, no] = c.getAttribute('r').match(/^([A-Z]+)(\d+)$/);
        const k = [...huruf].reduce((a, h) => a * 26 + h.charCodeAt(0) - 64, 0) - 1;
        const jenis = c.getAttribute('t');
        const v = jenis === 'inlineStr' ? el(c, 't').map((t) => t.textContent).join('') : el(c, 'v')[0]?.textContent;
        if (v === undefined || v === '' || jenis === 'e') return;
        (baris[no - 1] ||= [])[k] = jenis === 's' ? teks[v] : jenis === 'str' || jenis === 'inlineStr' ? v : Number(v);
      });
      lembar[s.getAttribute('name')] = Array.from(baris, (b) => Array.from(b || []));
    }
    return lembar;
  };

  const csv = (t) => {
    const pisah = [';', '\t', ','].sort((a, b) => t.split('\n')[0].split(b).length - t.split('\n')[0].split(a).length)[0];
    return t.replace(/^\uFEFF/, '').split(/\r?\n/).map((b) => b.split(pisah).map((s) => s.trim().replace(/^"(.*)"$/, '$1')));
  };

  const baca = async (f) => {
    if (f.size > 10e6) throw new Error('Berkas terlalu besar. Batasnya 10 MB.');
    return /\.xlsx$/i.test(f.name) ? xlsx(await f.arrayBuffer()) : { CSV: csv(await f.text()) };
  };

  const angkaTeks = (v) => {
    if (typeof v === 'number') return v;
    const s = String(v ?? '').trim();
    if (!s) return undefined;
    const n = Number(s.replace(',', '.'));
    return Number.isFinite(n) ? n : s;
  };

  // Mencari baris judul yang memuat nama kolom nilai, lalu membaca nomor dan nilainya saja.
  const ambilNilai = (lembar, kolom) => {
    const nama = Object.keys(lembar).sort((a, b) => /input nilai/i.test(b) - /input nilai/i.test(a));
    for (const s of nama) {
      const brs = lembar[s];
      for (let i = 0; i < Math.min(brs.length, 30); i++) {
        const judul = (brs[i] || []).map(rapi);
        const letak = kolom.map((k) => judul.indexOf(rapi(k.nama)));
        if (letak.filter((x) => x >= 0).length < Math.min(2, kolom.length)) continue;
        const pertama = Math.min(...letak.filter((x) => x >= 0));
        let no = judul.findIndex((j) => /^(nim|nomhs|nomahasiswa|nomormahasiswa|mahasiswa)$/.test(j));
        if (no < 0) no = judul.findIndex((j, k) => j && k < pertama);
        const hasil = [];
        brs.slice(i + 1).forEach((b) => {
          const n = {};
          letak.forEach((l, k) => { const v = l >= 0 ? angkaTeks(b?.[l]) : undefined; if (v !== undefined) n[kolom[k].id] = v; });
          if (Object.keys(n).length) hasil.push({ no: String(b[no] ?? `Mhs-${String(hasil.length + 1).padStart(3, '0')}`), n });
        });
        return { nilai: hasil, hilang: kolom.filter((_, k) => letak[k] < 0).map((k) => k.nama) };
      }
    }
    return null;
  };

  // Membaca susunan mata kuliah dari template "Rekap Capaian CPL-CPMK".
  const ambilMataKuliah = (lembar) => {
    const [atur, cpl, cpmk, peta, bbt] = ['Pengaturan', 'Daftar CPL', 'Daftar CPMK', 'Pemetaan CPL-CPMK', 'Daftar Mata Kuliah & Bobot'].map((n) => lembar[n]);
    if (!atur || !cpl || !cpmk || !peta || !bbt) return null;
    const isian = (awal) => atur.find((b) => rapi(b[1]).startsWith(rapi(awal)))?.[2];
    const daftar = (l, pola) => l.filter((b) => pola.test(String(b[2] ?? '')));
    const judul = bbt.findIndex((b) => rapi(b[1]) === 'cpmkkomponen');
    const judulPeta = peta.findIndex((b) => rapi(b[1]) === 'cpmkcpl');
    if (judul < 0 || judulPeta < 0) return null;
    const komponen = bbt[judul].slice(2).filter((n) => n && !/^total/i.test(n)).map((n) => ({ id: rapi(n), nama: String(n) }));
    const nama = String(isian('Mata kuliah') || 'Mata kuliah');
    const mk = {
      id: rapi(nama), nama, prodi: String(isian('Nama prodi') || ''), tahun: String(isian('Tahun akademik') || ''),
      ambang: Number(isian('Ambang')) || 50, target: Number(isian('Target persen')) || 85, pisah: false, komponen,
      cpl: daftar(cpl, /^CPL/i).map((b) => ({ kode: String(b[2]), aspek: String(b[3] || ''), isi: String(b[4] || '') })),
      cpmk: daftar(cpmk, /^CPMK/i).map((b) => ({ kode: String(b[2]), isi: String(b[3] || ''), cpl: [] })),
      bobot: {}, nilai: [], tindak: {},
    };
    mk.cpmk.forEach((c) => {
      const b = bbt.slice(judul + 1).find((x) => x[1] === c.kode) || [];
      mk.bobot[c.kode] = Object.fromEntries(komponen.map((k, i) => [k.id, Number(b[i + 2]) || 0]));
      const p = peta.slice(judulPeta + 1).find((x) => x[1] === c.kode) || [];
      c.cpl = peta[judulPeta].slice(2).filter((l, i) => l && Number(p[i + 2]) > 0).map(String);
    });
    return mk.cpmk.length && mk.cpl.length ? mk : null;
  };

  return { baca, ambilNilai, ambilMataKuliah, angkaTeks };
})();
