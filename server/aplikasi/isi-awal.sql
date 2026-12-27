-- Isi awal dari website lama. Impor setelah skema.sql.
SET NAMES utf8mb4;

INSERT INTO mata_kuliah (id, kode, nama, ringkasan, pengantar, jenjang, topik_sementara, urutan) VALUES (1, 'big-data', 'Big Data', 'Dataset, eksplorasi data, dan presentasi hasil', 'Mengolah dataset nyata, menemukan polanya, lalu menjelaskan hasilnya kepada orang lain.', 'S1', 1, 1);
INSERT INTO materi (mata_kuliah_id, urutan, topik) VALUES (1, 1, 'Pengantar big data');
INSERT INTO materi (mata_kuliah_id, urutan, topik) VALUES (1, 2, 'Mencari dan menilai dataset');
INSERT INTO materi (mata_kuliah_id, urutan, topik) VALUES (1, 3, 'Membersihkan data');
INSERT INTO materi (mata_kuliah_id, urutan, topik) VALUES (1, 4, 'Eksplorasi data');
INSERT INTO materi (mata_kuliah_id, urutan, topik) VALUES (1, 5, 'Visualisasi data');
INSERT INTO materi (mata_kuliah_id, urutan, topik) VALUES (1, 6, 'Penyimpanan dan pemrosesan terdistribusi');
INSERT INTO materi (mata_kuliah_id, urutan, topik) VALUES (1, 7, 'Presentasi proyek kelompok');
INSERT INTO tugas (mata_kuliah_id, judul) VALUES (1, 'laporan eksplorasi data kelompok');
INSERT INTO penilaian (mata_kuliah_id, urutan, nama, bobot, isi) VALUES (1, 1, 'Dataset', '', 'Data relevan, cukup besar, dan jelas sumbernya.');
INSERT INTO penilaian (mata_kuliah_id, urutan, nama, bobot, isi) VALUES (1, 2, 'Eksplorasi data', '', 'Pola ditemukan dan didukung grafik yang tepat.');
INSERT INTO penilaian (mata_kuliah_id, urutan, nama, bobot, isi) VALUES (1, 3, 'Presentasi', '', 'Alur runtut dan mudah diikuti pendengar.');
INSERT INTO penilaian (mata_kuliah_id, urutan, nama, bobot, isi) VALUES (1, 4, 'Penguasaan materi', '', 'Setiap anggota mampu menjawab pertanyaan.');

INSERT INTO mata_kuliah (id, kode, nama, ringkasan, pengantar, jenjang, topik_sementara, urutan) VALUES (2, 'sistem-tertanam', 'Sistem Tertanam', 'Mikrokontroler dan perangkat cerdas', '', 'S1', 0, 2);

INSERT INTO mata_kuliah (id, kode, nama, ringkasan, pengantar, jenjang, topik_sementara, urutan) VALUES (3, 'sistem-dan-sirkuit', 'Sistem dan Sirkuit', 'Analisis rangkaian dan perilaku sistem', '', 'S1', 0, 3);

INSERT INTO mata_kuliah (id, kode, nama, ringkasan, pengantar, jenjang, topik_sementara, urutan) VALUES (4, 'sensor-dan-aktuator', 'Sensor dan Aktuator', 'Membaca dan menggerakkan dunia fisik', '', 'S1', 0, 4);

INSERT INTO mata_kuliah (id, kode, nama, ringkasan, pengantar, jenjang, topik_sementara, urutan) VALUES (5, 'pengolahan-sinyal', 'Pengolahan Sinyal', 'Sinyal, spektrum, dan filter digital', '', 'S1', 0, 5);

INSERT INTO mata_kuliah (id, kode, nama, ringkasan, pengantar, jenjang, topik_sementara, urutan) VALUES (6, 'metodologi-penelitian', 'Metodologi Penelitian', 'Dari pertanyaan riset sampai proposal', '', 'S1', 0, 6);

INSERT INTO mata_kuliah (id, kode, nama, ringkasan, pengantar, jenjang, topik_sementara, urutan) VALUES (7, 'aplikasi-pembelajaran-digital', 'Aplikasi Pembelajaran Digital', 'Taksonomi dan karakteristik aplikasi belajar', '', 'S2', 0, 7);
