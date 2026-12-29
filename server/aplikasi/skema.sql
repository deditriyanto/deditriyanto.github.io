-- Impor lewat phpMyAdmin ke database yang masih kosong, lalu impor isi-awal.sql.
SET NAMES utf8mb4;

CREATE TABLE pengguna (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(40) NOT NULL UNIQUE,
  nama VARCHAR(150) NOT NULL DEFAULT '',
  peran ENUM('dosen','mahasiswa') NOT NULL DEFAULT 'mahasiswa',
  sandi VARCHAR(255) NULL COMMENT 'NULL = belum diganti, password masih sama dengan NIM',
  aktif TINYINT(1) NOT NULL DEFAULT 1,
  dibuat TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE percobaan_masuk (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kunci CHAR(64) NOT NULL,
  waktu INT UNSIGNED NOT NULL,
  KEY kunci_waktu (kunci, waktu)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE mata_kuliah (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kode VARCHAR(60) NOT NULL UNIQUE,
  nama VARCHAR(150) NOT NULL,
  ringkasan VARCHAR(255) NOT NULL DEFAULT '',
  pengantar TEXT NOT NULL,
  jenjang VARCHAR(20) NOT NULL DEFAULT '',
  jadwal VARCHAR(150) NOT NULL DEFAULT '',
  ruang VARCHAR(150) NOT NULL DEFAULT '',
  kelas VARCHAR(150) NOT NULL DEFAULT '',
  topik_sementara TINYINT(1) NOT NULL DEFAULT 0,
  urutan INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Satu baris per pekan RPS. Kolom slide dan latihan berisi alamat web atau "berkas:<id>".
CREATE TABLE materi (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mata_kuliah_id INT UNSIGNED NOT NULL,
  urutan INT NOT NULL DEFAULT 0 COMMENT 'pekan',
  topik VARCHAR(255) NOT NULL,
  tanggal DATE NULL,
  kemampuan TEXT NULL COMMENT 'Sub-CPMK atau kemampuan akhir',
  cpmk VARCHAR(200) NOT NULL DEFAULT '',
  uraian TEXT NULL,
  metode TEXT NULL,
  slide VARCHAR(500) NOT NULL DEFAULT '',
  latihan VARCHAR(500) NOT NULL DEFAULT '',
  FOREIGN KEY (mata_kuliah_id) REFERENCES mata_kuliah(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE penilaian (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mata_kuliah_id INT UNSIGNED NOT NULL,
  urutan INT NOT NULL DEFAULT 0,
  nama VARCHAR(150) NOT NULL,
  bobot VARCHAR(10) NOT NULL DEFAULT '',
  isi TEXT NOT NULL,
  FOREIGN KEY (mata_kuliah_id) REFERENCES mata_kuliah(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Susunan CPL, CPMK, komponen, bobot, dan tindak lanjut (JSON, bentuknya sama dengan obe-data.js tanpa nilai).
CREATE TABLE obe (
  mata_kuliah_id INT UNSIGNED PRIMARY KEY,
  data MEDIUMTEXT NOT NULL,
  FOREIGN KEY (mata_kuliah_id) REFERENCES mata_kuliah(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Nomor samaran dipakai di rekap OBE, supaya nama dan NIM tidak ikut tersebar.
CREATE TABLE peserta (
  mata_kuliah_id INT UNSIGNED NOT NULL,
  pengguna_id INT UNSIGNED NOT NULL,
  samaran INT UNSIGNED NOT NULL,
  PRIMARY KEY (mata_kuliah_id, pengguna_id),
  UNIQUE KEY (mata_kuliah_id, samaran),
  FOREIGN KEY (mata_kuliah_id) REFERENCES mata_kuliah(id) ON DELETE CASCADE,
  FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kelompok (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mata_kuliah_id INT UNSIGNED NOT NULL,
  nama VARCHAR(80) NOT NULL,
  UNIQUE KEY (mata_kuliah_id, nama),
  FOREIGN KEY (mata_kuliah_id) REFERENCES mata_kuliah(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE anggota (
  kelompok_id INT UNSIGNED NOT NULL,
  pengguna_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (kelompok_id, pengguna_id),
  FOREIGN KEY (kelompok_id) REFERENCES kelompok(id) ON DELETE CASCADE,
  FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Kuis, tugas, UTS, UAS, dan penilaian di luar LMS (misalnya unjuk kerja).
CREATE TABLE kegiatan (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mata_kuliah_id INT UNSIGNED NOT NULL,
  materi_id INT UNSIGNED NULL,
  jenis ENUM('kuis','tugas','uts','uas','luar') NOT NULL,
  judul VARCHAR(255) NOT NULL,
  petunjuk TEXT NULL,
  lampiran VARCHAR(500) NOT NULL DEFAULT '',
  kelompok TINYINT(1) NOT NULL DEFAULT 0,
  komponen VARCHAR(60) NOT NULL DEFAULT '',
  bobot DECIMAL(6,2) NOT NULL DEFAULT 1 COMMENT 'bobot di dalam komponennya',
  buka DATETIME NULL,
  tutup DATETIME NULL,
  durasi INT UNSIGNED NULL COMMENT 'menit',
  terlambat TINYINT(1) NOT NULL DEFAULT 0,
  acak TINYINT(1) NOT NULL DEFAULT 0,
  terbit TINYINT(1) NOT NULL DEFAULT 0,
  FOREIGN KEY (mata_kuliah_id) REFERENCES mata_kuliah(id) ON DELETE CASCADE,
  FOREIGN KEY (materi_id) REFERENCES materi(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE soal (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kegiatan_id INT UNSIGNED NOT NULL,
  urutan INT NOT NULL DEFAULT 0,
  jenis ENUM('pilihan','uraian','berkas') NOT NULL,
  teks TEXT NOT NULL,
  pilihan TEXT NULL COMMENT 'daftar JSON',
  kunci TEXT NULL COMMENT 'nomor pilihan mulai 0, atau pokok jawaban',
  rubrik TEXT NULL,
  poin DECIMAL(6,2) NOT NULL,
  cpmk VARCHAR(40) NOT NULL DEFAULT '',
  FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE kiriman (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  kegiatan_id INT UNSIGNED NOT NULL,
  kelompok_id INT UNSIGNED NULL,
  mulai DATETIME NOT NULL,
  dikirim DATETIME NULL,
  terlambat TINYINT(1) NOT NULL DEFAULT 0,
  nilai DECIMAL(6,2) NULL COMMENT '0-100, terisi setelah disahkan',
  catatan TEXT NULL,
  dinilai DATETIME NULL,
  ai_pada DATETIME NULL,
  ai_ringkasan TEXT NULL,
  ai_perlu TEXT NULL,
  UNIQUE KEY (kegiatan_id, kelompok_id),
  FOREIGN KEY (kegiatan_id) REFERENCES kegiatan(id) ON DELETE CASCADE,
  FOREIGN KEY (kelompok_id) REFERENCES kelompok(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Kunci utamanya menjamin satu mahasiswa hanya punya satu kiriman per kegiatan.
CREATE TABLE kiriman_anggota (
  kegiatan_id INT UNSIGNED NOT NULL,
  pengguna_id INT UNSIGNED NOT NULL,
  kiriman_id INT UNSIGNED NOT NULL,
  PRIMARY KEY (kegiatan_id, pengguna_id),
  FOREIGN KEY (kiriman_id) REFERENCES kiriman(id) ON DELETE CASCADE,
  FOREIGN KEY (pengguna_id) REFERENCES pengguna(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE jawaban (
  kiriman_id INT UNSIGNED NOT NULL,
  soal_id INT UNSIGNED NOT NULL,
  teks MEDIUMTEXT NULL,
  berkas_id INT UNSIGNED NULL,
  poin DECIMAL(6,2) NULL,
  catatan TEXT NULL,
  ai_poin DECIMAL(6,2) NULL,
  ai_catatan TEXT NULL,
  ai_alasan TEXT NULL,
  ai_yakin VARCHAR(10) NOT NULL DEFAULT '',
  PRIMARY KEY (kiriman_id, soal_id),
  FOREIGN KEY (kiriman_id) REFERENCES kiriman(id) ON DELETE CASCADE,
  FOREIGN KEY (soal_id) REFERENCES soal(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- kiriman_id terisi untuk berkas tugas mahasiswa: hanya dosen dan pengirimnya yang bisa membuka.
CREATE TABLE berkas (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  mata_kuliah_id INT UNSIGNED NOT NULL,
  kiriman_id INT UNSIGNED NULL,
  nama_asli VARCHAR(255) NOT NULL,
  nama_simpan CHAR(32) NOT NULL,
  diunggah TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY (mata_kuliah_id),
  KEY (kiriman_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
