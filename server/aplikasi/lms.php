<?php
declare(strict_types=1);

// Aturan perkuliahan: peserta, kegiatan, kiriman, dan nilai. Tidak mencetak tampilan utuh.

const JENIS = ['kuis' => 'Kuis', 'tugas' => 'Tugas', 'uts' => 'UTS', 'uas' => 'UAS', 'luar' => 'Penilaian di luar LMS'];
const JENIS_SOAL = ['pilihan' => 'Pilihan ganda', 'uraian' => 'Uraian', 'berkas' => 'Unggah berkas'];
const TOLERANSI = 60; // detik, untuk jawaban yang masih di perjalanan saat waktu habis

function sekarang(): string
{
    return date('Y-m-d H:i:s');
}

function waktuTeks(?string $t): string
{
    if (!$t) {
        return '';
    }
    $d = new DateTimeImmutable($t);
    $jam = strlen($t) > 10 ? $d->format(' H.i') . ' WIB' : '';
    return $d->format('j') . ' ' . ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'][(int) $d->format('n') - 1] . ' ' . $d->format('Y') . $jam;
}

function angkaTeks(mixed $n): string
{
    return $n === null ? '' : str_replace('.', ',', (string) round((float) $n, 2));
}

/** Membaca angka yang ditulis dengan koma atau titik. Null jika kosong. */
function bacaAngka(string $teks, float $maks, string $label): ?float
{
    $teks = str_replace(',', '.', trim($teks));
    if ($teks === '') {
        return null;
    }
    if (!is_numeric($teks) || $teks < 0 || $teks > $maks) {
        throw new InvalidArgumentException("$label diisi angka 0 sampai " . angkaTeks($maks) . '.');
    }
    return round((float) $teks, 2);
}

/* Mata kuliah, peserta, dan kelompok */

function dataObe(int $mk): array
{
    $teks = kueri('SELECT data FROM obe WHERE mata_kuliah_id = ?', [$mk])->fetchColumn();
    return $teks ? json_decode($teks, true, 64, JSON_THROW_ON_ERROR) : [];
}

