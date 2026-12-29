<?php
// Halaman dosen: kegiatan, soal, peserta, dan rekap nilai.
require __DIR__ . '/muat.php';
require APLIKASI . '/lms.php';
require APLIKASI . '/ai.php';
$p = wajibMasuk('dosen');

$g = isset($_GET['kegiatan']) ? kegiatan((int) $_GET['kegiatan']) : null;
$mk = $g ? (int) $g['mata_kuliah_id'] : (int) ($_GET['mk'] ?? 0);
$k = $mk ? kueri('SELECT * FROM mata_kuliah WHERE id = ?', [$mk])->fetch() : null;

if (!$k) {
    kepala('Perkuliahan', $p);
    echo '<section class="wadah kelola"><h1>Perkuliahan</h1><ul class="daftar mk">';
    foreach (kueri('SELECT k.*, (SELECT COUNT(*) FROM peserta s WHERE s.mata_kuliah_id = k.id) AS peserta,
        (SELECT COUNT(*) FROM kiriman r JOIN kegiatan g ON g.id = r.kegiatan_id WHERE g.mata_kuliah_id = k.id AND r.dikirim IS NOT NULL AND r.dinilai IS NULL) AS antre
        FROM mata_kuliah k ORDER BY urutan, nama') as $x) {
        echo '<li><a href="lms.php?mk=' . (int) $x['id'] . '"><span><b>' . e($x['nama']) . '</b><small>' . (int) $x['peserta'] . ' peserta</small></span><small>' . ($x['antre'] ? (int) $x['antre'] . ' perlu dinilai' : '') . '</small></a></li>';
    }
    echo '</ul><p><a href="dosen.php?bagian=kuliah">Tambah atau ubah mata kuliah</a></p></section>';
    kaki();
    exit;
}

$obe = dataObe($mk);
$soal = $g ? soalKegiatan((int) $g['id']) : [];
$terkunci = $g && kueri('SELECT 1 FROM kiriman WHERE kegiatan_id = ? LIMIT 1', [$g['id']])->fetchColumn();

function isianWaktu(string $kolom): ?string
{
    $t = kirim($kolom);
    if ($t === '') {
        return null;
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', substr($t, 0, 16));
    return $d ? $d->format('Y-m-d H:i:s') : throw new InvalidArgumentException('Waktu tidak dikenali.');
}

function simpanKegiatan(int $mk, ?array $g, array $obe, bool $terkunci): int
{
    $jenis = $terkunci ? $g['jenis'] : kirim('jenis');
    $isi = [
        'jenis' => isset(JENIS[$jenis]) ? $jenis : throw new InvalidArgumentException('Jenis kegiatan belum dipilih.'),
        'judul' => mb_substr(kirim('judul'), 0, 255) ?: throw new InvalidArgumentException('Judul belum diisi.'),
        'petunjuk' => mb_substr(kirim('petunjuk'), 0, 20000),
        'materi_id' => kueri('SELECT id FROM materi WHERE id = ? AND mata_kuliah_id = ?', [(int) kirim('materi_id'), $mk])->fetchColumn() ?: null,
        'kelompok' => $terkunci ? (int) $g['kelompok'] : (int) (kirim('kelompok') !== '' && $jenis !== 'luar'),
        'komponen' => in_array(kirim('komponen'), array_column($obe['komponen'] ?? [], 'id'), true) ? kirim('komponen') : '',
        'bobot' => bacaAngka(kirim('bobot'), 9999, 'Bobot') ?: 1,
        'buka' => isianWaktu('buka'),
        'tutup' => isianWaktu('tutup'),
        'durasi' => (int) bacaAngka(kirim('durasi'), 1440, 'Durasi') ?: null,
        'terlambat' => (int) (kirim('terlambat') !== ''),
        'acak' => (int) (kirim('acak') !== ''),
    ];
    if ($isi['buka'] && $isi['tutup'] && $isi['buka'] >= $isi['tutup']) {
        throw new InvalidArgumentException('Tenggat harus sesudah waktu dibuka.');
    }
    if ($g && $isi['komponen'] !== '') {
        $boleh = cpmkKomponen($obe, $isi['komponen']);
        foreach (soalKegiatan((int) $g['id']) as $s) {
            if (!in_array($s['cpmk'], $boleh, true)) {
                throw new InvalidArgumentException('Komponen itu hanya mengukur ' . implode(' dan ', $boleh) . ', sedangkan ada soal untuk ' . ($s['cpmk'] ?: 'CPMK yang belum dipilih') . '. Sesuaikan CPMK soalnya dulu.');
            }
        }
    }
    $isi['lampiran'] = terimaTautan('lampiran', $g['lampiran'] ?? '', $mk);
    if ($g) {
        kueri('UPDATE kegiatan SET ' . implode(', ', array_map(fn ($x) => "$x = ?", array_keys($isi))) . ' WHERE id = ?', [...array_values($isi), $g['id']]);
        if ($g['lampiran'] !== $isi['lampiran']) {
            hapusBerkas($g['lampiran']);
        }
        return (int) $g['id'];
    }
    $isi['mata_kuliah_id'] = $mk;
    kueri('INSERT INTO kegiatan (' . implode(', ', array_keys($isi)) . ') VALUES (' . implode(', ', array_fill(0, count($isi), '?')) . ')', array_values($isi));
    return (int) db()->lastInsertId();
}

function simpanSoal(array $g, array $obe, ?array $lama, bool $terkunci): void
{
    if (!$lama && $terkunci) {
        throw new InvalidArgumentException('Soal tidak bisa ditambah karena sudah ada mahasiswa yang mengerjakan.');
    }
    $jenis = $terkunci ? $lama['jenis'] : kirim('jenis');
    if (!isset(JENIS_SOAL[$jenis])) {
        throw new InvalidArgumentException('Jenis soal belum dipilih.');
    }
    $isi = [
        'jenis' => $jenis,
        'urutan' => max(0, min(9999, (int) kirim('urutan'))),
        'teks' => mb_substr(kirim('teks'), 0, 20000) ?: throw new InvalidArgumentException('Teks soal belum diisi.'),
        'poin' => $terkunci ? $lama['poin'] : (bacaAngka(kirim('poin'), 1000, 'Poin') ?: throw new InvalidArgumentException('Poin harus lebih dari 0.')),
        'cpmk' => mb_substr(kirim('cpmk'), 0, 40),
        'rubrik' => mb_substr(kirim('rubrik'), 0, 20000),
        'kunci' => mb_substr(kirim('kunci'), 0, 20000),
        'pilihan' => null,
    ];
    $boleh = $g['komponen'] === '' ? array_column($obe['cpmk'] ?? [], 'kode') : cpmkKomponen($obe, $g['komponen']);
    if ($isi['cpmk'] === '' && count($boleh) === 1) {
        $isi['cpmk'] = $boleh[0];
    }
    if ($isi['cpmk'] === '' ? $g['komponen'] !== '' : !in_array($isi['cpmk'], $boleh, true)) {
        throw new InvalidArgumentException('Pilih CPMK yang diukur komponen ini: ' . implode(' atau ', $boleh) . '.');
    }
    if ($jenis === 'pilihan') {
        $pilihan = $benar = [];
        foreach (preg_split('/\R/', kirim('pilihan')) as $b) {
            if (($b = trim($b)) === '') {
                continue;
            }
            if ($b[0] === '*') {
                $benar[] = count($pilihan);
                $b = trim(substr($b, 1));
            }
            $pilihan[] = $b;
        }
        if (count($pilihan) < 2 || count($benar) !== 1) {
            throw new InvalidArgumentException('Isi minimal dua pilihan, satu per baris, dan tandai tepat satu jawaban benar dengan * di depannya.');
        }
        if ($terkunci && count($pilihan) !== count($lama['pilihan'])) {
            throw new InvalidArgumentException('Jumlah pilihan tidak bisa diubah karena sudah ada yang mengerjakan.');
        }
        $isi['pilihan'] = json_encode($pilihan, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $isi['kunci'] = (string) $benar[0];
    }
    if ($lama) {
        kueri('UPDATE soal SET ' . implode(', ', array_map(fn ($x) => "$x = ?", array_keys($isi))) . ' WHERE id = ?', [...array_values($isi), $lama['id']]);
        if ($terkunci && $jenis === 'pilihan' && $isi['kunci'] !== $lama['kunci']) {
            // Kunci diperbaiki: hitung ulang semua yang sudah dikirim.
            $baru = soalKegiatan((int) $g['id']);
            foreach (kueri('SELECT id FROM kiriman WHERE kegiatan_id = ? AND dikirim IS NOT NULL', [$g['id']])->fetchAll(PDO::FETCH_COLUMN) as $r) {
                nilaiPilihan((int) $r, $baru);
            }
        }
        return;
    }
    $isi['kegiatan_id'] = $g['id'];
    kueri('INSERT INTO soal (' . implode(', ', array_keys($isi)) . ') VALUES (' . implode(', ', array_fill(0, count($isi), '?')) . ')', array_values($isi));
}

/** Menyimpan tabel poin untuk penilaian di luar LMS. Baris yang terisi lengkap langsung sah. */
function simpanTabel(array $g, array $soal): string
{
    $isian = is_array($_POST['poin'] ?? null) ? $_POST['poin'] : [];
    $catatan = is_array($_POST['catatan'] ?? null) ? $_POST['catatan'] : [];
    $sah = $kurang = 0;
    db()->beginTransaction();
    foreach (peserta((int) $g['mata_kuliah_id']) as $m) {
        $baris = is_array($isian[$m['id']] ?? null) ? $isian[$m['id']] : [];
        $nilai = [];
        foreach ($soal as $id => $s) {
            $nilai[$id] = bacaAngka(is_string($baris[$id] ?? null) ? $baris[$id] : '', (float) $s['poin'], 'Poin ' . $m['username']);
        }
        $r = kirimanMahasiswa($g, (int) $m['id']);
        $terisi = count(array_filter($nilai, fn ($n) => $n !== null));
        if (!$r && !$terisi) {
            continue;
        }
        $r ??= buatKiriman($g, (int) $m['id']);
        foreach ($nilai as $id => $n) {
            kueri('INSERT INTO jawaban (kiriman_id, soal_id, poin) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE poin = VALUES(poin)', [$r['id'], $id, $n]);
        }
        kueri('UPDATE kiriman SET dikirim = COALESCE(dikirim, ?), catatan = ? WHERE id = ?', [sekarang(), mb_substr(is_string($catatan[$m['id']] ?? null) ? trim($catatan[$m['id']]) : '', 0, 2000), $r['id']]);
        if ($terisi === count($soal)) {
            sahkan((int) $r['id'], $soal);
            $sah++;
        } else {
            kueri('UPDATE kiriman SET nilai = NULL, dinilai = NULL WHERE id = ?', [$r['id']]);
            $kurang++;
        }
    }
    db()->commit();
    return "$sah nilai disahkan." . ($kurang ? " $kurang mahasiswa belum lengkap, jadi nilainya belum masuk rekap." : '');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksaFormulir();
    $id = (int) kirim('id');
    $kembali = $g ? "lms.php?kegiatan={$g['id']}" : "lms.php?mk=$mk" . (($_GET['bagian'] ?? '') === 'peserta' ? '&bagian=peserta' : '');
    try {
        switch (kirim('aksi')) {
            case 'simpan-kegiatan':
                $kembali = 'lms.php?kegiatan=' . simpanKegiatan($mk, $g, $obe, (bool) $terkunci);
                pesan('Kegiatan disimpan.');
                break;
            case 'terbit':
                if (!$g['terbit'] && !$soal) {
                    throw new InvalidArgumentException('Tambahkan soal atau aspek penilaian dulu.');
                }
                kueri('UPDATE kegiatan SET terbit = 1 - terbit WHERE id = ?', [$g['id']]);
                pesan($g['terbit'] ? 'Kegiatan disembunyikan dari mahasiswa dan dari rekap.' : 'Kegiatan diterbitkan.');
                break;
            case 'hapus-kegiatan':
                foreach (kueri('SELECT id FROM kiriman WHERE kegiatan_id = ?', [$g['id']])->fetchAll(PDO::FETCH_COLUMN) as $r) {
                    hapusKiriman((int) $r);
                }
                hapusBerkas($g['lampiran']);
                kueri('DELETE FROM kegiatan WHERE id = ?', [$g['id']]);
                pesan('Kegiatan dihapus.');
                $kembali = "lms.php?mk=$mk";
                break;
            case 'simpan-soal':
                if ($id && !isset($soal[$id])) {
                    throw new InvalidArgumentException('Soal itu sudah tidak ada.');
                }
                simpanSoal($g, $obe, $soal[$id] ?? null, (bool) $terkunci);
                pesan('Soal disimpan.');
                $kembali .= '#soal';
                break;
            case 'hapus-soal':
                if ($terkunci) {
                    throw new InvalidArgumentException('Soal tidak bisa dihapus karena sudah ada yang mengerjakan.');
                }
                kueri('DELETE FROM soal WHERE id = ? AND kegiatan_id = ?', [$id, $g['id']]);
                pesan('Soal dihapus.');
                $kembali .= '#soal';
                break;
            case 'tabel':
                pesan(simpanTabel($g, $soal));
                break;
            case 'nol':
                if (keadaan($g) !== 'tutup') {
                    throw new InvalidArgumentException('Nilai 0 baru bisa diberikan setelah kegiatan ditutup.');
                }
                kirimYangHabis($g);
                pesan(beriNol($g) . ' mahasiswa yang tidak mengumpulkan diberi nilai 0.');
                break;
            case 'tambah-peserta':
                pesan(tambahMahasiswa(kirim('daftar'), $mk));
                break;
            case 'hapus-peserta':
                kueri('DELETE FROM peserta WHERE mata_kuliah_id = ? AND pengguna_id = ?', [$mk, $id]);
                kueri('DELETE a FROM anggota a JOIN kelompok k ON k.id = a.kelompok_id WHERE k.mata_kuliah_id = ? AND a.pengguna_id = ?', [$mk, $id]);
                pesan('Peserta dikeluarkan dari mata kuliah ini. Akun dan jawabannya tetap tersimpan.');
                break;
            case 'kelompok':
                aturKelompok($mk, is_array($_POST['kelompok'] ?? null) ? $_POST['kelompok'] : []);
                pesan('Kelompok disimpan.');
                break;
        }
    } catch (InvalidArgumentException $x) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        pesan($x->getMessage() . ' Perubahan belum disimpan.');
    }
    alihkan($kembali);
}

function pilih(string $nama, array $opsi, string $nilai, string $tambahan = ''): string
{
    $h = "<select name=\"$nama\"$tambahan>";
    foreach ($opsi as $v => $t) {
        $h .= '<option value="' . e($v) . '"' . ((string) $v === $nilai ? ' selected' : '') . '>' . e($t) . '</option>';
    }
    return $h . '</select>';
}

function isianKegiatan(int $mk, array $g, array $obe, bool $terkunci): void
{
    $pekan = ['' => 'Tidak terikat pekan'];
    foreach (kueri('SELECT id, urutan, topik FROM materi WHERE mata_kuliah_id = ? ORDER BY urutan, id', [$mk]) as $m) {
        $pekan[$m['id']] = "Pekan {$m['urutan']}: {$m['topik']}";
    }
    $komponen = ['' => 'Latihan, tidak masuk nilai'];
    foreach ($obe['komponen'] ?? [] as $x) {
        if ($c = cpmkKomponen($obe, $x['id'])) {
            $komponen[$x['id']] = $x['nama'] . ' (' . implode(', ', $c) . ')';
        }
    }
    $waktu = fn ($t) => $t ? substr(str_replace(' ', 'T', $t), 0, 16) : '';
    $kunci = $terkunci ? ' disabled' : '';
    echo csrf() . '<input type="hidden" name="aksi" value="simpan-kegiatan"><div class="dua-kolom">'
        . '<label>Jenis' . pilih('jenis', JENIS, $g['jenis'] ?? 'tugas', $kunci) . '</label><label>Judul<input name="judul" maxlength="255" required value="' . e($g['judul'] ?? '') . '"></label>'
        . '<label>Pekan' . pilih('materi_id', $pekan, (string) ($g['materi_id'] ?? '')) . '</label><label>Komponen penilaian OBE' . pilih('komponen', $komponen, $g['komponen'] ?? '') . '</label>'
        . '<label>Dibuka (WIB)<input type="datetime-local" name="buka" value="' . $waktu($g['buka'] ?? '') . '"></label><label>Tenggat (WIB)<input type="datetime-local" name="tutup" value="' . $waktu($g['tutup'] ?? '') . '"></label>'
        . '<label>Durasi mengerjakan, menit<input name="durasi" inputmode="numeric" value="' . e($g['durasi'] ?? '') . '" placeholder="Kosong: tanpa batas"></label><label>Bobot di dalam komponen<input name="bobot" inputmode="decimal" value="' . angkaTeks($g['bobot'] ?? 1) . '"></label></div>'
        . '<label>Petunjuk<textarea name="petunjuk" rows="5">' . e($g['petunjuk'] ?? '') . '</textarea></label>' . isianTautan('lampiran', 'Lampiran', $g['lampiran'] ?? '');
    foreach (['kelompok' => 'Dikerjakan per kelompok. Satu kiriman, nilainya berlaku untuk semua anggota.', 'terlambat' => 'Terima kiriman setelah tenggat dan tandai terlambat. Tidak berlaku bila ada durasi.', 'acak' => 'Acak urutan soal untuk setiap mahasiswa.'] as $x => $label) {
        echo '<label class="centang"><input type="checkbox" name="' . $x . '" value="1"' . (empty($g[$x]) ? '' : ' checked') . ($x === 'kelompok' ? $kunci : '') . '> ' . $label . '</label>';
    }
    echo '<button class="tombol">Simpan</button>';
}

function menu(int $mk, string $aktif): string
{
    $h = '<nav class="submenu" aria-label="Bagian mata kuliah">';
    foreach (['' => ['Kegiatan', "lms.php?mk=$mk"], 'peserta' => ['Peserta dan kelompok', "lms.php?mk=$mk&bagian=peserta"], 'nilai' => ['Nilai', "lms.php?mk=$mk&bagian=nilai"], 'obe' => ['Capaian OBE', "obe.php?mk=$mk"], 'rps' => ['RPS dan materi', "dosen.php?bagian=kuliah&mk=$mk"]] as $x => [$t, $u]) {
        $h .= '<a href="' . e($u) . '"' . ($x === $aktif ? ' aria-current="page"' : '') . ">$t</a>";
    }
    return $h . '</nav>';
}

/* Satu kegiatan */

if ($g) {
    kirimYangHabis($g);
    $luar = $g['jenis'] === 'luar';
    $sebutan = $luar ? 'aspek' : 'soal';
    $anggota = peserta($mk);
    $boleh = $g['komponen'] === '' ? array_column($obe['cpmk'] ?? [], 'kode') : cpmkKomponen($obe, $g['komponen']);
    kepala($g['judul'], $p);
    echo '<section class="wadah kelola"><p><a href="lms.php?mk=' . $mk . '">' . e($k['nama']) . '</a></p><h1>' . e($g['judul']) . '</h1><div class="aksi"><b class="status ' . ($g['terbit'] ? 'terbit' : '') . '">' . ($g['terbit'] ? 'Terbit' : 'Draf, belum terlihat mahasiswa') . '</b>'
        . tombol('terbit', $g['terbit'] ? 'Sembunyikan' : 'Terbitkan') . '</div>';
    echo '<details><summary>Pengaturan kegiatan</summary><form method="post" enctype="multipart/form-data" class="isian lebar">';
    isianKegiatan($mk, $g, $obe, (bool) $terkunci);
    echo '</form></details>';
    ?>
<h2 id="soal"><?= $luar ? 'Aspek yang dinilai' : 'Soal' ?> <small><?= count($soal) ?> <?= $sebutan ?>, <?= angkaTeks(array_sum(array_column($soal, 'poin'))) ?> poin</small></h2>
<?php if ($terkunci): ?><p class="redup">Sudah ada mahasiswa yang mengerjakan, jadi <?= $sebutan ?> dan poinnya tidak bisa ditambah atau dihapus. Teks, rubrik, dan kunci masih bisa diperbaiki.</p><?php endif ?>
<?php foreach ([...array_values($soal), ...($terkunci ? [] : [['id' => 0, 'urutan' => count($soal) + 1, 'jenis' => $luar ? 'uraian' : 'pilihan', 'poin' => 10, 'pilihan' => []]])] as $i => $s): ?>
<details<?= $s['id'] ? '' : ' class="baru"' ?>><summary><?= $s['id'] ? ($i + 1) . '. ' . e(mb_strimwidth($s['teks'], 0, 90, '…')) . ' <small>' . ($luar ? '' : JENIS_SOAL[$s['jenis']] . ', ') . angkaTeks($s['poin']) . ' poin' . ($s['cpmk'] === '' ? '' : ', ' . e($s['cpmk'])) . '</small>' : 'Tambah ' . $sebutan ?></summary>
<form method="post" class="isian lebar" data-soal><?= csrf() ?><input type="hidden" name="aksi" value="simpan-soal"><input type="hidden" name="id" value="<?= (int) $s['id'] ?>">
<div class="dua-kolom"><?php if ($luar): ?><input type="hidden" name="jenis" value="uraian"><?php else: ?><label>Jenis<?= pilih('jenis', JENIS_SOAL, $s['jenis'], $terkunci ? ' disabled' : '') ?></label><?php endif ?>
<label>CPMK yang diukur<?= pilih('cpmk', (count($boleh) === 1 && $g['komponen'] !== '' ? [] : ['' => 'Pilih CPMK']) + array_combine($boleh, $boleh), $s['cpmk'] ?? '') ?></label>
<label>Poin<input name="poin" inputmode="decimal" required value="<?= angkaTeks($s['poin']) ?>"<?= $terkunci ? ' disabled' : '' ?>></label><label>Urutan<input name="urutan" type="number" min="0" value="<?= (int) $s['urutan'] ?>"></label></div>
<label><?= $luar ? 'Aspek' : 'Soal' ?><textarea name="teks" rows="4" required><?= e($s['teks'] ?? '') ?></textarea></label>
<?php if (!$luar): ?>
<label data-untuk="pilihan">Pilihan, satu per baris. Beri * di depan jawaban yang benar.<textarea name="pilihan" rows="5"><?php foreach ($s['pilihan'] as $n => $x) { echo ((string) $n === (string) $s['kunci'] ? '*' : '') . e($x) . "\n"; } ?></textarea></label>
<label data-untuk="uraian berkas">Pokok jawaban, hanya dilihat dosen dan asisten AI<textarea name="kunci" rows="4"><?= $s['jenis'] === 'pilihan' ? '' : e($s['kunci'] ?? '') ?></textarea></label>
<label data-untuk="uraian berkas">Rubrik. <?= $g['jenis'] === 'tugas' ? 'Rubrik ini terlihat oleh mahasiswa.' : 'Hanya dilihat dosen dan asisten AI.' ?><textarea name="rubrik" rows="5" placeholder="Contoh: Kelengkapan tahap pipeline, 0-10 poin. Ketepatan alur, 0-10 poin."><?= e($s['rubrik'] ?? '') ?></textarea></label>
<?php endif ?><button class="tombol">Simpan <?= $sebutan ?></button></form><?= $s['id'] && !$terkunci ? tombol('hapus-soal', 'Hapus', (int) $s['id'], "Hapus $sebutan ini?") : '' ?></details>
<?php endforeach;

    if ($luar && $soal): ?>
<h2>Isi nilai</h2><p class="redup">Nilai sah dan terlihat oleh mahasiswa begitu semua aspeknya terisi dan disimpan.</p>
<form method="post"><?= csrf() ?><div class="gulir"><table class="poin"><thead><tr><th>NIM</th><th>Nama</th><?php foreach (array_values($soal) as $i => $s): ?><th title="<?= e($s['teks']) ?>">Aspek <?= $i + 1 ?><br><small><?= e($s['cpmk']) ?> maks. <?= angkaTeks($s['poin']) ?></small></th><?php endforeach ?><th>Catatan</th><th>Nilai</th></tr></thead><tbody>
<?php foreach ($anggota as $m): $r = kirimanMahasiswa($g, (int) $m['id']); $j = $r ? jawabanKiriman((int) $r['id']) : []; ?><tr><td><?= e($m['username']) ?></td><td><?= e($m['nama']) ?></td>
<?php foreach ($soal as $id => $s): ?><td><input class="angka" inputmode="decimal" name="poin[<?= (int) $m['id'] ?>][<?= $id ?>]" value="<?= angkaTeks($j[$id]['poin'] ?? null) ?>" aria-label="<?= e("Poin {$m['username']}") ?>"></td><?php endforeach ?>
<td><input name="catatan[<?= (int) $m['id'] ?>]" value="<?= e($r['catatan'] ?? '') ?>" maxlength="2000" aria-label="<?= e("Catatan {$m['username']}") ?>"></td><td><?= angkaTeks($r['nilai'] ?? null) ?></td></tr>
<?php endforeach ?></tbody></table></div><button class="tombol" name="aksi" value="tabel">Simpan nilai</button></form>
<?php elseif (!$luar):
        $daftar = kueri("SELECT r.*, GROUP_CONCAT(p.username ORDER BY p.username SEPARATOR ', ') AS nim, GROUP_CONCAT(p.nama ORDER BY p.username SEPARATOR ', ') AS nama, l.nama AS kelompok_nama,
            (SELECT SUM(COALESCE(j.ai_poin, j.poin)) FROM jawaban j WHERE j.kiriman_id = r.id) AS usul, (SELECT SUM(j.ai_yakin = 'rendah') FROM jawaban j WHERE j.kiriman_id = r.id) AS ragu
            FROM kiriman r JOIN kiriman_anggota a ON a.kiriman_id = r.id JOIN pengguna p ON p.id = a.pengguna_id LEFT JOIN kelompok l ON l.id = r.kelompok_id
            WHERE r.kegiatan_id = ? GROUP BY r.id ORDER BY r.dikirim IS NULL, r.dinilai IS NOT NULL, nim", [$g['id']])->fetchAll();
        $sudah = kueri('SELECT pengguna_id FROM kiriman_anggota a JOIN kiriman r ON r.id = a.kiriman_id WHERE a.kegiatan_id = ? AND r.dikirim IS NOT NULL', [$g['id']])->fetchAll(PDO::FETCH_COLUMN);
        $belum = array_filter($anggota, fn ($m) => !in_array($m['id'], $sudah));
        $maks = array_sum(array_column($soal, 'poin')) ?: 1;
        $antre = array_filter($daftar, fn ($r) => $r['dikirim'] && !$r['dinilai'] && !$r['ai_pada']);
        ?>
<h2>Kiriman mahasiswa <small><?= count(array_filter($daftar, fn ($r) => $r['dikirim'])) ?> terkirim, <?= count($belum) ?> mahasiswa belum</small></h2>
<?php if ($antre && soalUntukAi($soal)): ?>
<?php if (aiAktif()): ?><form class="aksi" data-ai="<?= e(implode(',', array_column($antre, 'id'))) ?>"><?= csrf() ?><button class="tombol">Periksa <?= count($antre) ?> kiriman dengan AI</button><span data-kabar role="status" class="redup">Hasilnya berupa usulan. Nilai baru berlaku setelah Anda mengesahkannya.</span></form>
<?php else: ?><p class="kabar">Asisten AI belum tersambung karena kunci AI belum diisi di server. Anda tetap bisa memakainya lewat salin perintah di halaman periksa setiap kiriman.</p><?php endif; endif ?>
<?php if ($daftar): ?><div class="gulir"><table><thead><tr><th>Pengirim</th><th>Nama</th><th>Dikirim</th><th>Usulan AI</th><th>Nilai</th><th></th></tr></thead><tbody>
<?php foreach ($daftar as $r): ?><tr><td><?= $r['kelompok_nama'] ? '<b>' . e($r['kelompok_nama']) . '</b><br>' : '' ?><?= e($r['nim']) ?></td><td><?= e($r['nama']) ?></td>
<td><?= $r['dikirim'] ? waktuTeks($r['dikirim']) . ($r['terlambat'] ? '<br><b class="galat">Terlambat</b>' : '') : 'Masih dikerjakan' ?></td>
<td><?= $r['ai_pada'] ? angkaTeks($r['usul'] / $maks * 100) . ($r['ragu'] || trim((string) $r['ai_perlu']) !== '' ? '<br><b class="galat">Perlu dicermati</b>' : '') : '' ?></td><td><?= $r['dinilai'] ? '<b>' . angkaTeks($r['nilai']) . '</b>' : '' ?></td>
<td><?= $r['dikirim'] ? '<a href="periksa.php?id=' . (int) $r['id'] . '">' . ($r['dinilai'] ? 'Lihat' : 'Periksa') . '</a>' : '' ?></td></tr>
<?php endforeach ?></tbody></table></div><?php endif ?>
<?php if ($belum): ?><details><summary><?= count($belum) ?> mahasiswa belum mengirim</summary><p><?= e(implode(', ', array_map(fn ($m) => trim("{$m['username']} {$m['nama']}"), $belum))) ?></p>
<?= $g['terbit'] && keadaan($g) === 'tutup' ? tombol('nol', 'Beri nilai 0 untuk semuanya', 0, 'Beri nilai 0 untuk ' . count($belum) . ' mahasiswa yang belum mengirim? Nilainya masih bisa diubah satu per satu.') : '<p class="redup">Setelah kegiatan ditutup, Anda bisa memberi nilai 0 sekaligus dari sini. Tanpa nilai, mahasiswa itu tidak ikut dihitung di rekap OBE.</p>' ?></details><?php endif ?>
<?php endif ?>
<div class="bahaya"><?= tombol('hapus-kegiatan', 'Hapus kegiatan ini', 0, 'Hapus "' . $g['judul'] . '" beserta semua kiriman dan nilainya? Ini tidak bisa dibatalkan.') ?></div></section>
<?php
    kaki();
    exit;
}

/* Satu mata kuliah */

$bagian = $_GET['bagian'] ?? '';
kepala($k['nama'], $p);
echo '<section class="wadah kelola"><p><a href="lms.php">Perkuliahan</a></p><h1>' . e($k['nama']) . '</h1>' . menu($mk, in_array($bagian, ['peserta', 'nilai'], true) ? $bagian : '');

if ($bagian === 'peserta'):
    $anggota = peserta($mk); ?>
<h2><?= count($anggota) ?> peserta</h2>
<details<?= $anggota ? '' : ' open' ?>><summary>Tambah peserta</summary><form method="post" class="isian"><?= csrf() ?><input type="hidden" name="aksi" value="tambah-peserta">
<label>Daftar peserta<textarea name="daftar" rows="6" required aria-describedby="cara"></textarea></label><p id="cara" class="redup">Satu mahasiswa per baris: NIM, lalu nama. Bisa ditempel dari Excel. Akun yang belum ada dibuat otomatis dengan password awal sama dengan NIM.</p><button class="tombol">Tambah</button></form></details>
<?php if ($anggota): ?>
<p class="redup">Tulis nama kelompok yang sama untuk anggota satu kelompok. Nomor samaran dipakai di rekap OBE.</p>
<form method="post" id="kelompok"><?= csrf() ?><datalist id="nama-kelompok"><?php foreach (array_unique(array_filter(array_column($anggota, 'kelompok'))) as $x): ?><option value="<?= e($x) ?>"><?php endforeach ?></datalist></form>
<div class="gulir"><table><thead><tr><th>NIM</th><th>Nama</th><th>Samaran</th><th>Kelompok</th><th></th></tr></thead><tbody>
<?php foreach ($anggota as $m): ?><tr><td><?= e($m['username']) ?></td><td><?= e($m['nama']) ?></td><td><?= samaran((int) $m['samaran']) ?></td><td><input form="kelompok" name="kelompok[<?= (int) $m['id'] ?>]" list="nama-kelompok" maxlength="80" value="<?= e($m['kelompok'] ?? '') ?>" aria-label="Kelompok <?= e($m['username']) ?>"></td><td><?= tombol('hapus-peserta', 'Keluarkan', (int) $m['id'], "Keluarkan {$m['username']} dari mata kuliah ini?") ?></td></tr>
<?php endforeach ?></tbody></table></div><button class="tombol" form="kelompok" name="aksi" value="kelompok">Simpan kelompok</button>
<?php endif;

elseif ($bagian === 'nilai'):
    $daftar = kueri('SELECT * FROM kegiatan WHERE mata_kuliah_id = ? AND terbit = 1 ORDER BY (SELECT urutan FROM materi WHERE materi.id = kegiatan.materi_id) IS NULL, (SELECT urutan FROM materi WHERE materi.id = kegiatan.materi_id), id', [$mk])->fetchAll();
    $isi = [];
    foreach (kueri('SELECT a.pengguna_id, r.* FROM kiriman_anggota a JOIN kiriman r ON r.id = a.kiriman_id JOIN kegiatan g ON g.id = r.kegiatan_id WHERE g.mata_kuliah_id = ?', [$mk]) as $r) {
        $isi[$r['pengguna_id']][$r['kegiatan_id']] = $r;
    } ?>
<h2>Nilai per kegiatan</h2><p class="redup">Nilai yang sudah disahkan otomatis masuk ke <a href="obe.php?mk=<?= $mk ?>">Capaian OBE</a>.</p>
<?php if ($daftar): ?><div class="gulir"><table class="matriks"><thead><tr><th>NIM</th><th>Nama</th><?php foreach ($daftar as $x): ?><th><a href="lms.php?kegiatan=<?= (int) $x['id'] ?>"><?= e($x['judul']) ?></a></th><?php endforeach ?></tr></thead><tbody>
<?php foreach (peserta($mk) as $m): ?><tr><td><?= e($m['username']) ?></td><td><?= e($m['nama']) ?></td><?php foreach ($daftar as $x): $r = $isi[$m['id']][$x['id']] ?? null; ?><td><?= !$r ? '-' : ($r['dinilai'] ? angkaTeks($r['nilai']) : ($r['dikirim'] && $x['jenis'] !== 'luar' ? '<a href="periksa.php?id=' . (int) $r['id'] . '">Periksa</a>' : 'Draf')) ?></td><?php endforeach ?></tr>
<?php endforeach ?></tbody></table></div><?php else: ?><p>Belum ada kegiatan yang terbit.</p><?php endif;

else:
    $daftar = kueri('SELECT g.*, m.urutan AS pekan, (SELECT COUNT(*) FROM soal s WHERE s.kegiatan_id = g.id) AS soal,
        (SELECT COUNT(*) FROM kiriman r WHERE r.kegiatan_id = g.id AND r.dikirim IS NOT NULL) AS kiriman, (SELECT COUNT(*) FROM kiriman r WHERE r.kegiatan_id = g.id AND r.dikirim IS NOT NULL AND r.dinilai IS NULL) AS antre
        FROM kegiatan g LEFT JOIN materi m ON m.id = g.materi_id WHERE g.mata_kuliah_id = ? ORDER BY m.urutan IS NULL, m.urutan, g.id', [$mk])->fetchAll();
    $namaKomponen = array_column($obe['komponen'] ?? [], 'nama', 'id'); ?>
<h2>Kegiatan per pekan</h2>
<?php if (!$obe): ?><p class="kabar">CPL, CPMK, dan bobot mata kuliah ini belum diisi. <a href="obe.php?mk=<?= $mk ?>">Unggah file rekap OBE-nya</a> supaya nilai bisa terekap.</p><?php endif ?>
<?php if ($daftar): ?><div class="gulir"><table><thead><tr><th>Pekan</th><th>Kegiatan</th><th>Komponen</th><th>Tenggat</th><th>Status</th></tr></thead><tbody>
<?php foreach ($daftar as $x): ?><tr><td><?= $x['pekan'] ? (int) $x['pekan'] : '-' ?></td><td><a href="lms.php?kegiatan=<?= (int) $x['id'] ?>"><?= e($x['judul']) ?></a><br><small class="redup"><?= JENIS[$x['jenis']] . ($x['kelompok'] ? ', kelompok' : '') . ', ' . (int) $x['soal'] . ($x['jenis'] === 'luar' ? ' aspek' : ' soal') ?></small></td><td><?= $x['komponen'] === '' ? 'Latihan' : e($namaKomponen[$x['komponen']] ?? 'Tidak dikenal') ?></td><td><?= waktuTeks($x['tutup']) ?: '-' ?></td>
<td><?= !$x['terbit'] ? 'Draf' : ($x['antre'] ? '<b class="galat">' . (int) $x['antre'] . ' perlu dinilai</b>' : ($x['kiriman'] ? (int) $x['kiriman'] . ' dinilai' : 'Terbit')) ?></td></tr>
<?php endforeach ?></tbody></table></div><?php endif ?>
<details class="baru"><summary>Tambah kegiatan</summary><form method="post" enctype="multipart/form-data" class="isian lebar"><?php isianKegiatan($mk, [], $obe, false) ?></form></details>
<?php if ($obe && ($temuan = periksaKeselarasan($mk, $obe))): ?><h2>Yang masih kurang untuk rekap OBE</h2><ul class="temuan"><?php foreach ($temuan as $t): ?><li><?= e($t) ?></li><?php endforeach ?></ul><?php endif;
endif ?></section>
<?php kaki();
