<?php
declare(strict_types=1);

// Mengisi database simulasi. Semua nama, NIM, soal, dan jawaban di sini fiktif.
require dirname(__DIR__) . '/aplikasi/inti.php';
require APLIKASI . '/lms.php';

$b = db();
$b->impor(file_get_contents(APLIKASI . '/skema.sql'));
$b->impor(file_get_contents(APLIKASI . '/isi-awal.sql'));
$b->beginTransaction();

$hari = fn (float $n, string $jam = '') => $jam === '' ? date('Y-m-d H:i:s', time() + (int) ($n * 86400)) : date('Y-m-d ', time() + (int) ($n * 86400)) . $jam;
$b->exec('DELETE FROM mata_kuliah WHERE id > 2');
$b->exec("UPDATE mata_kuliah SET jadwal = 'Contoh: Senin, 08.00', ruang = 'Ruang contoh', kelas = 'Data simulasi' WHERE id = 1");
// Simulasi berada di pekan 16, supaya rekap OBE sudah berisi.
foreach (range(1, 16) as $pekan) {
    kueri('UPDATE materi SET tanggal = ? WHERE mata_kuliah_id = 1 AND urutan = ?', [date('Y-m-d', time() + ($pekan - 16) * 7 * 86400), $pekan]);
}

$sandi = password_hash('simulasi123', PASSWORD_BCRYPT, ['cost' => 4]);
kueri("INSERT INTO pengguna (username, nama, peran, sandi) VALUES ('DOSEN', 'Dosen Simulasi', 'dosen', ?)", [$sandi]);
$nama = ['Andi', 'Bunga', 'Citra', 'Dimas', 'Eka', 'Fajar', 'Gita', 'Hadi'];
$b->commit();
tambahMahasiswa(implode("\n", array_map(fn ($i, $n) => sprintf("SIM%03d\t%s (fiktif)", $i + 1, $n), array_keys($nama), $nama)), 1);
kueri('UPDATE pengguna SET sandi = ?', [$sandi]);
$mhs = array_map('intval', array_column(peserta(1), 'id'));
aturKelompok(1, array_combine($mhs, ['Kelompok 1', 'Kelompok 1', 'Kelompok 1', 'Kelompok 2', 'Kelompok 2', 'Kelompok 2', 'Kelompok 3', 'Kelompok 3']));
$b->beginTransaction();

$soal = function (int $kegiatan, array $daftar): array {
    $id = [];
    foreach ($daftar as $i => $s) {
        kueri('INSERT INTO soal (kegiatan_id, urutan, jenis, teks, pilihan, kunci, rubrik, poin, cpmk) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $kegiatan, $i + 1, $s['jenis'] ?? 'uraian', $s['teks'], isset($s['pilihan']) ? json_encode($s['pilihan']) : null, $s['kunci'] ?? null, $s['rubrik'] ?? null, $s['poin'], $s['cpmk'] ?? '',
        ]);
        $id[] = (int) db()->lastInsertId();
    }
    return $id;
};
$terbit = function (string $judul, array $isi, array $daftar) use ($soal): array {
    $id = (int) kueri('SELECT id FROM kegiatan WHERE mata_kuliah_id = 1 AND judul = ?', [$judul])->fetchColumn();
    foreach ($isi + ['terbit' => 1] as $kolom => $nilai) {
        kueri("UPDATE kegiatan SET $kolom = ? WHERE id = ?", [$nilai, $id]);
    }
    return [kegiatan($id), $soal($id, $daftar)];
};
/** Membuat satu kiriman. $jawab dan $poin urut soal; tanpa $poin berarti menunggu penilaian. */
$kirim = function (array $k, int $pengguna, array $jawab, string $pada, ?array $poin = null, string $catatan = '', array $perSoal = []): void {
    [$g, $id] = $k;
    $r = buatKiriman($g, $pengguna);
    foreach ($id as $i => $s) {
        kueri('INSERT INTO jawaban (kiriman_id, soal_id, teks) VALUES (?, ?, ?)', [$r['id'], $s, $jawab[$i] ?? null]);
    }
    kueri('UPDATE kiriman SET mulai = ? WHERE id = ?', [date('Y-m-d H:i:s', strtotime($pada) - 1500), $r['id']]);
    kirimkan($g, $r, $pada);
    if ($poin !== null) {
        foreach ($id as $i => $s) {
            kueri('UPDATE jawaban SET poin = ?, catatan = ? WHERE kiriman_id = ? AND soal_id = ?', [$poin[$i], $perSoal[$i] ?? null, $r['id'], $s]);
        }
        kueri('UPDATE kiriman SET catatan = ? WHERE id = ?', [$catatan, $r['id']]);
        sahkan((int) $r['id'], soalKegiatan((int) $g['id']));
    }
};

