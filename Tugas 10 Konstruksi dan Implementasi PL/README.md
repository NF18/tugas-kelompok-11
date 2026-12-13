# People Attend — Sistem Informasi Absensi Event Kampus

Aplikasi web absensi satu event kampus berbasis barcode, mengikuti SRS yang diberikan dan referensi desain `foto_halaman` (tema ungu, sidebar, kartu statistik, tabel, dan halaman autentikasi).

## Teknologi

- PHP 8.0+
- MySQL / MariaDB
- HTML, CSS, JavaScript
- JsBarcode (membuat barcode Code 128)
- ZXing browser library (membaca barcode melalui kamera)

## Menjalankan di XAMPP (Windows)

1. Ekstrak folder `absensi-event-barcode` ke `C:\xampp\htdocs\`.
2. Jalankan Apache dan MySQL dari XAMPP Control Panel.
3. Buka `config.php`. Sesuaikan `DB_HOST`, `DB_NAME`, `DB_USER`, dan `DB_PASS` jika konfigurasi MySQL berbeda.
4. Buka `http://localhost/absensi-event-barcode/install.php` satu kali untuk membuat database, tabel, dan akun awal.
5. Buka `http://localhost/absensi event barcode/`.
6. Setelah instalasi, hapus atau ubah nama `install.php` dan ubah password akun awal.

## Akun awal

- Admin: ID/NPM `admin` — password `admin123`
- Dashboard Panitia: ID/NPM `panitia` — password `panitia123`

Peserta membuat akun sendiri melalui halaman Daftar. Password disimpan menggunakan `password_hash()`.

## Fitur

- Registrasi peserta (nama, NPM unik, kelas, instansi, password).
- Login berdasarkan NPM/ID dan password.
- Barcode Code 128 unik dibuat saat registrasi.
- Dashboard peserta dan halaman Barcode Saya.
- Login panitia terpisah secara tampilan; autentikasi tetap berdasarkan role akun.
- Scan kamera (browser) atau input token manual.
- Validasi barcode dan pencegahan absensi ganda melalui constraint UNIQUE pada `attendance.user_id`.
- Waktu absensi dicatat menggunakan `NOW()` pada server/database.
- Dashboard statistik, data peserta, rekap, pencarian tabel, dan cetak laporan.
- Admin dapat menambah/menghapus akun panitia dan mengubah informasi event tunggal.

## Catatan

- Kamera browser memerlukan izin pengguna dan umumnya hanya berjalan pada `localhost` atau website HTTPS.
- Library barcode/scanner dan Google Fonts dimuat dari CDN sehingga koneksi internet diperlukan untuk memuat library tersebut.
- Untuk deployment publik, gunakan HTTPS, password akun yang kuat, backup database, validasi keamanan tambahan, dan konfigurasi server produksi. Jangan biarkan `install.php` dapat diakses publik setelah instalasi.
- Proyek ini merupakan implementasi awal yang dapat dikembangkan dan diuji lebih lanjut sebelum digunakan pada event sebenarnya.
