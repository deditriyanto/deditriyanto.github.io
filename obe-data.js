/*
  CONTOH PENILAIAN OBE
  Susunan CPL, CPMK, dan bobot berasal dari file "RSK-521 Big Data.xlsx".
  Nilai mahasiswa di bawah ini FIKTIF. Berkas ini publik: jangan menaruh nilai, NIM, atau nama asli di sini.
*/
const OBE_CONTOH = {
  id: "rsk521bigdata",
  contoh: true,
  nama: "RSK-521 Big Data",
  prodi: "S1 Rekayasa Sistem Komputer, FMIPA Universitas Tanjungpura",
  tahun: "2026/2027",
  ambang: 50,      // nilai minimal agar mahasiswa dinyatakan lulus CPMK/CPL
  target: 85,      // persen mahasiswa lulus yang ditargetkan (angka contoh dari template)
  pisah: false,    // true: komponen yang mengukur beberapa CPMK dinilai per CPMK
  komponen: [
    { id: "kuis", nama: "Kuis" },
    { id: "tugasindividu", nama: "Tugas Individu" },
    { id: "unjukkerja", nama: "Unjuk Kerja" },
    { id: "uts", nama: "UTS" },
    { id: "uas", nama: "UAS" },
    { id: "tugaskelompok", nama: "Tugas Kelompok" }
  ],
  cpl: [
    { kode: "CPL04", aspek: "Pengetahuan", isi: "Menguasai konsep teoritis bidang jaringan komputer, pemrograman secara umum mampu memformulasikan penyelesaian dan pengujian masalah yang berhubungan dengan jaringan komputer, embedded system, IoT, dan jaringan IoT." },
    { kode: "CPL06", aspek: "Pengetahuan", isi: "Menguasai konsep teoritis bidang komputer beserta sistem pendukungnya secara umum dan konsep pemrograman yang berhubungan dengan rekayasa sistem komputer secara mendalam untuk mampu memformulasikan penyelesaian sistem perangkat lunak spesifik yang dapat diterapkan pada dunia industri." },
    { kode: "CPL08", aspek: "Keterampilan Umum", isi: "Mampu mengambil keputusan secara tepat dan mengaplikasikan ilmu pengetahuan dan teknologi dalam bidang rekayasa sistem komputer secara logis, kritis, sistematis, dan inovatif dengan menerapkan nilai humaniora." }
  ],
  cpmk: [
    { kode: "CPMK045", cpl: ["CPL04"], isi: "Memodelkan dan mendesain sistem berbasis komputer menggunakan konsep algoritma dan teori ilmu komputer." },
    { kode: "CPMK061", cpl: ["CPL06"], isi: "Menganalisis kinerja sistem komputer menggunakan konsep probabilitas dan statistika." },
    { kode: "CPMK063", cpl: ["CPL06"], isi: "Merancang, menerapkan, dan menganalisis algoritma untuk menyelesaikan masalah komputasi berdasarkan konsep algoritma dan kompleksitas." },
    { kode: "CPMK081", cpl: ["CPL08"], isi: "Membuat keputusan yang tepat berdasarkan hasil analisis informasi dan data pada studi kasus yang diberikan." }
  ],
  // bobot dalam persen; jumlah seluruhnya 100
  bobot: {
    CPMK045: { tugasindividu: 10, tugaskelompok: 15 },
    CPMK061: { kuis: 5, uts: 20 },
    CPMK063: { tugasindividu: 10, uas: 15 },
    CPMK081: { unjukkerja: 10, uas: 15 }
  },
  tindak: {},
  nilai: [
    { no: "Mhs-001", n: { kuis: 45, tugasindividu: 65, unjukkerja: 56, uts: 47, uas: 61, tugaskelompok: 56 } },
    { no: "Mhs-002", n: { kuis: 72, tugasindividu: 82, unjukkerja: 86, uts: 59, uas: 71, tugaskelompok: 85 } },
    { no: "Mhs-003", n: { kuis: 51, tugasindividu: 57, unjukkerja: 66, uts: 52, uas: 42, tugaskelompok: 69 } },
    { no: "Mhs-004", n: { kuis: 56, tugasindividu: 81, unjukkerja: 77, uts: 46, uas: 70, tugaskelompok: 78 } },
    { no: "Mhs-005", n: { kuis: 53, tugasindividu: 77, unjukkerja: 79, uts: 42, uas: 82, tugaskelompok: 67 } },
    { no: "Mhs-006", n: { kuis: 51, tugasindividu: 78, unjukkerja: 68, uts: 44, uas: 69, tugaskelompok: 80 } },
    { no: "Mhs-007", n: { kuis: 40, tugasindividu: 53, unjukkerja: 51, uts: 26, uas: 46, tugaskelompok: 62 } },
    { no: "Mhs-008", n: { kuis: 61, tugasindividu: 95, unjukkerja: 82, uts: 57, uas: 75, tugaskelompok: 91 } },
    { no: "Mhs-009", n: { kuis: 82, tugasindividu: 94, unjukkerja: 96, uts: 67, uas: 75, tugaskelompok: 92 } },
    { no: "Mhs-010", n: { kuis: 79, tugasindividu: 83, unjukkerja: 98, uts: 73, uas: 88, tugaskelompok: 91 } },
    { no: "Mhs-011", n: { kuis: 75, tugasindividu: 77, unjukkerja: 84, uts: 63, uas: 72, tugaskelompok: 84 } },
    { no: "Mhs-012", n: { kuis: 58, tugasindividu: 66, unjukkerja: 78, uts: 81, uas: 67, tugaskelompok: 90 } },
    { no: "Mhs-013", n: { kuis: 63, tugasindividu: 83, unjukkerja: 93, uts: 67, uas: 81, tugaskelompok: 89 } },
    { no: "Mhs-014", n: { kuis: 77, tugasindividu: 88, unjukkerja: 83, uts: 51, uas: 60, tugaskelompok: 82 } },
    { no: "Mhs-015", n: { kuis: 66, tugasindividu: 71, unjukkerja: 89, uts: 46, uas: 49, tugaskelompok: 77 } },
    { no: "Mhs-016", n: { kuis: 58, tugasindividu: 72, unjukkerja: 76, uts: 67, uas: 74, tugaskelompok: 69 } },
    { no: "Mhs-017", n: { kuis: 73, tugasindividu: 77, unjukkerja: 84, uts: 67, uas: 78, tugaskelompok: 84 } },
    { no: "Mhs-018", n: { kuis: 54, tugasindividu: 79, unjukkerja: 66, uts: 64, uas: 77, tugaskelompok: 78 } },
    { no: "Mhs-019", n: { kuis: 75, tugasindividu: 81, unjukkerja: 98, uts: 61, uas: 81, tugaskelompok: 90 } },
    { no: "Mhs-020", n: { kuis: 61, tugasindividu: 76, unjukkerja: 86, uts: 70, uas: 86, tugaskelompok: 95 } },
    { no: "Mhs-021", n: { kuis: 76, tugasindividu: 88, unjukkerja: 75, uts: 61, uas: 87, tugaskelompok: 98 } },
    { no: "Mhs-022", n: { kuis: 62, tugasindividu: 69, unjukkerja: 77, uts: 72, uas: 70, tugaskelompok: 81 } },
    { no: "Mhs-023", n: { kuis: 75, tugasindividu: 56, unjukkerja: 82, uts: 70, uas: 81, tugaskelompok: 83 } },
    { no: "Mhs-024", n: { kuis: 74, tugasindividu: 86, unjukkerja: 86, uts: 64, uas: 98, tugaskelompok: 93 } },
    { no: "Mhs-025", n: { kuis: 76, tugasindividu: 76, unjukkerja: 82, uts: 62, uas: 55, tugaskelompok: 80 } },
    { no: "Mhs-026", n: { kuis: 72, tugasindividu: 80, unjukkerja: 87, uts: 62, uas: 73, tugaskelompok: 76 } },
    { no: "Mhs-027", n: { kuis: 64, tugasindividu: 86, unjukkerja: 79, uts: 54, uas: 67, tugaskelompok: 78 } },
    { no: "Mhs-028", n: { kuis: 66, tugasindividu: 71, unjukkerja: 74, uts: 49, uas: 68, tugaskelompok: 79 } },
    { no: "Mhs-029", n: { kuis: 61, tugasindividu: 85, unjukkerja: 75, uts: 46, uas: 68, tugaskelompok: 82 } },
    { no: "Mhs-030", n: { kuis: 63, tugasindividu: 84, unjukkerja: 97, uts: 41, uas: 81, tugaskelompok: 77 } },
    { no: "Mhs-031", n: { kuis: 61, tugasindividu: 88, unjukkerja: 80, uts: 64, uas: 64, tugaskelompok: 67 } },
    { no: "Mhs-032", n: { kuis: 61, tugasindividu: 54, unjukkerja: 63, uts: 65, tugaskelompok: 84 } }
  ]
};
