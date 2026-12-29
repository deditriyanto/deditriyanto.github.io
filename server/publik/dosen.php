<?php
require __DIR__ . '/muat.php';
$p = wajibMasuk('dosen');

// Kolom tiap daftar di halaman mata kuliah. Nama tabel dan kolom hanya berasal dari sini.
const DAFTAR = [
    'materi' => ['judul' => 'Materi per pertemuan', 'urut' => 'urutan, id', 'kolom' => [
        'urutan' => ['Urutan', 'angka'], 'topik' => ['Topik', 'wajib'], 'slide' => ['Slide', 'tautan'], 'latihan' => ['Latihan', 'tautan']]],
    'tugas' => ['judul' => 'Tugas', 'urut' => 'tanggal IS NULL, tanggal, id', 'kolom' => [
        'judul' => ['Judul', 'wajib'], 'tanggal' => ['Dikumpulkan', 'tanggal'], 'petunjuk' => ['Petunjuk', 'tautan']]],
    'penilaian' => ['judul' => 'Penilaian', 'urut' => 'urutan, id', 'kolom' => [
        'urutan' => ['Urutan', 'angka'], 'nama' => ['Nama', 'wajib'], 'bobot' => ['Bobot (%)', 'persen'], 'isi' => ['Keterangan', 'panjang']]],
];
const KOLOM_KULIAH = ['nama' => 'Nama', 'kode' => 'Kode alamat', 'ringkasan' => 'Ringkasan', 'pengantar' => 'Pengantar', 'jenjang' => 'Jenjang', 'jadwal' => 'Jadwal', 'ruang' => 'Ruang', 'kelas' => 'Kelas'];

function tambahMahasiswa(string $teks): string
{
    $baru = $ada = 0;
    $salah = [];
    $tambah = db()->prepare("INSERT IGNORE INTO pengguna (username, nama) VALUES (?, ?)");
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
        $tambah->execute([$nim, mb_substr(trim($b[1] ?? ''), 0, 150)]);
        $tambah->rowCount() ? $baru++ : $ada++;
    }
    db()->commit();
    return "$baru mahasiswa ditambahkan." . ($ada ? " $ada sudah terdaftar." : '')
        . ($salah ? ' Baris yang dilewati: ' . implode('; ', array_slice($salah, 0, 5)) . (count($salah) > 5 ? ', dan lainnya' : '') . '.' : '');
}

function simpanKuliah(int $id): int
{
    $isi = [];
    foreach (array_keys(KOLOM_KULIAH) as $kolom) {
        $isi[$kolom] = mb_substr(kirim($kolom), 0, ['kode' => 60, 'jenjang' => 20, 'ringkasan' => 255, 'pengantar' => 5000][$kolom] ?? 150);
    }
    $isi['kode'] = trim((string) preg_replace('/[^a-z0-9]+/', '-', strtolower($isi['kode'] ?: $isi['nama'])), '-');
    $isi['topik_sementara'] = (int) (kirim('topik_sementara') !== '');
    $isi['urutan'] = (int) kirim('urutan');
    if ($isi['nama'] === '' || $isi['kode'] === '') {
        throw new InvalidArgumentException('Nama mata kuliah belum diisi.');
    }
    if (kueri('SELECT 1 FROM mata_kuliah WHERE kode = ? AND id <> ?', [$isi['kode'], $id])->fetchColumn()) {
        throw new InvalidArgumentException('Kode alamat itu sudah dipakai mata kuliah lain.');
    }
    return simpanBaris('mata_kuliah', $id, $isi);
}

function simpanBaris(string $tabel, int $id, array $isi): int
{
    if ($id) {
        kueri("UPDATE $tabel SET " . implode(', ', array_map(fn ($k) => "$k = ?", array_keys($isi))) . ' WHERE id = ?', [...array_values($isi), $id]);
        return $id;
    }
    kueri("INSERT INTO $tabel (" . implode(', ', array_keys($isi)) . ') VALUES (' . implode(', ', array_fill(0, count($isi), '?')) . ')', array_values($isi));
    return (int) db()->lastInsertId();
}

