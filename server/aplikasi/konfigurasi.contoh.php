<?php
// Salin berkas ini menjadi konfigurasi.php, lalu isi. Jangan mengunggah konfigurasi.php ke GitHub.
return [
    'db_host' => 'localhost',
    'db_nama' => '',
    'db_pengguna' => '',
    'db_sandi' => '',

    // Kata rahasia untuk membuat akun dosen pertama di pasang.php. Kosongkan lagi setelah selesai.
    'kunci_pasang' => '',

    // Biarkan true jika website memakai https. Ubah ke false hanya untuk mencoba di komputer sendiri.
    'https' => true,

    'ukuran_berkas_mb' => 20,

    // Kunci API Claude untuk asisten AI (https://platform.claude.com). Kosongkan jika belum ada; penilaian tetap bisa lewat salin perintah.
    'kunci_ai' => '',
    'model_ai' => 'claude-opus-5-6',
];
