<?php
require __DIR__ . '/muat.php';
require APLIKASI . '/lms.php';

$p = pengguna();
$tujuan = is_string($_GET['mk'] ?? null) ? $_GET['mk'] : '';
$alamat = 'kuliah.php' . ($tujuan === '' ? '' : '?mk=' . rawurlencode($tujuan));

if (!$p) {
    $galat = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        periksaFormulir();
        $galat = masuk(kirim('nim'), kirim('password'));
        if ($galat === null) {
            alihkan(pengguna()['peran'] === 'dosen' && $tujuan === '' ? 'lms.php' : $alamat);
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

$p = wajibMasuk();
if ($tujuan === '') {
    kepala('Mata kuliah', $p);
    echo '<section class="wadah dua"><div><h1>Mata kuliah</h1></div><ul class="daftar mk">';
    $daftar = $p['peran'] === 'dosen'
        ? kueri('SELECT * FROM mata_kuliah ORDER BY urutan, nama')->fetchAll()
        : kueri('SELECT k.* FROM mata_kuliah k JOIN peserta s ON s.mata_kuliah_id = k.id WHERE s.pengguna_id = ? ORDER BY k.urutan, k.nama', [$p['id']])->fetchAll();
    foreach ($daftar as $k) {
        echo '<li><a href="kuliah.php?mk=' . e(rawurlencode($k['kode'])) . '"><span><b>' . e($k['nama']) . '</b><small>' . e($k['ringkasan']) . '</small></span><small>' . e($k['jenjang']) . '</small></a></li>';
    }
    if (!$daftar) {
        echo '<li class="kosong-baris">Anda belum terdaftar di mata kuliah mana pun. Hubungi dosen Anda.</li>';
    }
    echo '</ul></section>';
    kaki();
    exit;
}

$k = kueri('SELECT * FROM mata_kuliah WHERE kode = ?', [$tujuan])->fetch();
if (!$k || !terdaftar((int) $k['id'], $p)) {
    http_response_code(404);
    kepala('Mata kuliah tidak ditemukan', $p);
    echo '<section class="wadah kosong"><h1>Mata kuliah tidak ditemukan</h1><p class="redup">Alamatnya mungkin salah ketik, atau Anda belum terdaftar di mata kuliah ini.</p><a href="kuliah.php">Lihat daftar mata kuliah</a></section>';
    kaki();
    exit;
}
$materi = kueri('SELECT * FROM materi WHERE mata_kuliah_id = ? ORDER BY urutan, id', [$k['id']])->fetchAll();
$nilai = kueri('SELECT * FROM penilaian WHERE mata_kuliah_id = ? ORDER BY urutan, id', [$k['id']])->fetchAll();
$perPekan = $lain = $dekat = [];
foreach (kueri('SELECT * FROM kegiatan WHERE mata_kuliah_id = ? AND terbit = 1 ORDER BY tutup IS NULL, tutup, id', [$k['id']])->fetchAll() as $g) {
    kirimYangHabis($g);
    $g['kiriman'] = $p['peran'] === 'mahasiswa' ? kirimanMahasiswa($g, (int) $p['id']) : null;
    $g['keadaan'] = keadaan($g);
    $g['materi_id'] ? $perPekan[$g['materi_id']][] = $g : $lain[] = $g;
    if ($g['jenis'] !== 'luar' && in_array($g['keadaan'], ['buka', 'terlambat'], true) && empty($g['kiriman']['dikirim'])) {
        $dekat[] = $g;
    }
}
// Pekan berjalan adalah pekan terakhir yang tanggal kuliahnya sudah tiba.
$berjalan = 0;
foreach ($materi as $m) {
    if ($m['tanggal'] && $m['tanggal'] <= date('Y-m-d')) {
        $berjalan = (int) $m['id'];
    }
}

function statusKegiatan(array $g): string
{
    $r = $g['kiriman'];
    if ($r && $r['dinilai']) {
        return 'Nilai ' . angkaTeks($r['nilai']);
    }
    if ($g['jenis'] === 'luar') {
        return 'Dinilai dosen di kelas';
    }
    if ($r && $r['dikirim']) {
        return 'Terkirim, menunggu penilaian';
    }
    return match ($g['keadaan']) {
        'belum' => 'Dibuka ' . waktuTeks($g['buka']),
        'tutup' => 'Sudah ditutup',
        'terlambat' => 'Lewat tenggat, masih bisa dikirim',
        default => ($r ? 'Draf tersimpan' : 'Belum dikerjakan') . ($g['tutup'] ? ', tenggat ' . waktuTeks($g['tutup']) : ''),
    };
}

function daftarKegiatan(array $daftar): string
{
    $h = '';
    foreach ($daftar as $g) {
        $h .= '<li><span class="jenis">' . JENIS[$g['jenis']] . ($g['kelompok'] ? ' kelompok' : '') . '</span><a href="kegiatan.php?id=' . (int) $g['id'] . '">' . e($g['judul']) . '</a><span class="redup">' . e(statusKegiatan($g)) . '</span></li>';
    }
    return $h === '' ? '' : '<ul class="kegiatan">' . $h . '</ul>';
}

kepala($k['nama'], $p);
$waktu = implode(', ', array_filter([$k['jadwal'], $k['ruang']]));
?>
<section class="pita"><div class="wadah"><div><h1><?= e($k['nama']) ?></h1><p><?= e($k['pengantar'] ?: $k['ringkasan']) ?></p></div>
<?php if ($waktu || $k['kelas']): ?><div><p><?= e($waktu) ?></p><p><?= e($k['kelas']) ?></p></div><?php endif ?></div></section>
<?php if ($dekat): ?>
<section class="tugas"><div class="wadah"><div class="perlu"><h2>Perlu dikerjakan</h2><?= daftarKegiatan($dekat) ?></div></div></section>
<?php endif ?>
<?php if ($materi || $lain): ?>
<section class="wadah pekan"><h2>Rencana per pekan</h2><?php if ($k['topik_sementara']): ?><p class="redup">Rencana ini masih sementara dan dapat berubah.</p><?php endif ?>
<?php foreach ($materi as $m): ?>
<details<?= (int) $m['id'] === $berjalan ? ' open' : '' ?>><summary><span class="no"><?= (int) $m['urutan'] ?></span><b><?= e($m['topik']) ?></b><small><?= (int) $m['id'] === $berjalan ? 'Pekan ini' : e(waktuTeks($m['tanggal'])) ?></small></summary>
<div class="rinci"><?php foreach (['kemampuan' => 'Kemampuan akhir', 'uraian' => 'Pokok bahasan', 'metode' => 'Metode'] as $kolom => $label): if (trim((string) $m[$kolom]) !== ''): ?>
<div><h3><?= $label ?></h3><p><?= nl2br(e($m[$kolom])) ?><?= $kolom === 'kemampuan' && $m['cpmk'] !== '' ? ' (' . e($m['cpmk']) . ')' : '' ?></p></div><?php endif; endforeach ?>
<?php if ($m['slide'] . $m['latihan'] !== ''): ?><p class="tautan"><?= tautan($m['slide'], 'Slide', 'Slide ' . $m['topik']) . tautan($m['latihan'], 'Bahan latihan', 'Bahan latihan ' . $m['topik']) ?></p><?php endif ?>
<?= daftarKegiatan($perPekan[$m['id']] ?? []) ?></div></details>
<?php endforeach ?>
<?php if ($lain): ?><h3 class="lain">Kegiatan lain</h3><?= daftarKegiatan($lain) ?><?php endif ?></section>
<?php endif ?>
<?php $obe = dataObe((int) $k['id']); if ($obe): ?>
<section class="nilai"><div class="wadah"><h2>Bobot penilaian</h2><div class="kisi"><?php foreach ($obe['komponen'] as $x): $b = array_sum(array_map(fn ($c) => (float) ($c[$x['id']] ?? 0), $obe['bobot'])); if ($b > 0): ?><div><p class="bobot"><?= angkaTeks($b) ?>%</p><h3><?= e($x['nama']) ?></h3><p>Mengukur <?= e(implode(' dan ', cpmkKomponen($obe, $x['id']))) ?></p></div><?php endif; endforeach ?></div></div></section>
<?php $nilai = []; endif ?>
<?php if ($nilai): ?>
<section class="nilai"><div class="wadah"><h2>Penilaian</h2><div class="kisi"><?php foreach ($nilai as $n): ?><div><?php if ($n['bobot'] !== ''): ?><p class="bobot"><?= e($n['bobot']) ?>%</p><?php endif ?><h3><?= e($n['nama']) ?></h3><p><?= e($n['isi']) ?></p></div><?php endforeach ?></div></div></section>
<?php endif ?>
<?php if (!$materi && !$nilai && !$lain && !$obe): ?>
<section class="wadah kosong"><h2>Materi sedang disiapkan</h2><p class="redup">Materi, tugas, dan penilaian mata kuliah ini akan ditampilkan di sini.</p><a href="kuliah.php">Lihat mata kuliah lain</a></section>
<?php endif ?>
<?php kaki();
