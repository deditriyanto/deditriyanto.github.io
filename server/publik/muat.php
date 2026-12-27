<?php
// Folder aplikasi sebaiknya di luar folder publik. Jika tidak bisa, taruh di sebelah berkas ini.
$aplikasi = dirname(__DIR__) . '/aplikasi';
if (!is_dir($aplikasi)) {
    $aplikasi = __DIR__ . '/aplikasi';
}
define('APLIKASI', $aplikasi);
require APLIKASI . '/inti.php';
mulai();
