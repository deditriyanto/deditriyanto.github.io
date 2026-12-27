# Memasang website di server kampus

Kebutuhan: PHP 8.1 atau lebih baru (dengan `pdo_mysql` dan `mbstring`), MySQL atau MariaDB, dan HTTPS. Alamat website tidak perlu ditulis di mana pun, jadi paket ini bisa dipasang di domain atau subdomain apa saja.

1. Buat database kosong dan satu pengguna database di panel server.
2. Lewat phpMyAdmin, impor `aplikasi/skema.sql`, lalu `aplikasi/isi-awal.sql`.
3. Unggah isi folder `public_html` ke folder publik server. Unggah folder `aplikasi` ke **sebelah** folder publik, bukan ke dalamnya. Jika server tidak mengizinkannya, taruh `aplikasi` di dalam folder publik dan minta pengelola memastikan folder itu tidak bisa dibuka dari browser.
4. Salin `aplikasi/konfigurasi.contoh.php` menjadi `aplikasi/konfigurasi.php`. Isi data database dan `kunci_pasang` dengan kata rahasia yang panjang.
5. Pastikan folder `aplikasi/berkas` bisa ditulisi oleh PHP.
6. Buka `pasang.php` di alamat website, lalu buat akun dosen. Setelah selesai, kosongkan lagi `kunci_pasang` dan hapus `pasang.php`.
7. Masuk lewat halaman Mata kuliah dengan username dosen. Tempel daftar NIM di menu **Mahasiswa**.

## Pemeriksaan sebelum dibuka untuk mahasiswa

- `https://alamat-website/aplikasi/konfigurasi.php` harus menampilkan galat 403 atau 404, bukan halaman kosong atau isi berkas.
- Unggahan slide berhasil. Batas unggahan juga ditentukan `upload_max_filesize` dan `post_max_size` di pengaturan PHP server.
- Jika muncul "Formulir sudah kedaluwarsa" terus-menerus saat masuk, website belum dibuka lewat HTTPS.
- Pengelola server mencadangkan database **dan** folder `aplikasi/berkas`.

## Cara kerja akun

- Password awal sama dengan NIM dan wajib diganti saat pertama masuk. Sebelum diganti, orang lain yang tahu NIM itu bisa mendahului. Jika itu terjadi, klik **Reset password**.
- Lima kali salah mengunci satu akun selama 15 menit.
- Semua mahasiswa yang terdaftar bisa membuka semua mata kuliah.
- Tautan dan slide hanya terbuka setelah masuk. Slide yang sudah diunduh tetap bisa disebarkan mahasiswa.
- Lupa password dosen: jalankan `php -r "echo password_hash('password-baru', PASSWORD_BCRYPT);"`, lalu tempel hasilnya ke kolom `sandi` akun dosen lewat phpMyAdmin.
