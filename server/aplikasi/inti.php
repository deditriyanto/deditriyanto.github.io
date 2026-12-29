<?php
declare(strict_types=1);

const BATAS_GAGAL_AKUN = 5;
const BATAS_GAGAL_IP = 100; // Satu jaringan kampus sering memakai satu alamat IP.
const LAMA_KUNCI = 900;
const EKSTENSI = ['pdf', 'ppt', 'pptx', 'doc', 'docx', 'xls', 'xlsx', 'csv', 'txt', 'zip', 'ipynb', 'py', 'sql', 'md', 'png', 'jpg', 'jpeg'];

ini_set('display_errors', '0');
ini_set('log_errors', '1');
date_default_timezone_set('Asia/Pontianak');

set_exception_handler(function (Throwable $galat): void {
    error_log((string) $galat);
    http_response_code(500);
    exit('Website sedang bermasalah. Coba lagi beberapa saat lagi.');
});

function konfigurasi(): array
{
    static $isi = null;
    if ($isi === null) {
        $berkas = __DIR__ . '/konfigurasi.php';
        if (!is_file($berkas)) {
            throw new RuntimeException('konfigurasi.php belum dibuat');
        }
        $isi = require $berkas;
    }
    return $isi;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $k = konfigurasi();
        // Halaman simulasi (folder simulasi/ di repositori) memasang database sendiri di sini.
        $pdo = isset($k['pdo']) ? $k['pdo']() : new PDO("mysql:host={$k['db_host']};dbname={$k['db_nama']};charset=utf8mb4", $k['db_pengguna'], $k['db_sandi'], [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
    return $pdo;
}

function kueri(string $sql, array $isi = []): PDOStatement
{
    $p = db()->prepare($sql);
    $p->execute($isi);
    return $p;
}

function mulai(): void
{
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store');
    header("Content-Security-Policy: default-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'none'");
    ini_set('session.use_strict_mode', '1');
    session_name('kuliah');
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => (bool) konfigurasi()['https'], 'path' => '/']);
    session_start();
}