function simpanButir(string $tabel, int $id, int $mk): void
{
    $lama = $id ? kueri("SELECT * FROM $tabel WHERE id = ? AND mata_kuliah_id = ?", [$id, $mk])->fetch() : [];
    if ($id && !$lama) {
        throw new InvalidArgumentException('Baris itu sudah tidak ada.');
    }
    $isi = $id ? [] : ['mata_kuliah_id' => $mk];
    $tautan = [];
    foreach (DAFTAR[$tabel]['kolom'] as $kolom => [$label, $jenis]) {
        $nilai = kirim($kolom);
        if ($jenis === 'tautan') {
            $tautan[] = $kolom;
            continue;
        }
        if ($jenis === 'wajib' && $nilai === '') {
            throw new InvalidArgumentException("$label belum diisi.");
        }
        if ($jenis === 'tanggal' && $nilai !== '') {
            $d = DateTimeImmutable::createFromFormat('!Y-m-d', $nilai);
            if (!$d || $d->format('Y-m-d') !== $nilai) {
                throw new InvalidArgumentException('Tanggal tidak dikenali.');
            }
        }
        if ($jenis === 'persen' && $nilai !== '' && (!is_numeric($nilai) || $nilai < 0 || $nilai > 100)) {
            throw new InvalidArgumentException('Bobot diisi angka 0 sampai 100.');
        }
        $isi[$kolom] = match ($jenis) {
            'angka' => max(-9999, min(9999, (int) $nilai)),
            'tanggal' => $nilai === '' ? null : $nilai,
            'persen' => mb_substr($nilai, 0, 10),
            'panjang' => mb_substr($nilai, 0, 5000),
            default => mb_substr($nilai, 0, $tabel === 'penilaian' ? 150 : 255),
        };
    }
    foreach ($tautan as $kolom) {
        $isi[$kolom] = terimaTautan($kolom, $lama[$kolom] ?? '');
    }
    simpanBaris($tabel, $id, $isi);
    foreach ($tautan as $kolom) {
        if ($lama && $lama[$kolom] !== $isi[$kolom]) {
            hapusBerkas($lama[$kolom]);
        }
    }
}

function hapusButir(string $tabel, string $syarat, int $nilai): void
{
    $tautan = array_keys(array_filter(DAFTAR[$tabel]['kolom'], fn ($k) => $k[1] === 'tautan'));
    foreach (kueri("SELECT * FROM $tabel WHERE $syarat = ?", [$nilai])->fetchAll() as $baris) {
        kueri("DELETE FROM $tabel WHERE id = ?", [$baris['id']]);
        array_map(fn ($k) => hapusBerkas($baris[$k]), $tautan);
    }
}

$mk = (int) ($_GET['mk'] ?? 0);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksaFormulir();
    $aksi = kirim('aksi');
    $id = (int) kirim('id');
    $kembali = $mk ? "dosen.php?bagian=kuliah&mk=$mk" : 'dosen.php';
    try {
        $mhs = " WHERE id = ? AND peran = 'mahasiswa'";
        switch ($aksi) {
            case 'tambah-mahasiswa':
                pesan(tambahMahasiswa(kirim('daftar')));
                break;
            case 'reset':
                kueri('UPDATE pengguna SET sandi = NULL' . $mhs, [$id]);
                pesan('Password dikembalikan ke NIM. Mahasiswa harus menggantinya saat masuk.');
                break;
            case 'aktif':
                kueri('UPDATE pengguna SET aktif = 1 - aktif' . $mhs, [$id]);
                break;
            case 'hapus-mahasiswa':
                kueri('DELETE FROM pengguna' . $mhs, [$id]);
                pesan('Mahasiswa dihapus.');
                break;
            case 'simpan-kuliah':
                $kembali = 'dosen.php?bagian=kuliah&mk=' . simpanKuliah($mk);
                pesan('Mata kuliah disimpan.');
                break;
            case 'hapus-kuliah':
                array_map(fn ($t) => hapusButir($t, 'mata_kuliah_id', $mk), array_keys(DAFTAR));
                kueri('DELETE FROM mata_kuliah WHERE id = ?', [$mk]);
                pesan('Mata kuliah dihapus.');
                $kembali = 'dosen.php?bagian=kuliah';
                break;
            case 'simpan-butir':
            case 'hapus-butir':
                $tabel = kirim('tabel');
                if (!isset(DAFTAR[$tabel])) {
                    throw new InvalidArgumentException('Permintaan tidak dikenali.');
                }
                $aksi === 'simpan-butir' ? simpanButir($tabel, $id, $mk) : hapusButir($tabel, 'id', $id);
                pesan($aksi === 'simpan-butir' ? 'Perubahan disimpan.' : 'Baris dihapus.');
                $kembali .= "#$tabel";
                break;
        }
    } catch (InvalidArgumentException $g) {
        pesan($g->getMessage() . ' Perubahan belum disimpan.');
        if ($aksi === 'simpan-kuliah' && !$mk) {
            $kembali = 'dosen.php?bagian=kuliah';
        }
    }
    alihkan($kembali);
}

