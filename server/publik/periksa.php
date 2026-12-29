<?php
// Dosen memeriksa satu kiriman: jawaban, usulan AI, lalu pengesahan.
require __DIR__ . '/muat.php';
require APLIKASI . '/lms.php';
require APLIKASI . '/ai.php';
$p = wajibMasuk('dosen');
$id = (int) ($_GET['id'] ?? 0);
$r = kueri('SELECT * FROM kiriman WHERE id = ?', [$id])->fetch() ?: alihkan('lms.php');
$g = kegiatan((int) $r['kegiatan_id']);
if (!$r['dikirim'] || $g['jenis'] === 'luar') {
    alihkan("lms.php?kegiatan={$g['id']}");
}
$soal = soalKegiatan((int) $g['id']);
$untukAi = soalUntukAi($soal);
$berikut = kueri('SELECT r.id FROM kiriman r WHERE r.kegiatan_id = ? AND r.dikirim IS NOT NULL AND r.dinilai IS NULL AND r.id <> ? ORDER BY r.id <= ?, r.id LIMIT 1', [$g['id'], $id, $id])->fetchColumn();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    periksaFormulir();
    $kembali = "periksa.php?id=$id";
    try {
        switch (kirim('aksi')) {
            case 'tempel':
                simpanUsulan($untukAi, $r, kirim('hasil'));
                pesan('Usulan AI dimasukkan. Periksa dulu sebelum disahkan.');
                break;
            case 'buka-ulang':
                if (keadaan($g) === 'tutup' || $g['durasi']) {
                    throw new InvalidArgumentException('Mahasiswa hanya bisa memperbaiki selama kegiatan masih buka dan tanpa batas durasi. Perpanjang tenggatnya dulu.');
                }
                kueri('UPDATE kiriman SET dikirim = NULL, dinilai = NULL, nilai = NULL, ai_pada = NULL, ai_ringkasan = NULL, ai_perlu = NULL WHERE id = ?', [$id]);
                kueri("UPDATE jawaban SET poin = NULL, ai_poin = NULL, ai_catatan = NULL, ai_alasan = NULL, ai_yakin = '' WHERE kiriman_id = ?", [$id]);
                pesan('Kiriman dibuka kembali. Mahasiswa bisa memperbaiki dan mengirim ulang.');
                $kembali = "lms.php?kegiatan={$g['id']}";
                break;
            case 'sahkan':
            case 'sahkan-lanjut':
                $poin = is_array($_POST['poin'] ?? null) ? $_POST['poin'] : [];
                $catatan = is_array($_POST['catatan'] ?? null) ? $_POST['catatan'] : [];
                $isi = [];
                foreach ($soal as $sid => $s) {
                    $isi[$sid] = bacaAngka(is_string($poin[$sid] ?? null) ? $poin[$sid] : '', (float) $s['poin'], 'Poin') ?? throw new InvalidArgumentException('Masih ada soal yang belum diberi poin.');
                }
                db()->beginTransaction();
                foreach ($isi as $sid => $n) {
                    kueri('INSERT INTO jawaban (kiriman_id, soal_id, poin, catatan) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE poin = VALUES(poin), catatan = VALUES(catatan)',
                        [$id, $sid, $n, mb_substr(is_string($catatan[$sid] ?? null) ? trim($catatan[$sid]) : '', 0, 10000)]);
                }
                kueri('UPDATE kiriman SET catatan = ? WHERE id = ?', [mb_substr(kirim('umum'), 0, 10000), $id]);
                sahkan($id, $soal);
                db()->commit();
                pesan('Nilai disahkan dan sudah masuk rekap OBE.');
                $kembali = kirim('aksi') === 'sahkan-lanjut' && $berikut ? "periksa.php?id=$berikut" : $kembali;
                break;
        }
    } catch (InvalidArgumentException | GalatAi $x) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }
        pesan($x->getMessage());
    }
    alihkan($kembali);
}

$jawab = jawabanKiriman($id);
$pengirim = kueri('SELECT p.username, p.nama FROM kiriman_anggota a JOIN pengguna p ON p.id = a.pengguna_id WHERE a.kiriman_id = ? ORDER BY p.username', [$id])->fetchAll();
kepala('Periksa ' . $g['judul'], $p);
?>
<section class="wadah kelola periksa"><p><a href="lms.php?kegiatan=<?= (int) $g['id'] ?>"><?= e($g['judul']) ?></a></p>
<h1><?= e(implode(', ', array_map(fn ($x) => $x['nama'] ?: $x['username'], $pengirim))) ?></h1>
<p class="redup"><?= e(implode(', ', array_column($pengirim, 'username'))) ?>. Dikirim <?= waktuTeks($r['dikirim']) ?><?= $r['terlambat'] ? ', <b class="galat">terlambat</b>' : '' ?>.<?= $r['dinilai'] ? ' Nilai sah: <b>' . angkaTeks($r['nilai']) . '</b>.' : '' ?></p>
<?php if ($untukAi && !$r['dinilai']): ?><div class="kotak-ai"><h2>Asisten AI</h2>
<?php if ($r['ai_pada']): ?><p>Usulan dibuat <?= waktuTeks($r['ai_pada']) ?> dan sudah diisikan di bawah. Ubah bila perlu, lalu sahkan.</p><?php if (trim((string) $r['ai_perlu']) !== ''): ?><p><b class="galat">Perlu dicermati:</b> <?= nl2br(e($r['ai_perlu'])) ?></p><?php endif; endif ?>
<?php if (aiAktif()): ?><form class="aksi" data-ai="<?= $id ?>"><?= csrf() ?><button class="<?= $r['ai_pada'] ? 'teks' : 'tombol' ?>"><?= $r['ai_pada'] ? 'Minta usulan baru' : 'Minta usulan AI' ?></button><span data-kabar role="status" class="redup"></span></form>
<?php else:
        try { $perintah = perintahManual($g, $r); } catch (GalatAi $x) { $perintah = ''; $galat = $x->getMessage(); } ?>
