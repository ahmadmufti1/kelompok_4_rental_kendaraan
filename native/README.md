# SewaKita — Sistem Informasi Rental Kendaraan

Aplikasi PHP native 8.x dengan PDO SQLite untuk rental mobil dan motor. Aplikasi native diletakkan di `native/` agar front controller Laravel yang sudah ada tetap utuh. File SQLite disimpan di `storage/database.sqlite` pada root proyek.

## Menjalankan di Laragon

1. Pastikan PHP Laragon memiliki ekstensi `pdo_sqlite` dan `fileinfo`.
2. Dari root proyek, buat tabel lalu isi data demo:

   ```powershell
   php native\database\migrate.php
   php native\database\seed.php
   ```

3. Buka melalui Laragon: `http://rental-kendaraan.test/native/` (folder `public/native/index.php` meneruskan request ke front controller native). Alternatif untuk pengembangan:

   ```powershell
   php -S 127.0.0.1:8000 -t native\public
   ```

   Lalu buka `http://127.0.0.1:8000/`.

4. Akun demo (semua password `rahasia123`):

   | Peran | Email |
   | --- | --- |
   | Wisatawan | `wisatawan@example.test` |
   | Penyedia jasa | `penyedia@example.test` |
   | Admin sistem | `admin@example.test` |

   `pending@example.test` adalah akun penyedia yang menunggu verifikasi. Login dengan akun admin untuk menyetujuinya.

## Struktur

- `app/Classes/` — class domain OOP, interface pembayaran, koneksi PDO, dan factory pengguna.
- `app/helpers.php` — escaping output, CSRF, URL, dan validasi unggahan gambar.
- `database/migrate.php` — membuat tabel, indeks, relasi, dan batasan SQLite secara idempoten.
- `database/seed.php` — akun demo, standar harga lokal, kendaraan, promo, pesanan, dan pembayaran contoh.
- `public/index.php` — front controller native dan aksi peran.
- `views/` — katalog dan panel terpisah untuk wisatawan, penyedia, dan admin.
- `tests/run.php` — pemeriksaan domain dan koneksi seed SQLite tanpa framework eksternal.
- `../storage/database.sqlite` — file database SQLite.

Pemesanan mengunci transaksi SQLite saat pengecekan bentrok tanggal. Pembayaran digital dicatat dengan status `pending` sampai admin memeriksa bukti; ulasan hanya dapat dikirim untuk pesanan yang selesai dan lunas. Unggahan gambar dibatasi ke JPG/PNG/WEBP dan 5 MB.

Penyedia rental terverifikasi dapat membuat kode promo sendiri dari dashboard. Kode tersebut berlaku untuk semua kendaraan milik penyedia yang membuatnya, memiliki tanggal kedaluwarsa, dan tidak dapat digunakan pada kendaraan penyedia lain.

Jalankan pemeriksaan sederhana dengan `php native\tests\run.php`.