function tombol(string $aksi, string $teks, int $id = 0, string $yakin = '', string $tambahan = ''): string
{
    return '<form method="post"' . ($yakin === '' ? '' : ' data-yakin="' . e($yakin) . '"') . '>' . csrf() . $tambahan
        . '<input type="hidden" name="id" value="' . $id . '"><button class="teks" name="aksi" value="' . $aksi . '">' . $teks . '</button></form>';
}

function isianKuliah(array $k): void
{
    foreach (KOLOM_KULIAH as $kolom => $label) {
        echo '<label>' . $label;
        echo $kolom === 'pengantar'
            ? '<textarea name="pengantar" rows="3">' . e($k[$kolom] ?? '') . '</textarea>'
            : '<input name="' . $kolom . '" value="' . e($k[$kolom] ?? '') . '"' . ($kolom === 'nama' ? ' required' : '') . '>';
        echo '</label>';
    }
    echo '<label>Urutan di daftar<input name="urutan" type="number" value="' . e($k['urutan'] ?? 0) . '"></label>';
    echo '<label class="centang"><input type="checkbox" name="topik_sementara" value="1"' . (empty($k['topik_sementara']) ? '' : ' checked') . '> Tandai topik masih sementara</label>';
}

function isianButir(string $tabel, array $baris): void
{
    foreach (DAFTAR[$tabel]['kolom'] as $kolom => [$label, $jenis]) {
        $nilai = (string) ($baris[$kolom] ?? '');
        if ($jenis === 'tautan') {
            $berkas = str_starts_with($nilai, 'berkas:') ? (string) kueri('SELECT nama_asli FROM berkas WHERE id = ?', [(int) substr($nilai, 7)])->fetchColumn() : '';
            echo '<fieldset><legend>' . $label . '</legend>';
            if ($berkas !== '') {
                echo '<p>' . tautan($nilai, $berkas) . '</p><label class="centang"><input type="checkbox" name="' . $kolom . '_hapus" value="1"> Hapus berkas ini</label>';
            }
            echo '<label>Unggah berkas<input type="file" name="' . $kolom . '_berkas" accept=".' . implode(',.', EKSTENSI) . '"></label>'
                . '<label>atau tautan<input type="url" name="' . $kolom . '" value="' . ($berkas === '' ? e($nilai) : '') . '" placeholder="https://"></label></fieldset>';
            continue;
        }
        $atribut = match ($jenis) {
            'angka' => ' type="number"', 'tanggal' => ' type="date"', 'persen' => ' type="number" min="0" max="100" step="any"', 'wajib' => ' required', default => '',
        };
        echo '<label>' . $label . ($jenis === 'panjang'
            ? '<textarea name="' . $kolom . '" rows="2">' . e($nilai) . '</textarea>'
            : '<input name="' . $kolom . '" value="' . e($nilai) . '"' . $atribut . '>') . '</label>';
    }
}

