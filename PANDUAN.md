# Panduan memperbarui website

Semua isi yang sering berubah ada di satu berkas: `isi.js`. Buka berkas itu di GitHub, klik ikon pensil (Edit), ubah isinya, lalu klik **Commit changes**. Website diperbarui sendiri dalam beberapa menit. Foto dan slide ditambahkan lewat **Add file > Upload files** di folder yang sesuai.

| Ingin mengubah | Bagian di `isi.js` |
|---|---|
| Email dan jam konsultasi | `kontak` |
| Foto | Simpan di folder `foto`, lalu tulis namanya di `foto` |
| Google Scholar dan CV | `tautan` |
| Jadwal, tugas, slide, bobot nilai | `kuliah` |
| Publikasi | `publikasi` |
| Angka Scopus | `scopus` |

- Isian kosong (`""`) tidak tampil di website.
- Slide dan latihan disimpan di folder `materi`, lalu alamatnya ditulis di `slide` atau `latihan`.
- Untuk mengisi mata kuliah lain, tiru susunan Big Data.
- Daftar NIM yang boleh masuk dibuat di halaman `kelola-nim.html`, lalu hasilnya ditempel ke `nim.js`. Username dan password mahasiswa sama-sama NIM. Selama daftar kosong, halaman mata kuliah belum bisa dibuka.
- Untuk menghapus mahasiswa, buat ulang seluruh daftar tanpa centang "Pertahankan".
- Login ini hanya tirai. Isi `isi.js` dan berkas di folder `materi` tetap bisa dibuka orang yang tahu caranya, dan NIM bisa ditebak.
- Alamat tiap mata kuliah bisa dibagikan ke mahasiswa, misalnya `kuliah.html#big-data`.
- Semua yang diunggah bisa dibuka siapa saja. Jangan menaruh NIM, nilai, kunci jawaban, atau data mahasiswa lain.
- Teks profil dan bidang riset ada di `index.html`.

## Penilaian OBE (obe.html)

- Halaman ini prototipe. Contohnya RSK-521 Big Data dengan nilai mahasiswa fiktif di `obe-data.js`.
- Nilai yang diisi atau diunggah hanya tersimpan di browser pengguna, bukan di website.
- Jangan menaruh nilai, NIM, atau nama mahasiswa asli di repositori ini, karena isinya publik.
- Jangan menaruh kunci AI di sini. Sambungan AI langsung memerlukan versi server.
- Rumus ada di `aset/obe-hitung.js` dan sama dengan file Excel "Rekap Capaian CPL-CPMK".

## LMS untuk mahasiswa (folder server)

- LMS memerlukan server dengan PHP dan MySQL, jadi tidak berjalan di GitHub Pages. Cara memasang dan alurnya ada di `server/PASANG.md`.
- Repositori ini publik. Jangan menaruh soal, kunci jawaban, data mahasiswa, atau `konfigurasi.php` di sini.

## Simulasi LMS (simulasi/)

- `simulasi/` menjalankan kode LMS dari folder `server/` langsung di browser, tanpa server. Alamatnya https://deditriyanto.github.io/simulasi/
- Nama, soal, dan nilainya fiktif (`simulasi/benih.php`). Perubahan hanya tersimpan di browser yang dipakai mencoba, jadi jangan dipakai untuk mengumpulkan tugas sungguhan.
- Usulan AI di sana hanya contoh (`simulasi/usulan.php`). AI yang langsung menilai memerlukan server kampus.
- Setelah LMS terpasang di server kampus, folder `simulasi/` boleh dihapus. Folder ini tidak ikut dalam paket `server/rakit.sh`.
