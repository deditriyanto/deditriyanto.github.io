<?php
require __DIR__ . '/muat.php';

$p = pengguna() ?? alihkan('kuliah.php');
$pertama = $p['sandi'] === null;
$galat = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksaFormulir();
    $baru = is_string($_POST['baru'] ?? null) ? $_POST['baru'] : '';
    $ulang = is_string($_POST['ulang'] ?? null) ? $_POST['ulang'] : '';
    $lama = is_string($_POST['lama'] ?? null) ? $_POST['lama'] : '';
    if (!$pertama && !password_verify($lama, $p['sandi'])) {
        $galat = 'Password lama tidak cocok.';
    } else {
        $galat = periksaSandi($baru, $ulang, $p['username']);
    }
    if ($galat === null) {
        kueri('UPDATE pengguna SET sandi = ? WHERE id = ?', [password_hash($baru, PASSWORD_BCRYPT), $p['id']]);
        simpanSesi(kueri('SELECT * FROM pengguna WHERE id = ?', [$p['id']])->fetch());
        pesan('Password baru sudah disimpan.');
        alihkan($p['peran'] === 'dosen' ? 'dosen.php' : 'kuliah.php');
    }
}
kepala('Ganti password', $p);
?>
<section class="wadah dua masuk"><div><h1><?= $pertama ? 'Buat password baru' : 'Ganti password' ?></h1><p class="redup"><?= $pertama ? 'Anda masuk dengan password awal. Buat password sendiri untuk melanjutkan.' : 'Setelah diganti, perangkat lain yang masih masuk akan keluar.' ?></p></div>
<form method="post"><?= csrf() ?>
<input type="text" name="username" value="<?= e($p['username']) ?>" autocomplete="username" hidden>
<?php if (!$pertama): ?><label for="lama">Password lama</label><input id="lama" name="lama" type="password" autocomplete="current-password" required><?php endif ?>
<label for="baru">Password baru</label><input id="baru" name="baru" type="password" autocomplete="new-password" minlength="8" maxlength="72" aria-describedby="syarat" required>
<p id="syarat" class="redup">Minimal 8 karakter dan tidak sama dengan NIM.</p>
<label for="ulang">Ulangi password baru</label><input id="ulang" name="ulang" type="password" autocomplete="new-password" maxlength="72" required>
<p class="salah" role="alert"><?= e($galat) ?></p><button class="tombol">Simpan password</button></form></section>
<?php kaki();
