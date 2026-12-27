<?php
// Membuat akun dosen pertama. Berhenti berfungsi setelah ada satu akun dosen.
require __DIR__ . '/muat.php';

$kunci = (string) konfigurasi()['kunci_pasang'];
if ($kunci === '' || kueri("SELECT COUNT(*) FROM pengguna WHERE peran = 'dosen'")->fetchColumn() > 0) {
    http_response_code(404);
    exit('Halaman ini tidak aktif.');
}
$galat = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksaFormulir();
    $username = rapiUsername(kirim('username'));
    $sandi = is_string($_POST['baru'] ?? null) ? $_POST['baru'] : '';
    $ulang = is_string($_POST['ulang'] ?? null) ? $_POST['ulang'] : '';
    if (!hash_equals($kunci, kirim('kunci'))) {
        sleep(1);
        $galat = 'Kunci pasang tidak cocok dengan konfigurasi.php.';
    } elseif (!preg_match('/^[A-Z0-9._-]{3,40}$/', $username)) {
        $galat = 'Username 3 sampai 40 huruf atau angka, tanpa spasi.';
    } else {
        $galat = periksaSandi($sandi, $ulang, $username);
    }
    if ($galat === null) {
        kueri("INSERT INTO pengguna (username, nama, peran, sandi) VALUES (?, ?, 'dosen', ?)", [$username, mb_substr(kirim('nama'), 0, 150), password_hash($sandi, PASSWORD_BCRYPT)]);
        pesan('Akun dosen sudah dibuat. Silakan masuk, lalu kosongkan kunci_pasang di konfigurasi.php.');
        alihkan('kuliah.php');
    }
}
kepala('Pasang');
?>
<section class="wadah dua masuk"><div><h1>Akun dosen pertama</h1><p class="redup">Halaman ini mati sendiri setelah akun dibuat.</p></div>
<form method="post"><?= csrf() ?>
<label for="kunci">Kunci pasang</label><input id="kunci" name="kunci" type="password" autocomplete="off" required>
<label for="username">Username</label><input id="username" name="username" value="<?= e(kirim('username')) ?>" autocomplete="username" maxlength="40" required>
<label for="nama">Nama</label><input id="nama" name="nama" value="<?= e(kirim('nama')) ?>" maxlength="150" required>
<label for="baru">Password</label><input id="baru" name="baru" type="password" autocomplete="new-password" minlength="8" maxlength="72" required>
<label for="ulang">Ulangi password</label><input id="ulang" name="ulang" type="password" autocomplete="new-password" maxlength="72" required>
<p class="salah" role="alert"><?= e($galat) ?></p><button class="tombol">Buat akun</button></form></section>
<?php kaki();
