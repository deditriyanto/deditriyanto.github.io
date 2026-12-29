<?php
// Contoh usulan untuk jawaban fiktif di benih.php, dikenali dari penggalan kalimatnya: bagian poin, alasan, catatan, keyakinan.
return [
    'dibagi per lokasi sensor' => [0.85, 'Contoh simulasi. Rubrik pembagian data dan penggabungan hasil terpenuhi. Penanganan data terlambat baru disebut tanpa cara kerjanya.',
        'Pembagian data per lokasi dan penggabungan hasilnya sudah tepat. Yang perlu diperbaiki adalah penanganan data yang datang terlambat. Jelaskan berapa lama sistem menunggu dan apa yang dilakukan pada data sesudahnya.', 'tinggi'],
    'menambah sensor di wilayah pinggiran' => [0.78, 'Contoh simulasi. Bias lokasi dikenali dan keputusannya masuk akal, tetapi tidak ada ukuran untuk menilai keberhasilannya.',
        'Anda sudah mengenali bahwa letak sensor memengaruhi kesimpulan. Lengkapi keputusan Anda dengan ukuran keberhasilan, misalnya selisih rata-rata antarwilayah sebelum dan sesudah sensor ditambah.', 'sedang'],
    'semua data dibaca berulang' => [0.5, 'Contoh simulasi. Algoritma memberi hasil yang benar, tetapi seluruh data dibaca ulang setiap menit, jadi rubrik efisiensi tidak terpenuhi.',
        'Langkah Anda menghasilkan rata-rata yang benar. Namun, membaca ulang seluruh data setiap menit akan makin lambat. Coba simpan jumlah dan banyaknya data per jendela waktu, lalu perbarui saat data baru masuk.', 'tinggi'],
    'nilai tertinggi langsung dipakai' => [0.45, 'Contoh simulasi. Keputusan diambil dari satu nilai ekstrem tanpa memeriksa kualitas data.',
        'Keputusan Anda sudah tegas, tetapi dasarnya hanya satu nilai tertinggi. Periksa dulu apakah nilai itu pencilan atau kesalahan sensor, lalu pakai ukuran yang lebih tahan, misalnya median harian.', 'sedang'],
];
