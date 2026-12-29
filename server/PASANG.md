# Memasang website di server kampus

Kebutuhan: PHP 8.1 atau lebih baru (dengan `pdo_mysql`, `mbstring`, `curl`, dan `zip`), MySQL atau MariaDB, dan HTTPS. Alamat website tidak perlu ditulis di mana pun, jadi paket ini bisa dipasang di domain atau subdomain apa saja.

1. Buat database kosong dan satu pengguna database di panel server.
2. Lewat phpMyAdmin, impor `aplikasi/skema.sql`, lalu `aplikasi/isi-awal.sql`.
3. Unggah isi folder `public_html` ke folder publik server. Unggah folder `aplikasi` ke **sebelah** folder publik, bukan ke dalamnya. Jika server tidak mengizinkannya, taruh `aplikasi` di dalam folder publik dan minta pengelola memastikan folder itu tidak bisa dibuka dari browser.
4. Salin `aplikasi/konfigurasi.contoh.php` menjadi `aplikasi/konfigurasi.php`. Isi data database dan `kunci_pasang` dengan kata rahasia yang panjang.
5. Pastikan folder `aplikasi/berkas` bisa ditulisi oleh PHP.
6. Buka `pasang.php` di alamat website, lalu buat akun dosen. Setelah selesai, kosongkan lagi `kunci_pasang` dan hapus `pasang.php`.
7. Masuk lewat halaman Mata kuliah dengan username dosen. Buka **Perkuliahan**, pilih mata kuliah, lalu tempel daftar NIM di **Peserta dan kelompok**.

## Pemeriksaan sebelum dibuka untuk mahasiswa

- `https://alamat-website/aplikasi/konfigurasi.php` harus menampilkan galat 403 atau 404, bukan halaman kosong atau isi berkas.
- Unggahan slide berhasil. Batas unggahan juga ditentukan `upload_max_filesize` dan `post_max_size` di pengaturan PHP server.
- Jika muncul "Formulir sudah kedaluwarsa" terus-menerus saat masuk, website belum dibuka lewat HTTPS.
- Pengelola server mencadangkan database **dan** folder `aplikasi/berkas`.

## Asisten AI

- Buat kunci API di https://platform.claude.com, isi saldonya, lalu tulis kuncinya di `kunci_ai` pada `konfigurasi.php`. Kunci ini berbayar sesuai pemakaian dan terpisah dari langganan Claude. Pasang batas belanja bulanan di sana.
- Server harus boleh menghubungi `api.anthropic.com` lewat HTTPS. Satu pemeriksaan bisa berlangsung sampai empat menit, jadi minta pengelola menaikkan batas waktu PHP dan server web ke 300 detik.
- Tanpa kunci, dosen tetap bisa menyalin perintah ke Claude dan menempelkan hasilnya di halaman periksa.
- Yang dikirim ke AI: soal, rubrik, pokok jawaban, dan jawaban mahasiswa. Nama dan NIM pengirim dihapus dari teks, Word, PowerPoint, dan notebook. Isi PDF dan gambar dikirim apa adanya, jadi ingatkan mahasiswa untuk tidak menulis identitas di dalamnya.
- Excel, zip, dan format Office lama (doc, ppt, xls) belum bisa dibaca AI. Kiriman seperti itu diperiksa manual.

## Alur perkuliahan

1. **RPS dan materi**: isi rencana per pekan, tanggal kuliah, dan slide. Bisa ditempel dari Excel. Rencana Big Data yang terpasang masih sementara.
2. **Capaian OBE**: unggah file Rekap Capaian CPL-CPMK mata kuliah lain untuk mengisi CPL, CPMK, dan bobotnya. Big Data sudah terisi.
3. **Kegiatan**: buka kegiatan, isi soal, tandai CPMK yang diukur, atur waktunya, lalu terbitkan. Kegiatan Big Data sudah ada sebagai draf tanpa soal.
4. Mahasiswa mengerjakan. Jawaban tersimpan otomatis, dan draf terkirim sendiri saat waktunya habis.
5. Pilihan ganda dinilai dengan kunci. Soal lain diperiksa AI sebagai usulan, lalu dosen mengubah bila perlu dan mengesahkannya.
6. Nilai yang disahkan masuk ke rekap CPMK dan CPL. Mahasiswa yang nilainya belum lengkap tidak ikut dihitung.

LMS ini tidak mengawasi layar mahasiswa. Untuk UTS dan UAS, sebaiknya ujian tetap diadakan di ruang kelas dengan pengawas.

## Mencoba di komputer sendiri

Dengan XAMPP: ikuti langkah pemasangan di atas pada `htdocs`, dan ubah `https` menjadi `false` di `konfigurasi.php`.

## Cara kerja akun

- Password awal sama dengan NIM dan wajib diganti saat pertama masuk. Sebelum diganti, orang lain yang tahu NIM itu bisa mendahului. Jika itu terjadi, klik **Reset password**.
- Lima kali salah mengunci satu akun selama 15 menit.
- Mahasiswa hanya bisa membuka mata kuliah yang mendaftarkannya sebagai peserta.
- Tautan dan slide hanya terbuka setelah masuk. Slide yang sudah diunduh tetap bisa disebarkan mahasiswa.
- Lupa password dosen: jalankan `php -r "echo password_hash('password-baru', PASSWORD_BCRYPT);"`, lalu tempel hasilnya ke kolom `sandi` akun dosen lewat phpMyAdmin.
