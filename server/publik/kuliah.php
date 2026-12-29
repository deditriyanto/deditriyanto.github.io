<?php
require __DIR__ . '/muat.php';

$p = pengguna();
$tujuan = is_string($_GET['mk'] ?? null) ? $_GET['mk'] : '';
$alamat = 'kuliah.php' . ($tujuan === '' ? '' : '?mk=' . rawurlencode($tujuan));

if (!$p) {
    $galat = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        periksaFormulir();
        $galat = masuk(kirim('nim'), kirim('password'));
        if ($galat === null) {
            alihkan(pengguna()['peran'] === 'dosen' ? 'dosen.php' : $alamat);
        }
    }
    kepala('Masuk ke mata kuliah');
    ?>
<section class="wadah dua masuk"><div><h1>Mata kuliah</h1><p class="redup">Halaman ini khusus mahasiswa. Masuk dengan NIM Anda.</p></div>
<form method="post" action="<?= e($alamat) ?>"><?= csrf() ?>
<label for="nim">NIM</label><input id="nim" name="nim" value="<?= e(kirim('nim')) ?>" autocomplete="username" autocapitalize="characters" spellcheck="false" maxlength="40" required>
<label for="sandi">Password</label><input id="sandi" name="password" type="password" autocomplete="current-password" maxlength="100" required>
<p class="salah" role="alert"><?= e($galat) ?></p><button class="tombol">Masuk</button></form></section>
<?php
    kaki();
    exit;
}

wajibMasuk();
if ($tujuan === '') {
    kepala('Mata kuliah', $p);
    echo '<section class="wadah dua"><div><h1>Mata kuliah</h1></div><ul class="daftar mk">';
    foreach (kueri('SELECT * FROM mata_kuliah ORDER BY urutan, nama') as $k) {
        echo '<li><a href="kuliah.php?mk=' . e(rawurlencode($k['kode'])) . '"><span><b>' . e($k['nama']) . '</b><small>' . e($k['ringkasan']) . '</small></span><small>' . e($k['jenjang']) . '</small></a></li>';
    }
    echo '</ul></section>';
    kaki();
    exit;
}

$k = kueri('SELECT * FROM mata_kuliah WHERE kode = ?', [$tujuan])->fetch();
if (!$k) {
    http_response_code(404);
    kepala('Mata kuliah tidak ditemukan', $p);
    echo '<section class="wadah kosong"><h1>Mata kuliah tidak ditemukan</h1><p class="redup">Alamatnya mungkin salah ketik.</p><a href="kuliah.php">Lihat daftar mata kuliah</a></section>';
    kaki();
    exit;
}
$materi = kueri('SELECT * FROM materi WHERE mata_kuliah_id = ? ORDER BY urutan, id', [$k['id']])->fetchAll();
$nilai = kueri('SELECT * FROM penilaian WHERE mata_kuliah_id = ? ORDER BY urutan, id', [$k['id']])->fetchAll();
// Tugas dengan tanggal terdekat; tugas yang lewat tidak tampil.
$tugas = kueri('SELECT * FROM tugas WHERE mata_kuliah_id = ? AND (tanggal IS NULL OR tanggal >= ?) ORDER BY tanggal IS NULL, tanggal, id', [$k['id'], date('Y-m-d')])->fetchAll();

function tanggalIndonesia(string $t): string
{
    $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
    $bulan = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
    $d = new DateTimeImmutable($t);
    return $hari[(int) $d->format('w')] . ', ' . $d->format('j') . ' ' . $bulan[(int) $d->format('n') - 1] . ' ' . $d->format('Y');
}

kepala($k['nama'], $p);
$waktu = implode(', ', array_filter([$k['jadwal'], $k['ruang']]));
?>
<section class="pita"><div class="wadah"><div><h1><?= e($k['nama']) ?></h1><p><?= e($k['pengantar'] ?: $k['ringkasan']) ?></p></div>
<?php if ($waktu || $k['kelas']): ?><div><p><?= e($waktu) ?></p><p><?= e($k['kelas']) ?></p></div><?php endif ?></div></section>
<?php foreach ($tugas as $i => $t): ?>
<section class="tugas"><div class="wadah"><p><strong><?= $i ? 'Tugas lain' : 'Tugas berikutnya' ?>:</strong> <?= e($t['judul']) ?><?= $t['tanggal'] ? ', dikumpulkan ' . e(tanggalIndonesia($t['tanggal'])) : '' ?>.</p><?= tautan($t['petunjuk'], 'Lihat petunjuk tugas') ?></div></section>
<?php endforeach ?>
<?php if ($materi): ?>
<section class="wadah dua"><div><h2>Materi per pertemuan</h2><?php if ($k['topik_sementara']): ?><p class="redup">Daftar topik masih sementara dan dapat berubah.</p><?php endif ?></div><ol class="daftar materi">
<?php foreach ($materi as $i => $m): ?><li><span class="no"><?= $i + 1 ?></span><b><?= e($m['topik']) ?></b><span><?= tautan($m['slide'], 'Slide', 'Slide ' . $m['topik']) . tautan($m['latihan'], 'Latihan', 'Latihan ' . $m['topik']) ?></span></li>
<?php endforeach ?></ol></section>
<?php endif ?>
<?php if ($nilai): ?>
<section class="nilai"><div class="wadah"><h2>Penilaian</h2><div class="kisi"><?php foreach ($nilai as $n): ?><div><?php if ($n['bobot'] !== ''): ?><p class="bobot"><?= e($n['bobot']) ?>%</p><?php endif ?><h3><?= e($n['nama']) ?></h3><p><?= e($n['isi']) ?></p></div><?php endforeach ?></div></div></section>
<?php endif ?>
<?php if (!$materi && !$nilai): ?>
<section class="wadah kosong"><h2>Materi sedang disiapkan</h2><p class="redup">Materi, tugas, dan penilaian mata kuliah ini akan ditampilkan di sini.</p><a href="kuliah.php">Lihat mata kuliah lain</a></section>
<?php endif ?>
<?php kaki();
