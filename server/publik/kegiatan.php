<?php
// Halaman mahasiswa untuk mengerjakan dan melihat hasil satu kegiatan.
require __DIR__ . '/muat.php';
require APLIKASI . '/lms.php';
$p = wajibMasuk();
$g = kegiatan((int) ($_GET['id'] ?? 0));
if ($p['peran'] === 'dosen') {
    alihkan($g ? 'lms.php?kegiatan=' . (int) $g['id'] : 'lms.php');
}
if (!$g || !$g['terbit'] || !terdaftar((int) $g['mata_kuliah_id'], $p)) {
    http_response_code(404);
    kepala('Kegiatan tidak ditemukan', $p);
    echo '<section class="wadah kosong"><h1>Kegiatan tidak ditemukan</h1><p class="redup">Kegiatan ini mungkin belum diterbitkan.</p><a href="kuliah.php">Lihat mata kuliah</a></section>';
    kaki();
    exit;
}
$id = (int) $g['id'];
$otomatis = isset($_SERVER['HTTP_X_SIMPAN']);
kirimYangHabis($g);
$r = kirimanMahasiswa($g, (int) $p['id']);
$keadaan = keadaan($g);
$bisaMulai = $g['jenis'] !== 'luar' && in_array($keadaan, ['buka', 'terlambat'], true);

function jawabOtomatis(array $isi, int $kode = 200): never
{
    http_response_code($kode);
    header('Content-Type: application/json; charset=utf-8');
    exit(json_encode($isi, JSON_UNESCAPED_UNICODE));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksaFormulir();
    $galat = null;
    try {
        if (!$r && $bisaMulai) {
            $r = buatKiriman($g, (int) $p['id']);
        }
        if (!$r || !masihBisaMengisi($g, $r)) {
            throw new InvalidArgumentException($r && $r['dikirim'] ? 'Jawaban sudah dikirim, jadi tidak bisa diubah lagi.' : 'Waktu pengerjaan sudah habis atau belum dibuka.');
        }
        if (kirim('aksi') !== 'mulai') {
            simpanJawaban($g, $r);
        }
        if (kirim('aksi') === 'kirim') {
            kirimkan($g, $r);
            pesan('Jawaban sudah dikirim.');
        } elseif (kirim('aksi') === 'simpan' && !$otomatis) {
            pesan('Draf disimpan. Jangan lupa mengirimnya sebelum tenggat.');
        }
    } catch (InvalidArgumentException $x) {
        $galat = $x->getMessage();
        pesan($galat);
    }
    if ($otomatis) {
        unset($_SESSION['pesan']);
        $galat ? jawabOtomatis(['galat' => $galat], 409) : jawabOtomatis(['tersimpan' => date('H.i')]);
    }
    alihkan("kegiatan.php?id=$id");
}

$mk = kueri('SELECT * FROM mata_kuliah WHERE id = ?', [$g['mata_kuliah_id']])->fetch();
$soal = soalKegiatan($id);
$jawab = $r ? jawabanKiriman((int) $r['id']) : [];
$mengisi = $r ? masihBisaMengisi($g, $r) : $bisaMulai && !$g['durasi'];
$maks = array_sum(array_column($soal, 'poin'));
$kelompok = $g['kelompok'] ? kelompokMahasiswa((int) $g['mata_kuliah_id'], (int) $p['id']) : null;
$habis = $r && $mengisi ? batas($g, $r) : null;

function poinTeks(float $n): string
{
    return angkaTeks($n) . ' poin';
}