<?php if ($perintah === ''): ?><p><?= e($galat) ?></p><?php else: ?>
<details<?= $r['ai_pada'] ? '' : ' open' ?>><summary>Pakai AI tanpa kunci: salin, lalu tempel</summary><p>1. Salin perintah ini ke <a href="https://claude.ai/new" target="_blank" rel="noopener">Claude</a>. Jika kirimannya berupa PDF atau gambar, lampirkan juga berkasnya.</p><textarea rows="4" readonly data-perintah aria-label="Perintah untuk AI"><?= e($perintah) ?></textarea><p><button type="button" class="teks" data-salin>Salin perintah</button></p>
<form method="post" class="isian lebar"><?= csrf() ?><label>2. Tempel jawabannya di sini<textarea name="hasil" rows="4" required></textarea></label><button class="tombol" name="aksi" value="tempel">Masukkan usulan</button></form></details>
<?php endif; endif ?></div><?php endif ?>
<form method="post" class="lembar"><?= csrf() ?>
<?php $i = 0; foreach ($soal as $sid => $s): $i++; $j = $jawab[$sid] ?? []; $usul = ($j['ai_poin'] ?? null) !== null; ?>
<article class="soal"><h2>Soal <?= $i ?> <small><?= $s['cpmk'] === '' ? '' : e($s['cpmk']) . ', ' ?>maks. <?= angkaTeks($s['poin']) ?> poin</small></h2><p><?= nl2br(e($s['teks'])) ?></p>
<?php if ($s['jenis'] === 'pilihan'): ?><div class="jawaban"><?= isset($j['teks'], $s['pilihan'][$j['teks']]) ? e($s['pilihan'][$j['teks']]) : 'Tidak dijawab' ?></div><p>Kunci: <?= e($s['pilihan'][$s['kunci']] ?? '') ?></p>
<?php else: ?><?php if (trim($s['kunci'] . $s['rubrik']) !== ''): ?><details><summary>Pokok jawaban dan rubrik</summary><p><?= nl2br(e(trim($s['kunci'] . "\n\n" . $s['rubrik']))) ?></p></details><?php endif ?>
<div class="jawaban"><?= trim((string) ($j['teks'] ?? '')) === '' ? (empty($j['berkas_id']) ? 'Tidak dijawab' : '') : nl2br(e($j['teks'])) ?><?= empty($j['berkas_id']) ? '' : '<p>' . tautan('berkas:' . $j['berkas_id'], 'Buka ' . $j['nama_asli']) . '</p>' ?></div><?php endif ?>
<?php if ($usul): ?><div class="usulan"><p><b>Usulan AI: <?= angkaTeks($j['ai_poin']) ?> poin</b>, keyakinan <?= e($j['ai_yakin']) ?></p><p><?= nl2br(e($j['ai_alasan'])) ?></p></div><?php endif ?>
<div class="isian lebar"><label class="poin-isi">Poin<input name="poin[<?= $sid ?>]" inputmode="decimal" required value="<?= angkaTeks($j['poin'] ?? $j['ai_poin'] ?? null) ?>"></label>
<?php if ($s['jenis'] !== 'pilihan'): ?><label>Catatan perbaikan untuk mahasiswa<textarea name="catatan[<?= $sid ?>]" rows="4"><?= e(trim((string) ($j['catatan'] ?? '')) !== '' || $r['dinilai'] ? $j['catatan'] ?? '' : $j['ai_catatan'] ?? '') ?></textarea></label><?php endif ?></div></article>
<?php endforeach ?>
<div class="isian lebar"><label>Catatan umum<textarea name="umum" rows="3"><?= e(trim((string) $r['catatan']) !== '' || $r['dinilai'] ? $r['catatan'] : $r['ai_ringkasan']) ?></textarea></label></div>
<div class="aksi"><?php if ($berikut): ?><button class="tombol" name="aksi" value="sahkan-lanjut">Sahkan dan periksa berikutnya</button><button class="teks" name="aksi" value="sahkan">Sahkan saja</button><?php else: ?><button class="tombol" name="aksi" value="sahkan">Sahkan nilai</button><?php endif ?></div></form>
<?= tombol('buka-ulang', 'Kembalikan untuk diperbaiki', 0, 'Kembalikan ke mahasiswa untuk diperbaiki? Nilai dan usulan AI yang ada dihapus.') ?></section>
<?php kaki();
