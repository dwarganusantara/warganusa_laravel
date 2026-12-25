# Status porting `COMPRO_DWN`

## Implementasi lokal

- Laravel 12.78.0 melayani frontend, admin, manajemen konten dan promo, pengguna, tampilan, media, FAQ, video, serta checkout dan pembayaran.
- Rute publik dan admin memakai Laravel. Form HTML mengirim method spoofing `_method` untuk PUT, PATCH, dan DELETE. Worker pembayaran berjalan lewat `artisan commerce:send` dan Laravel Scheduler.
- Pemeriksaan read-only menemukan 22 tabel DWN pada database existing `nusantara_ci3` di MariaDB 10.4.32. Mutasi dalam pengujian dijalankan pada SQLite in-memory. Tiga migrasi bawaan proyek dipindahkan dari direktori migrasi agar setup Laravel tidak mencoba membuat ulang tabel existing.
- Runtime aplikasi memuat kode dan aset dari proyek `COMPRO_DWN`. Tidak ada include, symlink, atau request aplikasi ke folder referensi CI3.

## Verifikasi

- PHP 8.4.29 dan PHP 8.5.14 diuji melalui CLI berdampingan. Apache XAMPP tetap memakai PHP 8.2.12.
- Suite lulus pada kedua versi PHP dengan 4 tes dan 115 asersi. Smoke test read-only melalui kernel Laravel menghasilkan HTTP 200 pada 18 halaman publik dan admin di setiap versi.
- Perbandingan lokal pada 15 rute menemukan struktur DOM dan teks sama. PDF Company Profile cocok secara byte. Sebanyak 273 aset publik cocok secara byte.
- Regresi visual membandingkan delapan halaman pada lebar 320, 390, 768, dan 1440 piksel. Sebanyak 21 dari 32 pasangan identik. Selisih terbesar 1.954 piksel pada viewport 320 × 900. Pemeriksaan browser tidak mencatat masalah lokal pada halaman yang diuji.
- SMTP nyata dan penerimaan email belum diuji. Worker dinonaktifkan secara default. Kredensial admin asli tidak diperlukan untuk suite pengujian.
- Uji HTTP Apache menolak formulir tanpa CSRF dengan status 403. Instalasi lokal sudah aktif di `/COMPRO_DWN`. Cutover produksi dan penghentian instance CI3 berada di luar perubahan lokal ini.
- Cache view aktif. Cache rute dikosongkan pada instalasi subdirektori XAMPP agar beranda merespons dengan benar. Composer audit pada lock file tidak menemukan advisori.