kepala($g['judul'], $p);
?>
<section class="wadah kelola kerja"><p><a href="kuliah.php?mk=<?= e(rawurlencode($mk['kode'])) ?>"><?= e($mk['nama']) ?></a></p><h1><?= e($g['judul']) ?></h1>
<dl class="fakta"><div><dt>Jenis</dt><dd><?= JENIS[$g['jenis']] . ($g['kelompok'] ? ', kelompok' : '') ?></dd></div>
<?php if ($g['kelompok']): ?><div><dt>Kelompok Anda</dt><dd><?= $kelompok ? e($kelompok['nama']) : 'Belum ditentukan' ?></dd></div><?php endif ?>
<?php if ($g['buka'] && $keadaan === 'belum'): ?><div><dt>Dibuka</dt><dd><?= waktuTeks($g['buka']) ?></dd></div><?php endif ?>
<?php if ($g['tutup']): ?><div><dt>Tenggat</dt><dd><?= waktuTeks($g['tutup']) ?></dd></div><?php endif ?>
<?php if ($g['durasi']): ?><div><dt>Waktu pengerjaan</dt><dd><?= (int) $g['durasi'] ?> menit</dd></div><?php endif ?>
<?php if ($r && $r['dikirim']): ?><div><dt>Dikirim</dt><dd><?= waktuTeks($r['dikirim']) . ($r['terlambat'] ? ', terlambat' : '') ?></dd></div><?php endif ?></dl>
<?php if (trim((string) $g['petunjuk']) !== ''): ?><div class="bacaan"><?= nl2br(e($g['petunjuk'])) ?></div><?php endif ?>
<?= $g['lampiran'] === '' ? '' : '<p>' . tautan($g['lampiran'], 'Buka lampiran petunjuk') . '</p>' ?>
<?php if ($r && $r['dinilai']):
    // Benar atau salahnya pilihan ganda baru dibuka setelah kegiatan ditutup, supaya tidak menyebar ke yang belum mengerjakan.
    $bukaKunci = $g['tutup'] ? sekarang() > $g['tutup'] : false; ?>
<div class="hasil-nilai"><p><b><?= angkaTeks($r['nilai']) ?></b> dari 100</p><?php if (trim((string) $r['catatan']) !== ''): ?><div><h2>Catatan dosen</h2><p><?= nl2br(e($r['catatan'])) ?></p></div><?php endif ?></div>
<?php foreach (array_values($soal) as $i => $s): $j = $jawab[$s['id']] ?? []; ?>
<article class="soal"><h2><?= $g['jenis'] === 'luar' ? 'Aspek' : 'Soal' ?> <?= $i + 1 ?> <small><?= $s['jenis'] !== 'pilihan' || $bukaKunci ? angkaTeks($j['poin'] ?? 0) . ' dari ' . poinTeks((float) $s['poin']) : poinTeks((float) $s['poin']) ?></small></h2><p><?= nl2br(e($s['teks'])) ?></p>
<?php if ($s['jenis'] === 'pilihan'): ?><p class="jawaban"><?= isset($j['teks'], $s['pilihan'][$j['teks']]) ? e($s['pilihan'][$j['teks']]) : 'Tidak dijawab' ?></p><?php if ($bukaKunci): ?><p>Jawaban yang benar: <?= e($s['pilihan'][$s['kunci']] ?? '') ?></p><?php endif ?>
<?php else: ?><?= trim((string) ($j['teks'] ?? '')) === '' ? '' : '<div class="jawaban">' . nl2br(e($j['teks'])) . '</div>' ?><?= empty($j['berkas_id']) ? '' : '<p>' . tautan('berkas:' . $j['berkas_id'], $j['nama_asli']) . '</p>' ?>
<?php if (trim((string) ($j['catatan'] ?? '')) !== ''): ?><div class="perbaikan"><h3>Catatan perbaikan</h3><p><?= nl2br(e($j['catatan'])) ?></p></div><?php endif; endif ?></article>
<?php endforeach ?>
<?php elseif ($r && $r['dikirim']): ?><p class="kabar">Jawaban Anda sudah diterima. Nilai dan catatannya muncul di sini setelah disahkan dosen.</p>
<?php elseif ($g['jenis'] === 'luar'): ?><p class="kabar">Dinilai langsung oleh dosen. Hasilnya muncul di sini setelah disahkan.</p>
<?php elseif ($g['kelompok'] && !$kelompok): ?><p class="kabar">Anda belum masuk kelompok. Hubungi dosen supaya bisa mengerjakan.</p>
<?php elseif (!$mengisi && !($bisaMulai && !$r)): ?><p class="kabar"><?= $keadaan === 'belum' ? 'Kegiatan ini belum dibuka.' : 'Kegiatan ini sudah ditutup.' ?></p>
<?php elseif (!$soal): ?><p class="kabar">Soalnya belum tersedia.</p>
<?php elseif (!$mengisi): ?>
<form method="post" data-yakin="Mulai sekarang? Waktu <?= (int) $g['durasi'] ?> menit langsung berjalan dan tidak bisa dijeda."><?= csrf() ?><p class="redup">Waktu berjalan sejak Anda menekan tombol dan tidak berhenti walaupun halaman ditutup. Jawaban tersimpan otomatis.</p><button class="tombol" name="aksi" value="mulai">Mulai mengerjakan</button></form>
<?php else:
    if ($g['acak'] && $r) {
        uasort($soal, fn ($a, $b) => crc32("{$r['id']}-{$a['id']}") <=> crc32("{$r['id']}-{$b['id']}"));
    } ?>