function e(mixed $teks): string
{
    return htmlspecialchars((string) $teks, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function alihkan(string $ke): never
{
    header('Location: ' . $ke, true, 303);
    exit;
}

function kirim(string $nama): string
{
    $nilai = $_POST[$nama] ?? '';
    return is_string($nilai) ? trim($nilai) : '';
}

function pesan(?string $teks = null): string
{
    if ($teks !== null) {
        $_SESSION['pesan'] = $teks;
        return '';
    }
    $lama = $_SESSION['pesan'] ?? '';
    unset($_SESSION['pesan']);
    return $lama;
}

/* Perlindungan formulir (CSRF) */

function csrf(): string
{
    $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}

function periksaFormulir(): void
{
    if (!$_POST && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        http_response_code(413);
        exit('Berkas terlalu besar untuk server ini. Kembali, lalu unggah berkas yang lebih kecil.');
    }
    if (!isset($_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], kirim('csrf'))) {
        http_response_code(403);
        exit('Formulir sudah kedaluwarsa. Kembali, muat ulang halaman, lalu coba lagi.');
    }
}

/* Akun */

function rapiUsername(string $teks): string
{
    return strtoupper((string) preg_replace('/\s+/', '', $teks));
}

function capSandi(array $p): string
{
    return hash('sha256', $p['id'] . '|' . ($p['sandi'] ?? ''));
}

function simpanSesi(array $p): void
{
    session_regenerate_id(true);
    $_SESSION['pengguna'] = (int) $p['id'];
    $_SESSION['cap'] = capSandi($p);
}

// Dibaca dari database setiap kali, supaya akun yang dinonaktifkan atau diganti sandinya langsung keluar.
function pengguna(): ?array
{
    if (empty($_SESSION['pengguna'])) {
        return null;
    }
    $p = kueri('SELECT * FROM pengguna WHERE id = ? AND aktif = 1', [$_SESSION['pengguna']])->fetch();
    if (!$p || !hash_equals(capSandi($p), $_SESSION['cap'] ?? '')) {
        unset($_SESSION['pengguna'], $_SESSION['cap']);
        return null;
    }
    return $p;
}

function wajibMasuk(?string $peran = null): array
{
    $p = pengguna();
    if (!$p) {
        alihkan('kuliah.php');
    }
    if ($p['sandi'] === null) {
        alihkan('sandi.php');
    }
    if ($peran !== null && $p['peran'] !== $peran) {
        http_response_code(403);
        exit('Halaman ini khusus dosen.');
    }
    return $p;
}

/** Mengembalikan pesan galat, atau null jika berhasil masuk. */
function masuk(string $username, string $sandi): ?string
{
    $username = rapiUsername($username);
    $batas = [
        hash('sha256', 'akun|' . $username) => BATAS_GAGAL_AKUN,
        hash('sha256', 'ip|' . ($_SERVER['REMOTE_ADDR'] ?? '')) => BATAS_GAGAL_IP,
    ];
    kueri('DELETE FROM percobaan_masuk WHERE waktu < ?', [time() - LAMA_KUNCI]);
    foreach ($batas as $kunci => $maks) {
        if ((int) kueri('SELECT COUNT(*) FROM percobaan_masuk WHERE kunci = ?', [$kunci])->fetchColumn() >= $maks) {
            return 'Terlalu banyak percobaan. Tunggu 15 menit, lalu coba lagi.';
        }
    }

    $p = kueri('SELECT * FROM pengguna WHERE username = ? AND aktif = 1', [$username])->fetch() ?: null;
    // Hash tiruan menyamakan lama jawaban, supaya NIM yang terdaftar tidak ketahuan dari waktunya.
    $cocok = password_verify($sandi, $p['sandi'] ?? '$2y$10$16vI90GBR/Mw5HA3H1NPoOpehcZGeO1okHnv52VubJbC2X43I.iXa');
    if ($p && $p['sandi'] === null) {
        $cocok = $p['peran'] === 'mahasiswa' && hash_equals($username, rapiUsername($sandi));
    }
    if (!$p || !$cocok) {
        foreach (array_keys($batas) as $kunci) {
            kueri('INSERT INTO percobaan_masuk (kunci, waktu) VALUES (?, ?)', [$kunci, time()]);
        }
        return 'NIM atau password tidak cocok. Periksa lagi, lalu coba masuk.';
    }
    kueri('DELETE FROM percobaan_masuk WHERE kunci = ?', [array_key_first($batas)]);
    simpanSesi($p);
    return null;
}

/** Mengembalikan pesan galat, atau null jika sandi memenuhi syarat. */
function periksaSandi(string $sandi, string $ulang, string $username): ?string
{
    if (strlen($sandi) < 8) {
        return 'Password minimal 8 karakter.';
    }
    if (strlen($sandi) > 72) {
        return 'Password terlalu panjang. Pakai paling banyak 72 karakter.';
    }
    if (rapiUsername($sandi) === $username) {
        return 'Password tidak boleh sama dengan NIM atau username.';
    }
    return $sandi === $ulang ? null : 'Kedua password tidak sama.';
}

/* Tautan dan berkas */

function tautan(string $nilai, string $teks, string $label = ''): string
{
    if ($nilai === '') {
        return '';
    }
    $label = $label === '' ? '' : ' aria-label="' . e($label) . '"';
    if (str_starts_with($nilai, 'berkas:')) {
        return '<a href="berkas.php?id=' . (int) substr($nilai, 7) . '"' . $label . '>' . e($teks) . '</a>';
    }
    return '<a href="' . e($nilai) . '" target="_blank" rel="noopener"' . $label . '>' . e($teks) . '</a>';
}

function hapusBerkas(string $nilai): void
{
    if (!str_starts_with($nilai, 'berkas:')) {
        return;
    }
    $id = (int) substr($nilai, 7);
    $nama = kueri('SELECT nama_simpan FROM berkas WHERE id = ?', [$id])->fetchColumn();
    if ($nama) {
        kueri('DELETE FROM berkas WHERE id = ?', [$id]);
        @unlink(__DIR__ . '/berkas/' . $nama);
    }
}

/** Menyimpan satu unggahan. Mengembalikan id berkas, atau null jika tidak ada yang diunggah. */
function terimaBerkas(?array $berkas, int $mk, ?int $kiriman = null): ?int
{
    if (!$berkas || !is_int($berkas['error'] ?? null) || $berkas['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    $maks = (int) konfigurasi()['ukuran_berkas_mb'];
    if (in_array($berkas['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true) || $berkas['size'] > $maks * 1048576) {
        throw new InvalidArgumentException("Berkas terlalu besar. Batasnya $maks MB.");
    }
    if ($berkas['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Unggahan gagal, kode ' . $berkas['error']);
    }
    $asli = basename(str_replace('\\', '/', $berkas['name']));
    if (!in_array(strtolower(pathinfo($asli, PATHINFO_EXTENSION)), EKSTENSI, true)) {
        throw new InvalidArgumentException('Jenis berkas ini tidak didukung. Pakai ' . implode(', ', EKSTENSI) . '.');
    }
    $simpan = bin2hex(random_bytes(16));
    if (!move_uploaded_file($berkas['tmp_name'], __DIR__ . '/berkas/' . $simpan)) {
        throw new RuntimeException('Folder aplikasi/berkas tidak bisa ditulisi');
    }
    kueri('INSERT INTO berkas (mata_kuliah_id, kiriman_id, nama_asli, nama_simpan) VALUES (?, ?, ?, ?)', [$mk, $kiriman, mb_substr($asli, -200), $simpan]);
    return (int) db()->lastInsertId();
}

/** Mengolah isian tautan atau unggahan. Nilai lama dipakai jika tidak ada yang diubah. */
function terimaTautan(string $kolom, string $lama, int $mk): string
{
    $id = terimaBerkas($_FILES[$kolom . '_berkas'] ?? null, $mk);
    if ($id) {
        return 'berkas:' . $id;
    }
    $alamat = kirim($kolom);
    if ($alamat !== '') {
        if (!preg_match('~^https?://\S+$~i', $alamat) || strlen($alamat) > 500) {
            throw new InvalidArgumentException('Tautan harus diawali https:// dan tidak memakai spasi.');
        }
        return $alamat;
    }
    return str_starts_with($lama, 'berkas:') && kirim($kolom . '_hapus') === '' ? $lama : '';
}

function isianTautan(string $kolom, string $label, string $nilai): string
{
    $berkas = str_starts_with($nilai, 'berkas:') ? (string) kueri('SELECT nama_asli FROM berkas WHERE id = ?', [(int) substr($nilai, 7)])->fetchColumn() : '';
    return '<fieldset><legend>' . $label . '</legend>'
        . ($berkas === '' ? '' : '<p>' . tautan($nilai, $berkas) . '</p><label class="centang"><input type="checkbox" name="' . $kolom . '_hapus" value="1"> Hapus berkas ini</label>')
        . '<label>Unggah berkas<input type="file" name="' . $kolom . '_berkas" accept=".' . implode(',.', EKSTENSI) . '"></label>'
        . '<label>atau tautan<input type="url" name="' . $kolom . '" value="' . ($berkas === '' ? e($nilai) : '') . '" placeholder="https://"></label></fieldset>';
}

function tombol(string $aksi, string $teks, int $id = 0, string $yakin = '', string $tambahan = ''): string
{
    return '<form method="post"' . ($yakin === '' ? '' : ' data-yakin="' . e($yakin) . '"') . '>' . csrf() . $tambahan
        . '<input type="hidden" name="id" value="' . $id . '"><button class="teks" name="aksi" value="' . $aksi . '">' . $teks . '</button></form>';
}

/* Tampilan */

function kepala(string $judul, ?array $p = null, string $tambahan = ''): void
{
    ?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> | Dedi Triyanto</title>
<meta name="robots" content="noindex">
<meta name="theme-color" content="#8ecbf0">
<link rel="icon" href="aset/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="aset/gaya.css">
<link rel="stylesheet" href="aset/kelola.css">
<?= $tambahan ?>
</head>
<body>
<a class="lewati" href="#isi">Langsung ke isi</a>
<header class="wadah kepala">
<a class="nama" href="index.html">Dedi Triyanto</a>
<nav aria-label="Menu utama"><?php if ($p && $p['peran'] === 'dosen'): ?><a href="lms.php">Perkuliahan</a><a href="obe.php">Penilaian OBE</a><a href="dosen.php">Akun mahasiswa</a><?php endif ?><a href="kuliah.php">Mata kuliah</a><?php if ($p): ?><a href="sandi.php">Password</a><form method="post" action="keluar.php"><?= csrf() ?><button>Keluar</button></form><?php else: ?><a href="publikasi.html">Publikasi</a><a href="index.html#kontak">Kontak</a><?php endif ?></nav>
</header>
<main id="isi">
<?php
    $teks = pesan();
    if ($teks !== '') {
        echo '<div class="wadah"><p class="kabar" role="status">' . e($teks) . '</p></div>';
    }
}

function kaki(string $skrip = ''): void
{
    ?></main>
<footer class="kaki kecil"><div class="wadah"><p><a href="index.html#kontak">Kontak dan konsultasi</a></p><p>Rekayasa Sistem Komputer, FMIPA, Universitas Tanjungpura</p></div></footer>
<script src="aset/kelola.js"></script>
<?= $skrip ?>
</body>
</html>
<?php
}