$t1 = $terbit('Tugas-1: diagram alur pipeline data', ['tutup' => $hari(-91, '23:59:00'), 'petunjuk' => 'Soal contoh untuk simulasi.'], [
    ['teks' => 'Gambarkan dengan kata-kata alur data dari sensor cuaca sampai menjadi laporan harian.', 'poin' => 100, 'cpmk' => 'CPMK045', 'rubrik' => "Tahap pengumpulan, pembersihan, transformasi, dan pemrosesan lengkap: 0-60\nAlasan urutannya jelas: 0-40", 'kunci' => 'Pengumpulan, pembersihan, transformasi, pemrosesan, penyajian.'],
]);
$catatan1 = 'Urutan tahap Anda sudah tepat. Tambahkan contoh pemeriksaan data yang hilang pada tahap pembersihan supaya alurnya lebih meyakinkan.';
foreach ($mhs as $i => $m) {
    $kirim($t1, $m, ['Data dikirim sensor setiap menit, dibersihkan dari nilai kosong, diubah ke satuan yang sama, lalu dirata-ratakan per hari.'], $hari(-92), [[84, 76, 90, 62, 80, 71, 88, 45][$i]], 'Kerjakan perbaikannya sebagai latihan.', [$catatan1]);
}

$t2 = $terbit('Tugas-2: desain infrastruktur big data', ['tutup' => $hari(-77, '23:59:00'), 'petunjuk' => 'Soal contoh untuk simulasi. Satu jawaban untuk satu kelompok.'], [
    ['teks' => 'Rancang infrastruktur untuk menyimpan data 500 sensor selama satu tahun. Jelaskan alasan pilihan Anda.', 'poin' => 100, 'cpmk' => 'CPMK045', 'rubrik' => "Kapasitas dihitung: 0-40\nPenyimpanan dan pemrosesan sesuai kebutuhan: 0-60"],
]);
foreach ([0 => 82, 3 => 70, 6 => 77] as $i => $n) {
    $kirim($t2, $mhs[$i], ['Data disimpan bertahap: penyimpanan cepat untuk 30 hari terakhir dan arsip untuk sisanya.'], $hari(-78), [$n], 'Perhitungan kapasitasnya perlu dilengkapi.', ['Pembagian penyimpanan sudah tepat. Cantumkan perhitungan ukuran data per hari supaya kapasitasnya dapat diperiksa.']);
}

$kuis = $terbit('Kuis probabilitas dan statistika', ['buka' => $hari(-65, '08:00:00'), 'tutup' => $hari(-63, '23:59:00'), 'durasi' => 15], [
    ['jenis' => 'pilihan', 'teks' => 'Ukuran pemusatan yang paling tahan terhadap pencilan adalah ...', 'pilihan' => ['Rerata', 'Median', 'Varians'], 'kunci' => '1', 'poin' => 40, 'cpmk' => 'CPMK061'],
    ['jenis' => 'pilihan', 'teks' => 'Koefisien korelasi -0,9 menunjukkan hubungan yang ...', 'pilihan' => ['Lemah', 'Kuat dan searah', 'Kuat dan berlawanan arah'], 'kunci' => '2', 'poin' => 30, 'cpmk' => 'CPMK061'],
    ['jenis' => 'pilihan', 'teks' => 'Simpangan baku dipakai untuk mengukur ...', 'pilihan' => ['Sebaran data', 'Jumlah data', 'Nilai tengah data'], 'kunci' => '0', 'poin' => 30, 'cpmk' => 'CPMK061'],
]);
foreach ($mhs as $i => $m) {
    $kirim($kuis, $m, str_split(['120', '110', '120', '020', '122', '010', '120', '011'][$i]), $hari(-64));
}