function peserta(int $mk): array
{
    return kueri('SELECT p.id, p.username, p.nama, s.samaran, k.id AS kelompok_id, k.nama AS kelompok FROM peserta s JOIN pengguna p ON p.id = s.pengguna_id
        LEFT JOIN (anggota a JOIN kelompok k ON k.id = a.kelompok_id) ON a.pengguna_id = p.id AND k.mata_kuliah_id = s.mata_kuliah_id
        WHERE s.mata_kuliah_id = ? ORDER BY p.username', [$mk])->fetchAll();
}

function samaran(int $nomor): string
{
    return sprintf('Mhs-%03d', $nomor);
}

function terdaftar(int $mk, array $p): bool
{
    return $p['peran'] === 'dosen' || (bool) kueri('SELECT 1 FROM peserta WHERE mata_kuliah_id = ? AND pengguna_id = ?', [$mk, $p['id']])->fetchColumn();
}

function kelompokMahasiswa(int $mk, int $pengguna): ?array
{
    return kueri('SELECT k.* FROM kelompok k JOIN anggota a ON a.kelompok_id = k.id WHERE k.mata_kuliah_id = ? AND a.pengguna_id = ?', [$mk, $pengguna])->fetch() ?: null;
}

/** Membuat akun yang belum ada. Bila $mk diisi, semuanya juga didaftarkan ke mata kuliah itu. */
function tambahMahasiswa(string $teks, int $mk = 0): string
{
    $baru = $ada = $ikut = 0;
    $salah = [];
    db()->beginTransaction();
    foreach (preg_split('/\R/', $teks) as $baris) {
        if (trim($baris) === '') {
            continue;
        }
        // Dua kolom dari Excel dipisah tab; koma dan titik koma juga diterima.
        $b = preg_split('/[\t;,]/', trim($baris), 2);
        $nim = rapiUsername($b[0]);
        if (!preg_match('/^[A-Z0-9._-]{3,40}$/', $nim) || !preg_match('/\d/', $nim)) {
            $salah[] = mb_substr(trim($baris), 0, 40);
            continue;
        }
        kueri('INSERT IGNORE INTO pengguna (username, nama) VALUES (?, ?)', [$nim, mb_substr(trim($b[1] ?? ''), 0, 150)])->rowCount() ? $baru++ : $ada++;
        if ($mk) {
            $ikut += kueri("INSERT IGNORE INTO peserta (mata_kuliah_id, pengguna_id, samaran)
                SELECT ?, p.id, (SELECT COALESCE(MAX(samaran), 0) + 1 FROM peserta WHERE mata_kuliah_id = ?) FROM pengguna p WHERE p.username = ? AND p.peran = 'mahasiswa'", [$mk, $mk, $nim])->rowCount();
        }
    }
    db()->commit();
    return ($mk ? "$ikut peserta ditambahkan. $baru akun baru dibuat." : "$baru mahasiswa ditambahkan." . ($ada ? " $ada sudah terdaftar." : ''))
        . ($salah ? ' Baris yang dilewati: ' . implode('; ', array_slice($salah, 0, 5)) . (count($salah) > 5 ? ', dan lainnya' : '') . '.' : '');
}

function aturKelompok(int $mk, array $isian): void
{
    db()->beginTransaction();
    foreach (peserta($mk) as $m) {
        if (!is_string($isian[$m['id']] ?? null)) {
            continue;
        }
        $nama = mb_substr(trim($isian[$m['id']]), 0, 80);
        if ($nama === (string) $m['kelompok']) {
            continue;
        }
        kueri('DELETE a FROM anggota a JOIN kelompok k ON k.id = a.kelompok_id WHERE k.mata_kuliah_id = ? AND a.pengguna_id = ?', [$mk, $m['id']]);
        if ($nama !== '') {
            kueri('INSERT IGNORE INTO kelompok (mata_kuliah_id, nama) VALUES (?, ?)', [$mk, $nama]);
            kueri('INSERT INTO anggota (kelompok_id, pengguna_id) SELECT id, ? FROM kelompok WHERE mata_kuliah_id = ? AND nama = ?', [$m['id'], $mk, $nama]);
        }
    }
    kueri('DELETE FROM kelompok WHERE mata_kuliah_id = ? AND id NOT IN (SELECT kelompok_id FROM anggota) AND id NOT IN (SELECT kelompok_id FROM kiriman WHERE kelompok_id IS NOT NULL)', [$mk]);
    db()->commit();
}

function tempelRps(int $mk, string $teks): string
{
    $baru = $ubah = $lewat = 0;
    // Sel Excel yang berisi beberapa baris diapit tanda kutip, jadi dibaca sebagai CSV bertab.
    $alir = fopen('php://temp', 'r+');
    fwrite($alir, str_replace("\r\n", "\n", trim($teks, "\r\n")));
    rewind($alir);
    db()->beginTransaction();
    while (($b = fgetcsv($alir, null, "\t", '"', '')) !== false) {
        $b = array_map(fn ($x) => trim((string) $x), $b);
        $pekan = (int) ($b[0] ?? 0);
        if ($pekan < 1 || $pekan > 60 || ($b[1] ?? '') === '') {
            $lewat++;
            continue;
        }
        $isi = [mb_substr($b[1], 0, 255), mb_substr($b[2] ?? '', 0, 5000), mb_substr($b[3] ?? '', 0, 200), mb_substr($b[4] ?? '', 0, 5000), mb_substr($b[5] ?? '', 0, 5000)];
        $id = kueri('SELECT id FROM materi WHERE mata_kuliah_id = ? AND urutan = ? ORDER BY id LIMIT 1', [$mk, $pekan])->fetchColumn();
        if ($id) {
            kueri('UPDATE materi SET topik = ?, kemampuan = ?, cpmk = ?, uraian = ?, metode = ? WHERE id = ?', [...$isi, $id]);
            $ubah++;
        } else {
            kueri('INSERT INTO materi (topik, kemampuan, cpmk, uraian, metode, mata_kuliah_id, urutan) VALUES (?, ?, ?, ?, ?, ?, ?)', [...$isi, $mk, $pekan]);
            $baru++;
        }
    }
    db()->commit();
    return "$baru pekan ditambahkan, $ubah diperbarui." . ($lewat ? " $lewat baris dilewati karena tidak diawali nomor pekan atau tanpa topik." : '');
}

/* Kegiatan dan soal */

function kegiatan(int $id): ?array
{
    return kueri('SELECT * FROM kegiatan WHERE id = ?', [$id])->fetch() ?: null;
}

function soalKegiatan(int $id): array
{
    $hasil = [];
    foreach (kueri('SELECT * FROM soal WHERE kegiatan_id = ? ORDER BY urutan, id', [$id]) as $s) {
        $s['pilihan'] = $s['pilihan'] ? json_decode($s['pilihan'], true) : [];
        $hasil[(int) $s['id']] = $s;
    }
    return $hasil;
}

/** belum | buka | terlambat | tutup */
function keadaan(array $g): string
{
    $kini = sekarang();
    if ($g['buka'] && $kini < $g['buka']) {
        return 'belum';
    }
    if ($g['tutup'] && $kini > $g['tutup']) {
        return $g['terlambat'] && !$g['durasi'] ? 'terlambat' : 'tutup';
    }
    return 'buka';
}

/** Batas akhir satu kiriman, atau null jika tidak dibatasi. Dihitung ulang supaya perpanjangan waktu langsung berlaku. */
function batas(array $g, array $r): ?string
{
    $b = $g['terlambat'] && !$g['durasi'] ? null : $g['tutup'];
    if ($g['durasi']) {
        $habis = date('Y-m-d H:i:s', strtotime($r['mulai']) + 60 * (int) $g['durasi']);
        $b = $b === null || $habis < $b ? $habis : $b;
    }
    return $b;
}

function masihBisaMengisi(array $g, array $r): bool
{
    $b = batas($g, $r);
    return $r['dikirim'] === null && $g['terbit'] && ($b === null || time() <= strtotime($b) + TOLERANSI);
}

/** Mengirim otomatis draf yang waktunya sudah habis. Dipanggil setiap kali kegiatan dibuka, jadi tidak perlu cron. */
function kirimYangHabis(array $g): void
{
    foreach (kueri('SELECT * FROM kiriman WHERE kegiatan_id = ? AND dikirim IS NULL', [$g['id']])->fetchAll() as $r) {
        $b = batas($g, $r);
        if ($b !== null && time() > strtotime($b) + TOLERANSI) {
            kirimkan($g, $r, $b);
        }
    }
}

/* Kiriman */

function kirimanMahasiswa(array $g, int $pengguna): ?array
{
    $r = kueri('SELECT r.* FROM kiriman r JOIN kiriman_anggota a ON a.kiriman_id = r.id WHERE a.kegiatan_id = ? AND a.pengguna_id = ?', [$g['id'], $pengguna])->fetch();
    if ($r || !$g['kelompok']) {
        return $r ?: null;
    }
    $k = kelompokMahasiswa((int) $g['mata_kuliah_id'], $pengguna);
    $r = $k ? kueri('SELECT * FROM kiriman WHERE kegiatan_id = ? AND kelompok_id = ?', [$g['id'], $k['id']])->fetch() : null;
    if ($r) {
        // Anggota yang masuk kelompok belakangan ikut ke kiriman kelompoknya.
        kueri('INSERT IGNORE INTO kiriman_anggota (kegiatan_id, pengguna_id, kiriman_id) VALUES (?, ?, ?)', [$g['id'], $pengguna, $r['id']]);
    }
    return $r ?: null;
}

function buatKiriman(array $g, int $pengguna): array
{
    if ($ada = kirimanMahasiswa($g, $pengguna)) {
        return $ada;
    }
    $k = $g['kelompok'] ? kelompokMahasiswa((int) $g['mata_kuliah_id'], $pengguna) : null;
    if ($g['kelompok'] && !$k) {
        throw new InvalidArgumentException('Anda belum masuk kelompok. Hubungi dosen.');
    }
    $anggota = $k ? kueri('SELECT a.pengguna_id FROM anggota a LEFT JOIN kiriman_anggota s ON s.pengguna_id = a.pengguna_id AND s.kegiatan_id = ? WHERE a.kelompok_id = ? AND s.pengguna_id IS NULL', [$g['id'], $k['id']])->fetchAll(PDO::FETCH_COLUMN) : [$pengguna];
    $sendiri = !db()->inTransaction();
    $sendiri && db()->beginTransaction();
    try {
        kueri('INSERT INTO kiriman (kegiatan_id, kelompok_id, mulai) VALUES (?, ?, ?)', [$g['id'], $k['id'] ?? null, sekarang()]);
        $id = (int) db()->lastInsertId();
        foreach ($anggota as $a) {
            kueri('INSERT INTO kiriman_anggota (kegiatan_id, pengguna_id, kiriman_id) VALUES (?, ?, ?)', [$g['id'], $a, $id]);
        }
        $sendiri && db()->commit();
    } catch (PDOException $x) {
        $sendiri && db()->rollBack();
        if (!$sendiri || $x->getCode() !== '23000') {
            throw $x;
        }
        // Dua permintaan datang bersamaan; pakai yang lebih dulu tersimpan.
    }
    return kirimanMahasiswa($g, $pengguna) ?? throw new RuntimeException('Kiriman gagal dibuat');
}

function jawabanKiriman(int $id): array
{
    $hasil = [];
    foreach (kueri('SELECT j.*, b.nama_asli, b.nama_simpan FROM jawaban j LEFT JOIN berkas b ON b.id = j.berkas_id WHERE j.kiriman_id = ?', [$id]) as $j) {
        $hasil[(int) $j['soal_id']] = $j;
    }
    return $hasil;
}

/** Menyimpan isian formulir mahasiswa. Hanya soal yang ada di formulir yang diubah. */
function simpanJawaban(array $g, array $r): void
{
    $isian = is_array($_POST['jawab'] ?? null) ? $_POST['jawab'] : [];
    foreach (soalKegiatan((int) $g['id']) as $id => $s) {
        if (is_string($isian[$id] ?? null)) {
            $teks = str_replace("\r\n", "\n", $isian[$id]);
            if ($s['jenis'] === 'pilihan' && !isset($s['pilihan'][$teks])) {
                continue;
            }
            if (mb_strlen($teks) > 100000) {
                throw new InvalidArgumentException('Jawaban terlalu panjang. Batasnya 100.000 karakter per soal; unggah sebagai berkas bila perlu.');
            }
            kueri('INSERT INTO jawaban (kiriman_id, soal_id, teks) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE teks = VALUES(teks)', [$r['id'], $id, $teks]);
        }
        if ($s['jenis'] === 'berkas' && ($baru = terimaBerkas($_FILES["berkas_$id"] ?? null, (int) $g['mata_kuliah_id'], (int) $r['id']))) {
            $lama = kueri('SELECT berkas_id FROM jawaban WHERE kiriman_id = ? AND soal_id = ?', [$r['id'], $id])->fetchColumn();
            kueri('INSERT INTO jawaban (kiriman_id, soal_id, berkas_id) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE berkas_id = VALUES(berkas_id)', [$r['id'], $id, $baru]);
            if ($lama) {
                hapusBerkas("berkas:$lama");
            }
        }
    }
}

function kirimkan(array $g, array $r, ?string $pada = null): void
{
    $pada ??= sekarang();
    $u = kueri('UPDATE kiriman SET dikirim = ?, terlambat = ? WHERE id = ? AND dikirim IS NULL', [$pada, (int) ($g['tutup'] && $pada > $g['tutup']), $r['id']]);
    if ($u->rowCount()) {
        nilaiPilihan((int) $r['id'], soalKegiatan((int) $g['id']));
    }
}

/** Pilihan ganda dinilai dengan kunci, bukan AI. Bila seluruh soalnya pilihan ganda, nilainya langsung sah. */
function nilaiPilihan(int $kiriman, array $soal): void
{
    $jawab = jawabanKiriman($kiriman);
    foreach ($soal as $id => $s) {
        if ($s['jenis'] === 'pilihan') {
            $benar = ($jawab[$id]['teks'] ?? null) !== null && $jawab[$id]['teks'] === (string) $s['kunci'];
            kueri('INSERT INTO jawaban (kiriman_id, soal_id, poin) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE poin = VALUES(poin)', [$kiriman, $id, $benar ? $s['poin'] : 0]);
        }
    }
    $semuaPilihan = $soal && !array_filter($soal, fn ($s) => $s['jenis'] !== 'pilihan');
    if ($semuaPilihan || kueri('SELECT dinilai FROM kiriman WHERE id = ?', [$kiriman])->fetchColumn()) {
        sahkan($kiriman, $soal);
    }
}

/** Menghitung nilai 0-100 dari poin setiap soal, lalu menandainya sah. */
function sahkan(int $kiriman, array $soal): void
{
    $jawab = jawabanKiriman($kiriman);
    $maks = array_sum(array_column($soal, 'poin'));
    if ($maks <= 0) {
        throw new InvalidArgumentException('Kegiatan ini belum memiliki soal atau aspek penilaian.');
    }
    $dapat = 0;
    foreach ($soal as $id => $s) {
        if (($jawab[$id]['poin'] ?? null) === null) {
            throw new InvalidArgumentException('Masih ada soal yang belum diberi poin.');
        }
        $dapat += $jawab[$id]['poin'];
    }
    kueri('UPDATE kiriman SET nilai = ?, dinilai = COALESCE(dinilai, ?) WHERE id = ?', [round($dapat / $maks * 100, 2), sekarang(), $kiriman]);
}

/** Peserta yang belum punya kiriman terkirim setelah kegiatan ditutup diberi nilai 0. */
function beriNol(array $g): int
{
    $soal = soalKegiatan((int) $g['id']);
    if (!$soal) {
        throw new InvalidArgumentException('Kegiatan ini belum memiliki soal.');
    }
    $n = 0;
    foreach (peserta((int) $g['mata_kuliah_id']) as $m) {
        $r = kirimanMahasiswa($g, (int) $m['id']);
        if ($r && $r['dikirim']) {
            continue;
        }
        if (!$r) {
            kueri('INSERT INTO kiriman (kegiatan_id, mulai) VALUES (?, ?)', [$g['id'], sekarang()]);
            $r = ['id' => (int) db()->lastInsertId()];
            kueri('INSERT INTO kiriman_anggota (kegiatan_id, pengguna_id, kiriman_id) VALUES (?, ?, ?)', [$g['id'], $m['id'], $r['id']]);
        }
        foreach (array_keys($soal) as $id) {
            kueri('INSERT INTO jawaban (kiriman_id, soal_id, poin) VALUES (?, ?, 0) ON DUPLICATE KEY UPDATE poin = 0', [$r['id'], $id]);
        }
        kueri('UPDATE kiriman SET dikirim = ?, catatan = ? WHERE id = ?', [sekarang(), 'Tidak mengumpulkan.', $r['id']]);
        sahkan((int) $r['id'], $soal);
        $n++;
    }
    return $n;
}

function hapusKiriman(int $id): void
{
    foreach (kueri('SELECT id FROM berkas WHERE kiriman_id = ?', [$id])->fetchAll(PDO::FETCH_COLUMN) as $b) {
        hapusBerkas("berkas:$b");
    }
    kueri('DELETE FROM kiriman WHERE id = ?', [$id]);
}

/** Kiriman yang seluruh pengirimnya sudah dihapus. */
function bersihkanKiriman(): void
{
    foreach (kueri('SELECT id FROM kiriman WHERE id NOT IN (SELECT kiriman_id FROM kiriman_anggota)')->fetchAll(PDO::FETCH_COLUMN) as $id) {
        hapusKiriman((int) $id);
    }
}

/* Rekap ke OBE */

/** Rata-rata berbobot, atau null jika ada nilai yang belum ada. */
function rerataBobot(array $pasangan): ?float
{
    $bobot = array_sum(array_column($pasangan, 0));
    if (!$pasangan || $bobot <= 0 || in_array(null, array_column($pasangan, 1), true)) {
        return null;
    }
    return round(array_sum(array_map(fn ($p) => $p[0] * $p[1], $pasangan)) / $bobot, 2);
}

/**
 * Nilai setiap peserta per komponen ("uas") dan per komponen dan CPMK ("uas|CPMK063").
 * Komponen baru muncul setelah semua kegiatan terbit di dalamnya sudah dinilai untuk peserta itu.
 */
function nilaiKomponen(int $mk): array
{
    $kegiatan = kueri("SELECT * FROM kegiatan WHERE mata_kuliah_id = ? AND terbit = 1 AND komponen <> ''", [$mk])->fetchAll();
    $nilai = [];
    foreach (kueri('SELECT a.kegiatan_id, a.pengguna_id, r.nilai FROM kiriman_anggota a JOIN kiriman r ON r.id = a.kiriman_id JOIN kegiatan g ON g.id = a.kegiatan_id
        WHERE g.mata_kuliah_id = ? AND r.dinilai IS NOT NULL', [$mk]) as $b) {
        $nilai[$b['kegiatan_id']][$b['pengguna_id']] = (float) $b['nilai'];
    }
    $perCpmk = [];
    foreach (kueri("SELECT a.kegiatan_id, a.pengguna_id, s.cpmk, 100.0 * SUM(COALESCE(j.poin, 0)) / SUM(s.poin) AS nilai
        FROM kiriman_anggota a JOIN kiriman r ON r.id = a.kiriman_id JOIN kegiatan g ON g.id = a.kegiatan_id JOIN soal s ON s.kegiatan_id = g.id
        LEFT JOIN jawaban j ON j.kiriman_id = r.id AND j.soal_id = s.id
        WHERE g.mata_kuliah_id = ? AND r.dinilai IS NOT NULL AND s.cpmk <> '' GROUP BY a.kegiatan_id, a.pengguna_id, s.cpmk", [$mk]) as $b) {
        $perCpmk[$b['kegiatan_id']][$b['cpmk']][$b['pengguna_id']] = (float) $b['nilai'];
    }
    $cpmkKegiatan = [];
    foreach (kueri("SELECT DISTINCT s.kegiatan_id, s.cpmk FROM soal s JOIN kegiatan g ON g.id = s.kegiatan_id WHERE g.mata_kuliah_id = ? AND s.cpmk <> ''", [$mk]) as $b) {
        $cpmkKegiatan[$b['kegiatan_id']][] = $b['cpmk'];
    }
    $hasil = [];
    foreach (peserta($mk) as $m) {
        $kumpul = [];
        foreach ($kegiatan as $g) {
            $kumpul[$g['komponen']][] = [(float) $g['bobot'], $nilai[$g['id']][$m['id']] ?? null];
            foreach ($cpmkKegiatan[$g['id']] ?? [] as $c) {
                $kumpul["{$g['komponen']}|$c"][] = [(float) $g['bobot'], $perCpmk[$g['id']][$c][$m['id']] ?? null];
            }
        }
        $hasil[] = ['id' => (int) $m['id'], 'no' => samaran((int) $m['samaran']), 'n' => array_filter(array_map('rerataBobot', $kumpul), fn ($v) => $v !== null)];
    }
    usort($hasil, fn ($a, $b) => $a['no'] <=> $b['no']);
    return $hasil;
}

/** CPMK yang diukur sebuah komponen menurut tabel bobot. */
function cpmkKomponen(array $obe, string $komponen): array
{
    return array_values(array_filter(array_column($obe['cpmk'] ?? [], 'kode'), fn ($c) => ($obe['bobot'][$c][$komponen] ?? 0) > 0));
}

/** Membandingkan kegiatan yang dibuat dengan tabel bobot, supaya rekap OBE tidak berlubang. */
function periksaKeselarasan(int $mk, array $obe): array
{
    $temuan = [];
    foreach ($obe['komponen'] ?? [] as $k) {
        $perlu = cpmkKomponen($obe, $k['id']);
        if (!$perlu) {
            continue;
        }
        $ada = kueri('SELECT COUNT(*) FROM kegiatan WHERE mata_kuliah_id = ? AND komponen = ? AND terbit = 1', [$mk, $k['id']])->fetchColumn();
        if (!$ada) {
            $temuan[] = "{$k['nama']} belum memiliki kegiatan yang terbit.";
            continue;
        }
        $terukur = kueri('SELECT DISTINCT s.cpmk FROM soal s JOIN kegiatan g ON g.id = s.kegiatan_id WHERE g.mata_kuliah_id = ? AND g.komponen = ? AND g.terbit = 1', [$mk, $k['id']])->fetchAll(PDO::FETCH_COLUMN);
        if ($kurang = array_diff($perlu, $terukur)) {
            $temuan[] = "{$k['nama']} seharusnya mengukur " . implode(' dan ', $kurang) . ', tetapi belum ada soalnya.';
        }
    }
    $kenal = array_column($obe['komponen'] ?? [], 'id');
    foreach (kueri('SELECT judul, komponen FROM kegiatan WHERE mata_kuliah_id = ? AND terbit = 1', [$mk]) as $g) {
        if ($g['komponen'] !== '' && !in_array($g['komponen'], $kenal, true)) {
            $temuan[] = "\"{$g['judul']}\" memakai komponen yang sudah tidak ada di tabel bobot. Pilih ulang komponennya.";
        }
    }
    return $temuan;
}
