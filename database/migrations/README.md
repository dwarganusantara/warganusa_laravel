# Database existing Digital Warga Nusantara

Aplikasi menggunakan tabel DWN dari backup MySQL atau MariaDB existing. Tidak ada migrasi bawaan Laravel yang perlu dijalankan. Setelah konfigurasi koneksi, jalankan `php artisan dwn:check-database` untuk memeriksa tabel dan jumlah baris secara read-only.
