<?php
// Capaian OBE untuk dosen. Hitungan CPMK dan CPL memakai aset/obe-hitung.js, sama dengan halaman contoh.
require __DIR__ . '/muat.php';
require APLIKASI . '/lms.php';
require APLIKASI . '/ai.php';
$p = wajibMasuk('dosen');
$k = kueri('SELECT * FROM mata_kuliah WHERE id = ?', [(int) ($_GET['mk'] ?? 0)])->fetch();
if (!$k) {
    kepala('Capaian OBE', $p);
    echo '<section class="wadah kelola"><h1>Capaian OBE</h1><ul class="daftar mk">';
    foreach (kueri('SELECT k.id, k.nama, o.mata_kuliah_id AS ada FROM mata_kuliah k LEFT JOIN obe o ON o.mata_kuliah_id = k.id ORDER BY k.urutan, k.nama') as $x) {
        echo '<li><a href="obe.php?mk=' . (int) $x['id'] . '"><b>' . e($x['nama']) . '</b><small>' . ($x['ada'] ? '' : 'CPL dan CPMK belum diisi') . '</small></a></li>';
    }
    echo '</ul></section>';
    kaki();
    exit;
}
$mk = (int) $k['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksaFormulir();
    $d = json_decode(kirim('data'), true, 32);
    $kode = fn ($x) => is_string($x) && preg_match('/^[\w .-]{1,60}$/u', $x);
    $sah = is_array($d) && strlen(kirim('data')) < 1000000 && is_array($d['komponen'] ?? null) && is_array($d['cpmk'] ?? null) && is_array($d['cpl'] ?? null) && is_array($d['bobot'] ?? null)
        && is_numeric($d['ambang'] ?? null) && is_numeric($d['target'] ?? null)
        && !array_filter($d['komponen'], fn ($x) => !$kode($x['id'] ?? null) || !is_string($x['nama'] ?? null))
        && !array_filter($d['cpmk'], fn ($x) => !$kode($x['kode'] ?? null) || !is_string($x['isi'] ?? null) || !is_array($x['cpl'] ?? null))
        && !array_filter($d['cpl'], fn ($x) => !$kode($x['kode'] ?? null))
        && !array_filter($d['bobot'], fn ($b) => !is_array($b) || array_filter($b, fn ($n) => !is_numeric($n)));
    if (!$sah) {
        http_response_code(400);
        exit('Data tidak dikenali');
    }
    $simpan = array_intersect_key($d, array_flip(['prodi', 'tahun', 'ambang', 'target', 'pisah', 'komponen', 'cpl', 'cpmk', 'bobot', 'tindak']));
    // Objek kosong harus tetap objek, bukan daftar.
    $simpan['tindak'] = (object) ($simpan['tindak'] ?? []);
    $teks = json_encode($simpan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
    kueri('INSERT INTO obe (mata_kuliah_id, data) VALUES (?, ?) ON DUPLICATE KEY UPDATE data = VALUES(data)', [$mk, $teks]);
    http_response_code(204);
    exit;
}

$obe = dataObe($mk) + ['prodi' => 'S1 Rekayasa Sistem Komputer, FMIPA Universitas Tanjungpura', 'tahun' => '', 'ambang' => 50, 'target' => 85, 'pisah' => false, 'komponen' => [], 'cpl' => [], 'cpmk' => [], 'bobot' => [], 'tindak' => []];
$obe['bobot'] = (object) $obe['bobot'];
$obe['tindak'] = (object) $obe['tindak'];
$nilai = array_map(fn ($m) => ['no' => $m['no'], 'n' => (object) $m['n']], nilaiKomponen($mk));
$data = ['mk' => ['id' => "mk$mk", 'nama' => $k['nama']] + $obe + ['nilai' => $nilai], 'nomor' => $mk, 'ai' => aiAktif(), 'temuan' => periksaKeselarasan($mk, dataObe($mk))];

// Grafik di halaman ini memakai atribut style untuk panjang batang.
header("Content-Security-Policy: default-src 'self'; style-src 'self' 'unsafe-inline'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
kepala('Capaian OBE ' . $k['nama'], $p, '<link rel="stylesheet" href="aset/obe.css">');
?>
<div class="obe"><section class="pita"><div class="wadah" data-judul></div></section>
<nav class="tab" aria-label="Bagian penilaian"><div class="wadah" data-tab></div></nav>
<div class="wadah kabar" data-kabar role="status"></div>
<div class="wadah panel" data-panel></div>
<input type="file" id="berkas" accept=".xlsx" hidden><form id="obe-csrf"><?= csrf() ?></form></div>
<script type="application/json" id="obe-isi"><?= json_encode($data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_THROW_ON_ERROR) ?></script>
<?php
$skrip = '';
foreach (['obe-server', 'obe-hitung', 'obe-berkas', 'obe-asisten', 'obe'] as $x) {
    $skrip .= "<script src=\"aset/$x.js\"></script>\n";
}
kaki($skrip);