$uts = $terbit('UTS', ['buka' => $hari(-56, '08:00:00'), 'tutup' => $hari(-56, '10:00:00'), 'durasi' => 100], [
    ['teks' => 'Sebuah sistem memproses 6.000 catatan dalam 2 menit. Hitung throughput-nya per detik dan jelaskan artinya.', 'poin' => 100, 'cpmk' => 'CPMK061', 'kunci' => '50 catatan per detik.', 'rubrik' => "Hitungan benar: 0-60\nPenjelasan tepat: 0-40"],
]);
foreach ($mhs as $i => $m) {
    $kirim($uts, $m, ['Throughput = 6.000 / 120 = 50 catatan per detik. Artinya sistem menyelesaikan 50 catatan setiap detik.'], $hari(-56, '09:30:00'), [[78, 66, 88, 48, 74, 40, 82, 40][$i]], 'Baca lagi perbedaan throughput dan latency.');
}

$t4 = $terbit('Tugas-4: transformasi dan visualisasi', ['tutup' => $hari(-35, '23:59:00'), 'terlambat' => 1], [
    ['teks' => 'Tulis langkah mengubah data suhu per menit menjadi grafik rata-rata per jam.', 'poin' => 100, 'cpmk' => 'CPMK063', 'rubrik' => "Pengelompokan waktu benar: 0-60\nPilihan grafik sesuai: 0-40"],
]);
foreach ($mhs as $i => $m) {
    $kirim($t4, $m, ['Kelompokkan data berdasarkan jam, hitung rata-ratanya, lalu tampilkan sebagai grafik garis.'], $hari($i === 3 ? -34 : -36), [[80, 72, 92, 60, 78, 69, 85, 52][$i]], '', ['Pengelompokan dan jenis grafiknya sudah sesuai. Beri label satuan pada kedua sumbu supaya grafik mudah dibaca.']);
}

$unjuk = $terbit('Unjuk kerja: presentasi proyek', [], [
    ['teks' => 'Kejelasan keputusan', 'poin' => 60, 'cpmk' => 'CPMK081'], ['teks' => 'Penguasaan materi', 'poin' => 40, 'cpmk' => 'CPMK081'],
]);
foreach ($mhs as $i => $m) {
    $kirim($unjuk, $m, [], $hari(-7), [[50, 30], [44, 30], [54, 36], [38, 24], [46, 32], [42, 28], [51, 34], [33, 22]][$i]);
}

