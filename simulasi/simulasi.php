<?php
declare(strict_types=1);

// Konfigurasi LMS untuk halaman simulasi. PHP berjalan di browser pengunjung dan databasenya SQLite, bukan MySQL.
// Kode LMS-nya sendiri sama persis dengan folder server/.

/** Menerjemahkan beberapa bentuk SQL khas MySQL yang dipakai LMS ke SQLite. */
class BasisSimulasi extends PDO
{
    public function __construct(string $jalur)
    {
        parent::__construct('sqlite:' . $jalur, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC]);
        $this->exec('PRAGMA foreign_keys = ON; PRAGMA journal_mode = MEMORY; PRAGMA synchronous = OFF');
    }

    public function prepare(string $query, array $options = []): PDOStatement|false
    {
        $query = str_replace('INSERT IGNORE', 'INSERT OR IGNORE', $query);
        if (($i = strpos($query, 'ON DUPLICATE KEY UPDATE')) !== false) {
            $query = substr($query, 0, $i) . 'ON CONFLICT DO UPDATE SET' . preg_replace('/VALUES\((\w+)\)/', 'excluded.$1', substr($query, $i + 23));
        }
        $query = preg_replace("/GROUP_CONCAT\((\S+) ORDER BY (\S+) SEPARATOR ('[^']*')\)/", 'group_concat($1, $3 ORDER BY $2)', $query);
        $query = str_replace(
            'DELETE a FROM anggota a JOIN kelompok k ON k.id = a.kelompok_id WHERE k.mata_kuliah_id = ? AND a.pengguna_id = ?',
            'DELETE FROM anggota WHERE kelompok_id IN (SELECT id FROM kelompok WHERE mata_kuliah_id = ?) AND pengguna_id = ?',
            $query
        );
        return parent::prepare($query, $options);
    }

    /** Menjalankan skema.sql dan isi-awal.sql yang ditulis untuk MySQL. */
    public function impor(string $sql): void
    {
        // Teks berkutip dipisahkan dulu, supaya isinya tidak ikut diterjemahkan.
        $teks = [];
        $sql = preg_replace_callback("/--[^\n]*|'(?:[^'\\\\]|''|\\\\.)*'/s", function ($m) use (&$teks) {
            if ($m[0][0] === '-') {
                return '';
            }
            $isi = preg_replace_callback('/\\\\(.)/s', fn ($x) => ['n' => "\n", 'r' => "\r", 't' => "\t", '0' => ''][$x[1]] ?? $x[1], str_replace("''", "\\'", substr($m[0], 1, -1)));
            $teks[] = "'" . str_replace("'", "''", $isi) . "'";
            return '@' . (count($teks) - 1) . '@';
        }, $sql);
        $sql = preg_replace([
            '/SET NAMES \w+;/', '/\) ENGINE=[^;]+;/', '/ COMMENT @\d+@/', '/INT UNSIGNED AUTO_INCREMENT PRIMARY KEY/', '/ UNSIGNED/',
            '/ENUM\([^)]*\)/', '/UNIQUE KEY \(/', '/,\s*KEY\s+(?:\w+ )?\([^)]*\)/', '/\b(?:TINY)?INT\b(?:\(\d+\))?/',
        ], ['', ');', '', 'INTEGER PRIMARY KEY AUTOINCREMENT', '', 'TEXT', 'UNIQUE (', '', 'INTEGER'], $sql);
        $this->exec(preg_replace_callback('/@(\d+)@/', fn ($m) => $teks[(int) $m[1]], $sql));
    }
}

/** Pengganti panggilan AI: contoh bentuk hasilnya, tanpa menilai isi jawaban. */
function aiContoh(array $isi, ?array $skema): string
{
    $teks = implode("\n", array_column($isi, 'text'));
    if (!$skema) {
        return "[Contoh simulasi, bukan tulisan AI]\n\nDi server kampus, bagian ini diisi Claude berdasarkan data capaian yang Anda pilih. Contoh bentuknya:\n\n"
            . "1. CPMK yang capaiannya paling rendah menjadi prioritas perbaikan.\n2. Tambahkan satu latihan terarah sebelum evaluasi berikutnya.\n3. Bandingkan capaiannya kembali pada semester depan.";
    }
    preg_match_all('~<soal id="(\d+)" poin_maksimum="([\d.]+)">~', $teks, $s, PREG_SET_ORDER);
    $nilai = [];
    foreach ($s as [, $id, $maks]) {
        preg_match("~<jawaban soal=\"$id\">\n(.*?)\n</jawaban>~s", $teks, $j);
        $jawab = $j[1] ?? '(kosong)';
        $siap = null;
        foreach (require __DIR__ . '/usulan.php' as $penanda => $u) {
            $siap = str_contains($jawab, $penanda) ? $u : $siap;
        }
        $kosong = $jawab === '(kosong)';
        $nilai[] = ['soal' => (int) $id] + ($siap ? ['poin' => round($siap[0] * $maks, 1)] + array_combine(['alasan', 'catatan', 'yakin'], array_slice($siap, 1)) : [
            'poin' => $kosong ? 0 : round(0.7 * $maks, 1),
            'alasan' => 'Contoh simulasi: angka ini tetap (70% dari poin maksimum) dan tidak berasal dari isi jawaban. Di server kampus, Claude menjelaskan bagian rubrik yang terpenuhi dan yang belum.',
            'catatan' => $kosong ? 'Anda belum mengisi soal ini.' : 'Contoh simulasi: di sini akan muncul bagian yang sudah tepat, hal yang perlu diperbaiki, dan cara memperbaikinya.',
            'yakin' => 'rendah',
        ]);
    }
    return json_encode(['penilaian' => $nilai, 'ringkasan' => 'Contoh catatan umum dari simulasi.', 'perlu_diperiksa' => 'Ini usulan contoh, bukan hasil AI sungguhan.'], JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
}

return [
    'pdo' => fn () => new BasisSimulasi(getenv('SIMULASI_DB') ?: '/lms/data/simulasi.db'),
    'https' => false,
    'kunci_pasang' => '',
    'ukuran_berkas_mb' => 5,
    'kunci_ai' => is_file((getenv('SIMULASI_DB') ? dirname(getenv('SIMULASI_DB')) : '/lms/data') . '/salin-tempel') ? '' : 'simulasi',
    'ai_contoh' => 'aiContoh',
];