if (($_GET['bagian'] ?? '') !== 'kuliah') {
    $mahasiswa = kueri("SELECT * FROM pengguna WHERE peran = 'mahasiswa' ORDER BY username")->fetchAll();
    kepala('Kelola mahasiswa', $p);
    ?>
<section class="wadah kelola"><h1>Mahasiswa</h1>
<form method="post" class="isian"><?= csrf() ?><input type="hidden" name="aksi" value="tambah-mahasiswa">
<label>Tambah mahasiswa<textarea name="daftar" rows="6" required aria-describedby="cara"></textarea></label>
<p id="cara" class="redup">Satu mahasiswa per baris: NIM, lalu nama. Dua kolom dari Excel bisa langsung ditempel. Password awal sama dengan NIM dan wajib diganti saat pertama masuk.</p>
<button class="tombol">Tambah</button></form>
<h2><?= count($mahasiswa) ?> terdaftar</h2>
<div class="gulir"><table><thead><tr><th>NIM</th><th>Nama</th><th>Status</th><th>Tindakan</th></tr></thead><tbody>
<?php foreach ($mahasiswa as $m): ?><tr><td><?= e($m['username']) ?></td><td><?= e($m['nama']) ?></td><td><?= !$m['aktif'] ? 'Nonaktif' : ($m['sandi'] === null ? 'Belum ganti password' : 'Aktif') ?></td>
<td class="aksi"><?= tombol('reset', 'Reset password', (int) $m['id'], 'Kembalikan password ' . $m['username'] . ' ke NIM?') . tombol('aktif', $m['aktif'] ? 'Nonaktifkan' : 'Aktifkan', (int) $m['id']) . tombol('hapus-mahasiswa', 'Hapus', (int) $m['id'], 'Hapus ' . $m['username'] . '?') ?></td></tr>
<?php endforeach ?></tbody></table></div></section>
<?php
    kaki();
    exit;
}

if (!$mk) {
    kepala('Kelola mata kuliah', $p);
    echo '<section class="wadah kelola"><h1>Kelola mata kuliah</h1><ul class="daftar mk">';
    foreach (kueri('SELECT * FROM mata_kuliah ORDER BY urutan, nama') as $k) {
        echo '<li><a href="dosen.php?bagian=kuliah&amp;mk=' . (int) $k['id'] . '"><b>' . e($k['nama']) . '</b><small>' . e($k['jenjang']) . '</small></a></li>';
    }
    echo '</ul><details><summary>Tambah mata kuliah</summary><form method="post" class="isian">' . csrf() . '<input type="hidden" name="aksi" value="simpan-kuliah">';
    isianKuliah([]);
    echo '<button class="tombol">Simpan</button></form></details></section>';
    kaki();
    exit;
}

$k = kueri('SELECT * FROM mata_kuliah WHERE id = ?', [$mk])->fetch() ?: alihkan('dosen.php?bagian=kuliah');
kepala('Kelola ' . $k['nama'], $p);
?>
<section class="wadah kelola"><h1><?= e($k['nama']) ?></h1><p><a href="kuliah.php?mk=<?= e(rawurlencode($k['kode'])) ?>">Lihat halaman mahasiswa</a></p>
<details><summary>Keterangan mata kuliah</summary><form method="post" class="isian"><?= csrf() ?><input type="hidden" name="aksi" value="simpan-kuliah"><?php isianKuliah($k) ?><button class="tombol">Simpan</button></form></details>
<?php foreach (DAFTAR as $tabel => $d):
    $baris = kueri("SELECT * FROM $tabel WHERE mata_kuliah_id = ? ORDER BY {$d['urut']}", [$mk])->fetchAll();
    $kunci = array_key_first(array_filter($d['kolom'], fn ($x) => $x[1] === 'wajib'));
    $tersembunyi = '<input type="hidden" name="tabel" value="' . $tabel . '">';
    ?>
<h2 id="<?= $tabel ?>"><?= $d['judul'] ?></h2>
<?php foreach ([...$baris, ['id' => 0, 'urutan' => count($baris) + 1]] as $b): ?>
<details<?= $b['id'] ? '' : ' class="baru"' ?>><summary><?= $b['id'] ? e($b[$kunci]) : 'Tambah' ?></summary>
<form method="post" enctype="multipart/form-data" class="isian"><?= csrf() . $tersembunyi ?><input type="hidden" name="aksi" value="simpan-butir"><input type="hidden" name="id" value="<?= (int) $b['id'] ?>"><?php isianButir($tabel, $b) ?><button class="tombol">Simpan</button></form>
<?= $b['id'] ? tombol('hapus-butir', 'Hapus', (int) $b['id'], 'Hapus "' . $b[$kunci] . '"?', $tersembunyi) : '' ?></details>
<?php endforeach; endforeach ?>
<div class="bahaya"><?= tombol('hapus-kuliah', 'Hapus mata kuliah ini', 0, 'Hapus ' . $k['nama'] . ' beserta semua materi dan berkasnya?') ?></div></section>
<?php kaki();