$uas = $terbit('UAS', ['buka' => $hari(-1, '08:00:00'), 'tutup' => $hari(6, '23:59:00'), 'petunjuk' => 'Soal contoh untuk simulasi, bukan soal ujian.'], [
    ['teks' => 'Rancang algoritma untuk menghitung rata-rata suhu per menit dari 1.000 sensor yang mengirim data terus-menerus.', 'poin' => 50, 'cpmk' => 'CPMK063', 'kunci' => 'Data dibagi per kunci, dihitung per jendela waktu, lalu digabung; data terlambat ditangani.', 'rubrik' => "Pembagian data: 0-20\nPenggabungan hasil: 0-15\nData terlambat: 0-15"],
    ['teks' => 'Rata-rata suhu kota naik setelah sensor dipasang di pusat kota. Keputusan apa yang Anda sarankan, dan apa dasarnya?', 'poin' => 50, 'cpmk' => 'CPMK081', 'kunci' => 'Kenali bias letak sensor sebelum mengambil keputusan.', 'rubrik' => "Bias dikenali: 0-25\nKeputusan dan ukuran keberhasilan: 0-25"],
]);
$kuat = ['Data dibagi per lokasi sensor, setiap bagian menghitung jumlah dan banyaknya data per menit, lalu hasilnya digabung. Data yang terlambat ditunggu sebentar.', 'Letak sensor tidak merata, jadi kenaikannya belum tentu nyata. Saya menyarankan menambah sensor di wilayah pinggiran sebelum membuat kebijakan.'];
$lemah = ['Setiap menit semua data dibaca berulang dari awal, dijumlahkan, lalu dibagi banyaknya data.', 'Suhu kota memang naik, jadi nilai tertinggi langsung dipakai sebagai dasar menambah ruang hijau di pusat kota.'];
foreach ([1 => [36, 35], 4 => [40, 34], 5 => [31, 33], 6 => [43, 40]] as $i => $n) {
    $kirim($uas, $mhs[$i], $kuat, $hari(-0.4), $n, 'Terima kasih, perhatikan catatan setiap soal.', ['Pembagian datanya sudah tepat. Jelaskan lebih rinci cara menangani data yang terlambat.', 'Bias letak sensor sudah dikenali. Tambahkan ukuran untuk menilai keberhasilan keputusan Anda.']);
}
// Menunggu penilaian: Citra dan Dimas. Andi dan Hadi belum mengerjakan.
$kirim($uas, $mhs[2], $kuat, $hari(-0.3));
$kirim($uas, $mhs[3], $lemah, $hari(-0.2));

// Dua latihan tanpa bobot yang masih terbuka, supaya kuis berwaktu dan tugas kelompok bisa dicoba sebagai mahasiswa.
$terbit('Rancangan algoritma data IoT (latihan)', ['tutup' => $hari(10, '23:59:00'), 'kelompok' => 1, 'petunjuk' => 'Latihan kelompok untuk simulasi. Draf yang disimpan satu anggota terlihat oleh anggota lain.'], [
    ['teks' => 'Tuliskan rancangan algoritma kelompok Anda untuk mendeteksi sensor yang rusak.', 'poin' => 60, 'cpmk' => 'CPMK063', 'rubrik' => "Tanda kerusakan jelas: 0-30\nLangkah dapat dijalankan: 0-30"],
    ['jenis' => 'berkas', 'teks' => 'Unggah diagram atau notebook pendukung. Pakai berkas contoh, bukan berkas asli mahasiswa.', 'poin' => 40, 'cpmk' => 'CPMK063'],
]);
kueri("INSERT INTO kegiatan (mata_kuliah_id, materi_id, jenis, judul, petunjuk, durasi, acak, tutup) SELECT 1, id, 'kuis', 'Kuis latihan berwaktu', 'Waktu 10 menit. Nilainya langsung keluar karena semua soalnya pilihan ganda.', 10, 1, ? FROM materi WHERE mata_kuliah_id = 1 AND urutan = 16", [$hari(13, '23:59:00')]);
$terbit('Kuis latihan berwaktu', [], [
    ['jenis' => 'pilihan', 'teks' => 'Tahap yang menangani data ganda dan data kosong adalah ...', 'pilihan' => ['Pengumpulan', 'Pembersihan', 'Penyajian'], 'kunci' => '1', 'poin' => 50, 'cpmk' => 'CPMK045'],
    ['jenis' => 'pilihan', 'teks' => 'Grafik yang paling sesuai untuk perubahan suhu dari waktu ke waktu adalah ...', 'pilihan' => ['Grafik garis', 'Diagram lingkaran', 'Diagram batang bertumpuk'], 'kunci' => '0', 'poin' => 50, 'cpmk' => 'CPMK063'],
]);
$b->commit();
echo 'siap';
