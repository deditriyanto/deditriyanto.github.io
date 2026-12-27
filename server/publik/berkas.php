<?php
require __DIR__ . '/muat.php';
wajibMasuk();
$b = kueri('SELECT * FROM berkas WHERE id = ?', [(int) ($_GET['id'] ?? 0)])->fetch();
$jalur = $b ? APLIKASI . '/berkas/' . $b['nama_simpan'] : '';
if (!$b || !is_file($jalur)) {
    http_response_code(404);
    exit('Berkas tidak ditemukan.');
}
session_write_close();
$pdf = strtolower(pathinfo($b['nama_asli'], PATHINFO_EXTENSION)) === 'pdf';
$ascii = preg_replace('/[^A-Za-z0-9._ -]/', '_', $b['nama_asli']);
header('Content-Type: ' . ($pdf ? 'application/pdf' : 'application/octet-stream'));
header('Content-Disposition: ' . ($pdf ? 'inline' : 'attachment') . "; filename=\"$ascii\"; filename*=UTF-8''" . rawurlencode($b['nama_asli']));
header('Content-Length: ' . filesize($jalur));
while (ob_get_level()) {
    ob_end_clean();
}
readfile($jalur);
