// Menyusun perintah untuk asisten AI. Hanya rekap kelas yang dipakai, tidak pernah nilai per mahasiswa.
const ASISTEN = (() => {
  const persen = (v) => (v === null ? 'belum ada data' : `${v.toLocaleString('id-ID', { maximumFractionDigits: 1 })}%`);

  const susunan = (mk) => {
    const kol = OBE.kolom(mk);
    return `Mata kuliah: ${mk.nama}\nProgram studi: ${mk.prodi}\n\nCPL:\n${mk.cpl.map((l) => `- ${l.kode} (${l.aspek}): ${l.isi}`).join('\n')}\n\nCPMK, CPL yang didukung, dan komponen penilaiannya:\n${mk.cpmk.map((c) => `- ${c.kode} (${c.cpl.join(', ')}): ${c.isi} Komponen: ${kol.filter((k) => k.cpmk.includes(c.kode)).map((k) => `${k.nama} ${OBE.bobot(mk, c.kode, k.komponen)}%`).join(', ')}.`).join('\n')}`;
  };

  const capaian = (mk) => {
    const r = OBE.rekap(mk);
    const baris = (x) => `- ${x.kode}: ${x.lulus} dari ${x.total} mahasiswa lulus (${persen(x.persen)}), rerata ${x.rerata === null ? '-' : x.rerata.toFixed(1)}, ${x.capai === null ? 'belum ada data' : x.capai ? 'mencapai target' : 'di bawah target'}`;
    const komponen = OBE.kolom(mk).map((k) => {
      const v = mk.nilai.map((m) => OBE.angka(m.n[k.id])).filter(OBE.sah);
      return v.length ? `- ${k.nama}: rerata ${(v.reduce((a, b) => a + b, 0) / v.length).toFixed(1)}, ${v.filter((n) => n < mk.ambang).length} dari ${v.length} di bawah ${mk.ambang}` : `- ${k.nama}: belum ada nilai`;
    });
    return `Ambang lulus: ${mk.ambang}. Target: ${mk.target}% mahasiswa lulus.${mk.contoh ? ' Nilainya data contoh fiktif.' : ''}\n\nCapaian CPMK:\n${r.cpmk.map(baris).join('\n')}\n\nCapaian CPL:\n${r.cpl.map(baris).join('\n')}\n\nNilai per komponen:\n${komponen.join('\n')}`;
  };

  const aturan = 'Anda membantu dosen perguruan tinggi di Indonesia mengelola kurikulum OBE. Tulis dalam bahasa Indonesia yang baku, ringkas, dan mudah dipahami. Gunakan teks biasa tanpa format Markdown. Jangan mengarang angka, peraturan, atau fakta yang tidak ada di data. Bila informasi kurang, sebutkan apa yang kurang. Hasilnya adalah draf yang akan diperiksa dosen.';

  const tugas = {
    tindak: {
      nama: 'Analisis penyebab dan rencana perbaikan',
      catatan: 'Yang Anda amati di kelas, misalnya materi yang sulit atau pertemuan yang hilang',
      susun: (mk, p) => `Susun draf tindak lanjut untuk ${p.kode}. Bedakan hal yang terlihat dari data dengan dugaan, dan tandai dugaan sebagai "perlu dicek". Rencana perbaikan harus konkret dan bisa dikerjakan pada semester berikutnya.\n\nJawab persis dengan dua bagian ini:\nPENYEBAB:\n(2 sampai 4 kalimat)\nRENCANA:\n(3 sampai 5 langkah, satu baris per langkah)\n\n${susunan(mk)}\n\n${capaian(mk)}`,
    },
    soal: {
      nama: 'Draf soal dan rubrik',
      catatan: 'Topik, jumlah soal, atau tingkat kesulitan yang diinginkan',
      susun: (mk, p) => `Susun draf soal untuk mengukur ${p.kode} melalui komponen ${p.komponen}. Buat 3 soal kecuali catatan dosen meminta jumlah lain. Setiap soal hanya mengukur ${p.kode}, agar nilainya tidak bercampur dengan CPMK lain. Untuk setiap soal, tulis: soal, kemampuan yang diukur, pokok jawaban, dan rubrik 4 tingkat dengan rentang nilai 0-100.\n\n${susunan(mk)}`,
    },
    selaras: {
      nama: 'Pemeriksaan keselarasan RPS',
      catatan: 'Tempel isi RPS atau soal yang ingin diperiksa',
      susun: (mk) => `Periksa keselarasan antara CPL, CPMK, komponen penilaian, dan bobot. Bila dosen menempelkan RPS atau soal, periksa juga kesesuaiannya. Urutkan temuan dari yang paling penting. Untuk setiap temuan, tulis: masalah, alasannya, dan saran perbaikan. Akhiri dengan hal yang sudah selaras.\n\n${susunan(mk)}\n\nTemuan pemeriksaan otomatis:\n${OBE.periksa(mk).map((t) => `- ${t.teks}`).join('\n') || '- Tidak ada'}`,
    },
    borang: {
      nama: 'Narasi borang',
      catatan: 'Hal yang perlu disebut dalam narasi',
      susun: (mk) => `Tulis draf narasi borang akreditasi tentang capaian pembelajaran mata kuliah ini, 2 sampai 3 paragraf: cara pengukuran, hasil, lalu tindak lanjut. Sebut capaian yang di bawah target secara jujur.\n\n${susunan(mk)}\n\n${capaian(mk)}\n\nTindak lanjut yang sudah dicatat dosen:\n${Object.entries(mk.tindak).filter(([, t]) => t.sebab || t.rencana).map(([k, t]) => `- ${k}. Penyebab: ${t.sebab || '-'} Rencana: ${t.rencana || '-'}`).join('\n') || '- Belum ada'}`,
    },
  };

  const perintah = (mk, p) => `${aturan}\n\n${tugas[p.tugas].susun(mk, p)}${p.catatan?.trim() ? `\n\nCatatan dosen:\n${p.catatan.trim()}` : ''}`;

  const uraiTindak = (t) => {
    const c = t.match(/PENYEBAB\s*:?\s*([\s\S]*?)\n\W*RENCANA\s*:?\s*([\s\S]*)/i);
    return c ? { sebab: c[1].trim(), rencana: c[2].trim() } : null;
  };

  // Tersambung langsung hanya di pratinjau Claude. Di website publik tidak ada kunci AI, jadi nilainya null.
  const sambung = async () => {
    try { return (await window.claude?.use?.('sample')) || null; } catch { return null; }
  };

  return { tugas, perintah, uraiTindak, sambung };
})();
