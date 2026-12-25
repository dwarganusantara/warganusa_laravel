# Rencana Porting `nusantara-ci3` ke Laravel 12

Catatan pelaksanaan lokal tersedia di `PORTING_STATUS.md` pada proyek target. Pada URL subdirektori Apache XAMPP, cache rute dikosongkan agar beranda merespons dengan benar. Cache view dapat tetap digunakan.

## Target dan prinsip

- Sumber referensi: `C:\xampp\htdocs\nusantara-ci3` (`http://localhost/nusantara-ci3`).
- Target: `C:\xampp\htdocs\COMPRO_DWN` (`http://localhost/COMPRO_DWN`).
- Framework: Laravel 12.
- Runtime produksi: PHP 8.4 atau 8.5; kode aplikasi tidak boleh memakai API yang deprecated pada PHP 8.5.
- Database: MySQL existing. Nama tabel, primary key, nilai enum/status, format JSON, token, hash sandi, dan timestamp dipertahankan.
- View: Blade; HTML, CSS, JavaScript, aset, URL, teks, dan perilaku UI harus setara dengan referensi.
- Strategi: parity-first. Refactor hanya dilakukan setelah parity test lulus.

## Kontrak yang tidak boleh berubah

1. Semua URL pada `application/config/routes.php`, termasuk method HTTP dan pola token invoice.
2. Login admin existing tetap valid tanpa reset sandi.
3. Data pada `contents`, `settings`, `users`, `inquiries`, `media`, `audit_logs`, `product_videos`, `website_faqs`, dan seluruh tabel `dwn_*` dibaca apa adanya.
4. File publik tetap tersedia pada URL `assets/...` dan `storage/...`.
5. CSRF, rate limit login/kontak, session regeneration, session invalidation setelah ganti sandi, validasi upload, security headers, dan audit log tidak boleh melemah.
6. Checkout harus mempertahankan idempotency, snapshot harga/rekening, token invoice SHA-256, approval/rejection pembayaran, receipt, reminder, serta outbox worker.

## Fase 0 — Baseline dan freeze kontrak

Status: **audit sumber selesai; baseline screenshot existing tersedia**.

- Bekukan daftar route dengan method, middleware, redirect, dan status code.
- Bekukan snapshot desktop/tablet/mobile dari `baseline/` dan `docs/audit-mobile-*`.
- Catat checksum aset dan storage yang akan disalin.
- Ekspor skema-only dan backup database sebelum uji tulis.
- Catat jumlah row serta checksum data penting per tabel.
- Jangan mengubah CI3 selama proses porting kecuali ada perbaikan produksi terpisah.

Gerbang: route inventory, table inventory, baseline visual, dan backup tervalidasi.

## Fase 1 — Bootstrap Laravel 12

Status: **proyek dibuat di `C:\xampp\htdocs\COMPRO_DWN`; framework terpasang**.

- Gunakan Laravel 12 dan dependency yang memiliki constraint PHP kompatibel dengan 8.4/8.5.
- Set `APP_URL=http://localhost/COMPRO_DWN`, locale `id`, timezone `Asia/Jakarta`.
- Konfigurasi Apache subfolder agar `public/index.php` menjadi front controller tanpa mengekspos `.env`, `vendor`, atau source.
- Gunakan session, cache, dan queue driver yang eksplisit; jangan menjalankan migration bawaan terhadap database existing.
- Tambahkan health check dan security headers.

Gerbang: `artisan about`, config cache, route cache, dan smoke test berjalan pada PHP yang tersedia.

## Fase 2 — Data access tanpa mengubah skema

- Buat model Eloquent/query services untuk seluruh tabel existing.
- Nonaktifkan timestamps pada tabel yang tidak memilikinya; set cast JSON/boolean/date sesuai data existing.
- Pertahankan nama tabel dan foreign key; jangan rename atau menambahkan kolom untuk kenyamanan Laravel.
- Bungkus operasi checkout/payment dalam `DB::transaction()` dan row lock yang setara.
- Buat schema assertion test read-only agar aplikasi gagal dengan pesan jelas bila migration SQL CI3 belum terpasang.
- Migration Laravel hanya mendokumentasikan schema; migration destructive tidak dijalankan pada database existing.

Gerbang: row count dan hasil query utama sama dengan CI3; tidak ada SQL alter pada database existing.

## Fase 3 — Frontend publik dan aset

- Salin `assets/`, dokumen, media, dan video dengan checksum.
- Konversi `application/views/frontend/premium/*` ke komponen/layout Blade.
- Port helper presentasi menjadi class/service/helper Laravel tanpa memuat file CI3.
- Port halaman beranda, company profile, produk, keunggulan, demo, paket reguler/promo, kontak, download PDF, dan 404.
- Pertahankan meta tag, canonical URL, structured data, CSS variables, cache-busting, dan responsivitas.

Gerbang: screenshot diff pada 320, 390, 768, dan 1440 px berada dalam toleransi; semua link dan form publik lulus.

## Fase 4 — Auth, session, dan shell admin

- Gunakan guard Laravel berbasis tabel `users` existing.
- Verifikasi bcrypt existing dan rehash hanya setelah login sukses bila diperlukan.
- Port intended URL, guest/auth middleware, throttle gabungan per-IP, regenerasi session, dan fingerprint sandi.
- Konversi layout/sidebar/admin shell ke Blade tanpa mengubah style atau interaksi drawer.
- Pertahankan POST logout dan CSRF pada semua mutasi.

