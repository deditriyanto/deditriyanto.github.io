/*
  ISI WEBSITE
  Ubah website lewat berkas ini saja, lalu unggah ulang.
  Aturan: teks diapit tanda kutip "...", dan koma di akhir baris jangan dihapus.
  Isian yang dikosongkan ("") tidak ditampilkan di website.
*/
const ISI = {
  kontak: {
    email: "",
    jamKonsultasi: "",      // contoh: "Selasa, 10.00-12.00"
    ruang: ""
  },

  foto: "",                 // contoh: "foto/dedi.jpg"

  tautan: {
    scopus: "https://www.scopus.com/authid/detail.uri?authorId=58766584300",
    googleScholar: "",
    sinta: "https://sinta.kemdiktisaintek.go.id/authors/profile/5999090/",
    orcid: "https://orcid.org/0009-0009-6461-7468",
    cv: ""                  // contoh: "cv.pdf"
  },

  // Angka dari profil Scopus. Perbarui bersama tanggalnya.
  scopus: { dokumen: 5, sitasi: 21, hIndex: 3, tanggal: "25 Desember 2026" },

  kuliah: [
    {
      id: "big-data",       // dipakai di alamat halaman: kuliah.html#big-data
      nama: "Big Data",
      ringkasan: "Dataset, eksplorasi data, dan presentasi hasil",
      pengantar: "Mengolah dataset nyata, menemukan polanya, lalu menjelaskan hasilnya kepada orang lain.",
      jenjang: "S1",
      jadwal: "", ruang: "", kelas: "",

      // Yang tampil adalah tugas dengan tanggal terdekat. Tugas yang lewat hilang sendiri.
      // tanggal ditulis tahun-bulan-hari, contoh: "2027-03-10"
      tugas: [
        { judul: "laporan eksplorasi data kelompok", tanggal: "", petunjuk: "" }
      ],

      // Ubah menjadi false setelah topik disesuaikan dengan RPS.
      topikSementara: true,
      // slide dan latihan: alamat web, atau berkas seperti "materi/big-data/01-pengantar.pdf"
      materi: [
        { topik: "Pengantar big data", slide: "", latihan: "" },
        { topik: "Mencari dan menilai dataset", slide: "", latihan: "" },
        { topik: "Membersihkan data", slide: "", latihan: "" },
        { topik: "Eksplorasi data", slide: "", latihan: "" },
        { topik: "Visualisasi data", slide: "", latihan: "" },
        { topik: "Penyimpanan dan pemrosesan terdistribusi", slide: "", latihan: "" },
        { topik: "Presentasi proyek kelompok", slide: "", latihan: "" }
      ],

      // bobot ditulis angka saja, contoh: 25
      penilaian: [
        { nama: "Dataset", bobot: "", isi: "Data relevan, cukup besar, dan jelas sumbernya." },
        { nama: "Eksplorasi data", bobot: "", isi: "Pola ditemukan dan didukung grafik yang tepat." },
        { nama: "Presentasi", bobot: "", isi: "Alur runtut dan mudah diikuti pendengar." },
        { nama: "Penguasaan materi", bobot: "", isi: "Setiap anggota mampu menjawab pertanyaan." }
      ]
    },
    {
      id: "sistem-tertanam",
      nama: "Sistem Tertanam",
      ringkasan: "Mikrokontroler dan perangkat cerdas",
      jenjang: "S1",
      jadwal: "", ruang: "", kelas: "",
      tugas: [],
      materi: [],
      penilaian: []
    },
    {
      id: "sistem-dan-sirkuit",
      nama: "Sistem dan Sirkuit",
      ringkasan: "Analisis rangkaian dan perilaku sistem",
      jenjang: "S1",
      jadwal: "", ruang: "", kelas: "",
      tugas: [],
      materi: [],
      penilaian: []
    },
    {
      id: "sensor-dan-aktuator",
      nama: "Sensor dan Aktuator",
      ringkasan: "Membaca dan menggerakkan dunia fisik",
      jenjang: "S1",
      jadwal: "", ruang: "", kelas: "",
      tugas: [],
      materi: [],
      penilaian: []
    },
    {
      id: "pengolahan-sinyal",
      nama: "Pengolahan Sinyal",
      ringkasan: "Sinyal, spektrum, dan filter digital",
      jenjang: "S1",
      jadwal: "", ruang: "", kelas: "",
      tugas: [],
      materi: [],
      penilaian: []
    },
    {
      id: "metodologi-penelitian",
      nama: "Metodologi Penelitian",
      ringkasan: "Dari pertanyaan riset sampai proposal",
      jenjang: "S1",
      jadwal: "", ruang: "", kelas: "",
      tugas: [],
      materi: [],
      penilaian: []
    },
    {
      id: "aplikasi-pembelajaran-digital",
      nama: "Aplikasi Pembelajaran Digital",
      ringkasan: "Taksonomi dan karakteristik aplikasi belajar",
      jenjang: "S2",
      jadwal: "", ruang: "", kelas: "",
      tugas: [],
      materi: [],
      penilaian: []
    }
  ],

  // jenis: "jurnal", "prosiding", atau "nasional".
  // Tiga jurnal teratas juga tampil di beranda.
  publikasi: [
    {
      jenis: "jurnal",
      judul: "Computation Offloading and Resource Allocation for Energy-Harvested MEC in an Ultra-Dense Network",
      penulis: "Dedi Triyanto, I Wayan Mustika, Widyawan",
      terbitan: "Sensors",
      volume: "25",
      nomor: "6",
      halaman: "1722",
      tahun: 2025,
      kuartil: "Q1",
      sitasi: 10,
      doi: "10.3390/s25061722"
    },
    {
      jenis: "jurnal",
      judul: "Fairness-Aware Computation Offloading for Mobile Edge Computing with Energy Harvesting",
      penulis: "Dedi Triyanto, I Wayan Mustika, Widyawan, Praphan Pavarangkoon",
      terbitan: "IEEE Access",
      volume: "13",
      nomor: "",
      halaman: "55345–55357",
      tahun: 2025,
      kuartil: "Q1",
      sitasi: 6,
      doi: "10.1109/access.2025.3552498"
    },
    {
      jenis: "jurnal",
      judul: "Energy-Efficient and Fair Computation Offloading for Multi-user MEC with EH Devices",
      penulis: "I Wayan Mustika, Dedi Triyanto, Noor Siti Halimah, Praphan Pavarangkoon",
      terbitan: "Journal of Communications",
      volume: "20",
      nomor: "6",
      halaman: "747–757",
      tahun: 2025,
      kuartil: "Q2",
      sitasi: 0,
      doi: "10.12720/jcm.20.6.747-757"
    },
    {
      jenis: "prosiding",
      judul: "Delay-aware Task Offloading and Bandwidth Allocation Using Particle Swarm Optimization in Mobile Edge Computing",
      penulis: "Dedi Triyanto, I Wayan Mustika, Widyawan",
      terbitan: "16th International Conference on Information Technology and Electrical Engineering (ICITEE 2024)",
      volume: "",
      nomor: "",
      halaman: "375–379",
      tahun: 2024,
      kuartil: "",
      sitasi: 2,
      doi: "10.1109/ICITEE62483.2024.10808878"
    },
    {
      jenis: "prosiding",
      judul: "Energy Trade-off for Computation Offloading in Mobile Edge Computing",
      penulis: "Dedi Triyanto, I Wayan Mustika, Widyawan",
      terbitan: "15th International Conference on Information Technology and Electrical Engineering (ICITEE 2023)",
      volume: "",
      nomor: "",
      halaman: "139–142",
      tahun: 2023,
      kuartil: "",
      sitasi: 3,
      doi: "10.1109/ICITEE59582.2023.10317717"
    },
    {
      jenis: "nasional",
      judul: "Prototipe Sistem Keran Air Otomatis Berbasis Sensor Flowmeter pada Gedung Bertingkat",
      penulis: "RD Ilhamsyah, D Triyanto",
      terbitan: "Coding: Jurnal Komputer dan Aplikasi",
      volume: "3",
      nomor: "",
      halaman: "25–34",
      tahun: 2015,
      kuartil: "",
      sitasi: 45,
      doi: ""
    },
    {
      jenis: "nasional",
      judul: "Rancang Bangun Alat Pengisi Air Otomatis Berbasis Mikrokontroler",
      penulis: "SS Kurniasih, D Triyanto, Y Brianorman",
      terbitan: "Coding: Jurnal Komputer dan Aplikasi",
      volume: "4",
      nomor: "3",
      halaman: "",
      tahun: 2016,
      kuartil: "",
      sitasi: 40,
      doi: ""
    },
    {
      jenis: "nasional",
      judul: "Prototype Sistem Keamanan Pintu Menggunakan Radio Frequency Identification (RFID) dengan Kata Sandi Berbasis Mikrokontroler",
      penulis: "F Undala, D Triyanto, Y Brianorman",
      terbitan: "Coding: Jurnal Komputer dan Aplikasi",
      volume: "3",
      nomor: "1",
      halaman: "22–31",
      tahun: 2015,
      kuartil: "",
      sitasi: 40,
      doi: ""
    },
    {
      jenis: "nasional",
      judul: "Rancang Bangun Sistem Monitoring Volume dan Pengisian Air Menggunakan Sensor Ultrasonik Berbasis Mikrokontroler AVR ATmega8",
      penulis: "T Rismawan, A Permana, D Triyanto",
      terbitan: "Coding: Jurnal Komputer dan Aplikasi",
      volume: "3",
      nomor: "2",
      halaman: "76–87",
      tahun: 2015,
      kuartil: "",
      sitasi: 38,
      doi: ""
    },
    {
      jenis: "nasional",
      judul: "Sistem Monitoring dan Kontrol Pembibitan Kelapa Sawit Berbasis Internet of Things",
      penulis: "GD Utomo, D Triyanto, U Ristian",
      terbitan: "Coding: Jurnal Komputer dan Aplikasi",
      volume: "9",
      nomor: "2",
      halaman: "176–185",
      tahun: 2021,
      kuartil: "",
      sitasi: 35,
      doi: ""
    }
  ]
};
