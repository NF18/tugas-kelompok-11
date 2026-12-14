# People Attend — Absensi Event Kampus

Aplikasi PHP untuk absensi satu event kampus menggunakan barcode Code 128.

## Teknologi
- PHP 8.4 + PDO PostgreSQL
- Neon PostgreSQL
- FrankenPHP + Docker untuk deployment container di Vercel
- HTML, CSS, JavaScript, JsBarcode, ZXing

## Perubahan migrasi
- Koneksi database MySQL diganti menjadi PostgreSQL melalui `DATABASE_URL`.
- Skema PostgreSQL tersedia di `database/schema.sql`.
- `install.php` membuat tabel PostgreSQL dan akun awal dengan password yang dipilih saat instalasi.
- Query upsert menggunakan `ON CONFLICT` dan waktu kehadiran menggunakan `CURRENT_TIMESTAMP`.

## Environment variables
Wajib:
- `DATABASE_URL`: connection string Neon PostgreSQL, dengan `sslmode=require`. Aplikasi juga mengenali `POSTGRES_URL` dan `NEON_DATABASE_URL` jika nama variabel dari integrasi berbeda.

Sementara untuk instalasi awal:
- `INSTALL_TOKEN`: token rahasia sementara. Hapus setelah instalasi.
- `ADMIN_NPM` (opsional, default `admin`).
- `STAFF_NPM` (opsional, default `panitia`).

Jangan commit connection string atau token ke GitHub.

## Jalankan lokal dengan XAMPP
1. Letakkan folder di `C:\xampp\htdocs\`.
2. Pastikan PHP XAMPP memiliki ekstensi `pdo_pgsql` aktif di `php.ini`.
3. Salin `.env.example` menjadi `.env`, lalu isi `DATABASE_URL` dengan connection string Neon milikmu. File `.env` diabaikan Git dan tidak boleh diunggah ke GitHub.
4. Jalankan Apache, lalu buka `http://localhost/Tugas%2010%20Konstruksi%20dan%20Implementasi%20PL/`.

Catatan: database lokal MySQL XAMPP tidak digunakan lagi; aplikasi terhubung ke Neon PostgreSQL.

## Deploy ke Vercel
1. Push isi folder ini ke repository GitHub.
2. Import repository di Vercel. Pastikan Root Directory menunjuk ke folder yang berisi `Dockerfile.vercel`.
3. Tambahkan connection string Neon sebagai `DATABASE_URL` pada Project Settings → Environment Variables untuk environment Production/Preview yang digunakan. Jika integrasi Neon memberikan `POSTGRES_URL` atau `NEON_DATABASE_URL`, aplikasi juga dapat membacanya. Pastikan nilainya bukan kosong dan berisi URL PostgreSQL lengkap (`postgresql://...`), lalu redeploy.
4. Tambahkan `INSTALL_TOKEN` sementara, lalu deploy.
5. Buka `/install.php`, masukkan token dan buat password Admin serta Panitia yang kuat.
6. Setelah berhasil, hapus `INSTALL_TOKEN` dari Vercel, hapus `install.php` dari repository, lalu deploy ulang.

Vercel membangun aplikasi PHP dari Dockerfile container menggunakan FrankenPHP. Docker Desktop diperlukan untuk pengujian lokal berbasis container.

## Penting sebelum produksi
- PHP file sessions default disimpan di filesystem lokal. Pada Vercel container, filesystem tidak durable dan beberapa instance tidak berbagi session. Implementasikan shared session storage (mis. Redis atau handler PostgreSQL) sebelum penggunaan multi-instance/produksi.
- Perlu menambahkan proteksi CSRF, rate limiting login, dan audit keamanan sebelum digunakan untuk event sungguhan.
- Kamera scanner memerlukan HTTPS dan izin kamera.
- Pastikan library CDN dapat diakses.