Gerbang: akun existing dapat login; session fixation, logout, unauthorized redirect, rate limit, dan invalidasi session lulus.

## Fase 5 — CMS inti

- Port dashboard, halaman/section, produk, paket/promo, company profile, media, pesan masuk, pengaturan website, tampilan, pengguna, profil, dan ganti sandi.
- Gunakan Form Request untuk validasi dan Policy/middleware untuk otorisasi.
- Pertahankan semantics partial update, empty-to-null, urutan data, audit message, serta validasi file/gambar.
- File upload memakai nama/path yang tetap kompatibel dengan record existing.

Gerbang: CRUD dan audit log setara; negative/security test lulus; tidak ada perubahan UI yang tidak disetujui.

## Fase 6 — FAQ dan video demo

- Port CRUD FAQ, publish status, scope halaman, dan reorder.
- Port source YouTube/MP4, poster, metadata media, status, reorder, soft-delete, serta pengaturan section.
- Pastikan validasi MIME membaca isi file, bukan hanya ekstensi.

Gerbang: admin CRUD dan rendering frontend setara; file orphan dan file-in-use ditangani sama.

## Fase 7 — Checkout, invoice, dan pembayaran

- Port katalog produk/paket, checkout, idempotency, customer/order/item, invoice token, expiry, dan snapshot bank.
- Port form konfirmasi pembayaran, upload bukti, approve/reject, mark-paid, kuitansi, share, dan reminder.
- Port PDF receipt tanpa mengubah isi/format yang diamati pengguna.
- Ganti controller CLI CI3 dengan Artisan command untuk outbox; jadwalkan melalui Laravel scheduler/cron.
- Pertahankan state machine dan audit trail; semua transisi invalid harus ditolak.

Gerbang: golden-path dan seluruh transisi status lulus menggunakan salinan database; retry tidak membuat order/payment ganda.

## Fase 8 — Parity, PHP 8.5, dan hardening

- Jalankan feature test untuk seluruh route GET/POST/PUT/PATCH/DELETE dan test authorization.
- Jalankan visual regression terhadap baseline pada empat viewport.
- Jalankan PHPStan/Larastan, Pint check, PHPUnit, Composer audit, dan scan secret.
- Uji matriks PHP 8.4 dan 8.5 dengan lock file yang sama; tidak boleh ada warning deprecated atau dynamic property.
- Uji upload besar, token invalid/expired, CSRF, XSS stored/reflected, path traversal, open redirect, enumeration, dan race condition pembayaran.
- Bandingkan row count/checksum sebelum dan setelah UAT.

Gerbang: zero critical/high security finding, zero PHP 8.5 deprecation dari kode aplikasi, parity test disetujui.

## Fase 9 — Cutover dan rollback

- Masuk maintenance window dan hentikan mutasi di CI3.
- Backup database dan storage; lakukan rekonsiliasi akhir.
- Arahkan Apache/virtual host ke `COMPRO_DWN/public` atau gunakan alias subfolder yang aman.
- Jalankan config/route/view cache, queue worker, scheduler, dan health check.
- Smoke test publik, login admin, upload, checkout, invoice, dan pembayaran.
- Rollback: arahkan trafik kembali ke CI3 dan pulihkan backup hanya bila Laravel sempat menulis data yang tidak kompatibel. Dengan kontrak schema yang sama, rollback aplikasi normal tidak memerlukan restore database.

Gerbang: monitoring stabil dan pemilik menyetujui hasil smoke/UAT.

## Fase 10 — Unbind dari source legacy (fase terakhir)

Fase ini hanya dilakukan setelah masa stabilisasi dan sign-off.

- Pastikan tidak ada `require`, include, symlink, proxy HTTP, path absolut, asset URL, session handler, cron, atau environment variable yang menunjuk ke `nusantara-ci3`.
- Pastikan `rg -i "codeigniter|BASEPATH|APPPATH|FCPATH|get_instance|CI_Controller|CI_Model|nusantara-ci3"` tidak menemukan dependency runtime (referensi historis di dokumen boleh diberi allowlist).
- Pastikan semua Blade, controller, middleware, command, model, service, config, test, asset, dan storage yang diperlukan berada di repo Laravel.
- Pindahkan scheduler/outbox sepenuhnya ke `artisan schedule:run`/queue Laravel.
- Ganti footer/metadata framework yang masih menyebut CodeIgniter.
- Arsipkan CI3 read-only di luar document root; jangan langsung menghapus sebelum retensi backup berakhir.
- Matikan alias/vhost CI3 setelah rollback window ditutup.
- Jalankan full test, visual diff, checksum aset, serta restore drill dari backup Laravel saja.

Definition of Done unbind: aplikasi tetap berfungsi ketika folder CI3 tidak tersedia, dan deployment baru dapat dibuat hanya dari repo Laravel + database/storage backup.

## Urutan deliverable

1. `routes/web.php`, middleware, model, dan schema assertions.
2. Frontend Blade + aset.
3. Auth + shell admin.
4. CMS inti.
5. FAQ + video demo.
6. Commerce + worker.
7. Test parity, PHP 8.5, deployment, cutover.
8. Unbind dan arsip legacy.

## Catatan runtime lokal

XAMPP yang diaudit saat bootstrap masih menggunakan PHP 8.2.12. Laravel 12 dapat dijalankan untuk development pada versi tersebut, tetapi gerbang Fase 8 tetap mensyaratkan eksekusi test nyata pada PHP 8.4 dan PHP 8.5.