<?php if ($keadaan === 'terlambat'): ?><p class="kabar">Tenggat sudah lewat. Anda masih bisa mengirim, tetapi akan tercatat terlambat.</p><?php endif ?>
<form method="post" enctype="multipart/form-data" class="lembar" data-lembar<?= $habis ? ' data-sisa="' . max(0, strtotime($habis) - time()) . '"' : '' ?>><?= csrf() ?>
<div class="bilah"><?php if ($habis): ?><b data-jam role="timer"></b><?php endif ?><span data-simpan role="status">Jawaban tersimpan otomatis.</span></div>
<?php $i = 0; foreach ($soal as $sid => $s): $i++; $j = $jawab[$sid] ?? []; ?>
<fieldset class="soal"><legend>Soal <?= $i ?> <small><?= poinTeks((float) $s['poin']) ?></small></legend><p><?= nl2br(e($s['teks'])) ?></p>
<?php if ($g['jenis'] === 'tugas' && trim((string) $s['rubrik']) !== ''): ?><details><summary>Rubrik penilaian</summary><p><?= nl2br(e($s['rubrik'])) ?></p></details><?php endif ?>
<?php if ($s['jenis'] === 'pilihan'): foreach ($s['pilihan'] as $n => $pil): ?><label class="centang"><input type="radio" name="jawab[<?= $sid ?>]" value="<?= $n ?>"<?= isset($j['teks']) && $j['teks'] === (string) $n ? ' checked' : '' ?>> <?= e($pil) ?></label>
<?php endforeach; else: ?>
<?php if ($s['jenis'] === 'berkas'): ?><?= empty($j['berkas_id']) ? '' : '<p>Sudah diunggah: ' . tautan('berkas:' . $j['berkas_id'], $j['nama_asli']) . '</p>' ?>
<label><?= empty($j['berkas_id']) ? 'Unggah berkas' : 'Ganti berkas' ?><input type="file" name="berkas_<?= $sid ?>" accept=".<?= implode(',.', EKSTENSI) ?>"></label><?php endif ?>
<label><?= $s['jenis'] === 'berkas' ? 'Keterangan (boleh kosong)' : 'Jawaban' ?><textarea name="jawab[<?= $sid ?>]" rows="<?= $s['jenis'] === 'berkas' ? 3 : 9 ?>" maxlength="100000"><?= e($j['teks'] ?? '') ?></textarea></label>
<?php endif ?></fieldset>
<?php endforeach ?>
<?php if (array_filter($soal, fn ($s) => $s['jenis'] !== 'pilihan')): ?><p class="redup">Jawaban Anda diperiksa dosen dengan bantuan AI, dan nilainya ditetapkan dosen. Jangan menulis nama atau NIM di dalam jawaban dan berkas, karena sistem sudah mencatat pengirimnya.</p><?php endif ?>
<?php if (array_filter($soal, fn ($s) => $s['jenis'] === 'berkas')): ?><p class="redup">Berkas PDF, Word, PowerPoint, notebook, gambar, dan teks bisa dibaca asisten AI. Batas ukuran <?= (int) konfigurasi()['ukuran_berkas_mb'] ?> MB per berkas.</p><?php endif ?>
<div class="aksi"><button class="tombol" name="aksi" value="kirim" data-kirim="Kirim jawaban sekarang? Setelah dikirim, jawaban tidak bisa diubah.">Kirim jawaban</button><button class="teks" name="aksi" value="simpan">Simpan draf</button></div></form>
<?php endif ?></section>
<?php kaki('<script src="aset/lembar.js"></script>');
