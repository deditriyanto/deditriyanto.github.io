<?php
// Dipanggil dari halaman dosen, satu kiriman per permintaan supaya tidak melewati batas waktu server.
require __DIR__ . '/muat.php';
require APLIKASI . '/lms.php';
require APLIKASI . '/ai.php';
wajibMasuk('dosen');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    alihkan('lms.php');
}
periksaFormulir();
session_write_close();
set_time_limit(270);
header('Content-Type: application/json; charset=utf-8');
try {
    if (kirim('aksi') === 'draf') {
        $perintah = kirim('perintah');
        if ($perintah === '' || mb_strlen($perintah) > 100000) {
            throw new GalatAi('Perintah kosong atau terlalu panjang.');
        }
        $hasil = ['teks' => panggilAi([['type' => 'text', 'text' => $perintah]], 'Anda membantu dosen perguruan tinggi di Indonesia mengelola kurikulum OBE.')];
    } else {
        $r = kueri('SELECT * FROM kiriman WHERE id = ?', [(int) kirim('kiriman')])->fetch() ?: throw new GalatAi('Kiriman tidak ditemukan.');
        usulkanNilai(kegiatan((int) $r['kegiatan_id']), $r);
        $hasil = ['beres' => true];
    }
} catch (GalatAi $x) {
    $hasil = ['galat' => $x->getMessage()];
}
echo json_encode($hasil, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
