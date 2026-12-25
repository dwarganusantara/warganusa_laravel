# Digital Warga Nusantara · Laravel 12

Proyek ini tersedia di `http://localhost/COMPRO_DWN` pada XAMPP. Frontend dan admin menggunakan Blade, CSS, JavaScript, dan aset lokal. Laravel menggunakan tabel existing melalui koneksi MySQL atau MariaDB.

## Instalasi dari backup

1. Pasang PHP 8.4 atau 8.5 beserta `pdo_mysql`, `mbstring`, `fileinfo`, dan `openssl`. Jalankan `composer install`.
2. Konfigurasikan `.env` dari `.env.example` dengan URL dan kredensial database tujuan. Pertahankan `APP_KEY` saat memulihkan deployment existing. Jalankan `php artisan key:generate` untuk instalasi baru yang belum memiliki kunci.
3. Pulihkan backup database existing dan jalankan `php artisan dwn:check-database`. Perintah tersebut hanya membaca tabel. Jangan impor dump lama atau menggunakan `artisan migrate` untuk instalasi yang datanya sudah ada.
4. Pulihkan file publik ke `public/assets`, `public/storage/media`, dan `public/storage/videos`. Pulihkan PDF Company Profile ke `storage/app/company-profile/documents` serta bukti transfer ke `storage/app/private/payments`. Pertahankan nama file sesuai record. `public/storage` berisi direktori fisik.
5. Arahkan document root hosting ke `public/`. Untuk XAMPP lokal, `.htaccess` di root proyek mendukung subdirektori `/COMPRO_DWN`. Beri izin tulis pada direktori Laravel `storage`, `bootstrap/cache`, dan dua folder upload publik.
6. Pada deployment produksi, atur `APP_DEBUG=false`, lalu jalankan `php artisan config:cache`, `php artisan route:cache`, dan `php artisan view:cache`.

Untuk URL subdirektori XAMPP `/COMPRO_DWN`, gunakan `php artisan route:clear`. Router terkompilasi Laravel pada konfigurasi Apache ini mengembalikan 405 pada beranda subdirektori. Cache view tetap tersedia.

## Antrean email pembayaran

Perintah `php artisan commerce:send --dry-run` menghitung email yang siap diproses. Untuk pengiriman nyata, konfigurasikan `MAIL_MAILER=smtp`, parameter `MAIL_*`, dan `DWN_SEND_OUTBOX=true`. Jalankan `php artisan schedule:run` setiap menit melalui penjadwal sistem. Setelah beralih ke worker Laravel, hentikan worker lama supaya hanya satu aplikasi mengirim antrean.

## Cutover dan unbind

Sebelum membuka mutasi pada deployment pengganti, backup database dan file, hentikan penulisan aplikasi lama, lalu sinkronkan file unggahan terakhir ke jalur di atas. Uji login, upload, checkout, invoice, dan kuitansi pada deployment Laravel. Browser membuka sesi admin baru setelah pergantian aplikasi.

Laravel memuat controller, service, Blade, aset dan worker dari direktori proyek ini. Aplikasi lama dapat diarsipkan setelah pemilik menutup periode rollback. Simpan backup database serta ketiga jenis file unggahan bersama backup kode Laravel. Langkah audit dan rollback lebih rinci tersedia di `PORTING_PLAN.md`.
