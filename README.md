# SAIMED Digital Link Hub — Laravel 12

Aplikasi SAIMED dalam satu proyek Laravel 12: halaman publik, dashboard dengan login admin lokal, pengelolaan tautan dan logo, analytics, DataTables, dan ekspor CSV/XLSX. SSO **tidak aktif** pada versi ini. Database aplikasi menggunakan **MySQLi**, bukan PDO/Eloquent. Skema `links` dan `analytics_events` tetap kompatibel dengan versi sebelumnya.

## Kebutuhan

- PHP **8.2 atau lebih baru**, Composer 2, ekstensi yang diwajibkan Laravel (termasuk OpenSSL, mbstring, XML, tokenizer, ctype, fileinfo) dan **mysqli dengan mysqlnd**. Ekspor Excel memerlukan `zip`.
- MySQL/MariaDB dengan database `test_link_saimed` atau nama yang dikonfigurasi. Node.js hanya untuk pengujian JavaScript, bukan untuk menyajikan aplikasi.
- Web server harus menjadikan folder **`public/` sebagai document root**, bukan root repository. Folder `.env`, `config/`, `storage/`, `vendor/` dan source lain tidak boleh diakses dari web. Di Apache, izinkan `.htaccess` dan `mod_rewrite`. Jangan memasang atau menyalin isi `public` secara terpisah dari aplikasi.
- `storage/` dan `bootstrap/cache/` harus dapat ditulis proses PHP. Untuk produksi gunakan HTTPS dan `APP_DEBUG=false`.

## Instalasi lokal

1. Di folder proyek jalankan `composer install`. Salin `.env.example` menjadi `.env`, lalu jalankan `php artisan key:generate`.
2. Isi konfigurasi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` pada `.env`. Bawaan database adalah `test_link_saimed`. Bila `DATABASE_URL` disetel, nilainya menimpa semua `DB_*`. Jangan simpan `.env` atau password di Git/chat.
3. Untuk database **baru dan kosong**, buat dan pilih database di phpMyAdmin lalu impor `schema.sql`. Aplikasi menggunakan MySQLi sehingga jangan gunakan migrasi Laravel berbasis PDO sebagai pengganti skema tersebut.
4. Buat konfigurasi admin seperti bagian berikut, lalu jalankan `php artisan serve`. Buka `http://127.0.0.1:8000/?page=admin`. Di XAMPP, jika aplikasi diletakkan di `htdocs/saimed`, dapat juga membuka `http://localhost/saimed/public/?page=admin`; untuk produksi tetap arahkan document root ke `public/`.

### Windows dan XAMPP PHP 8.2

Pastikan perintah `php -v` menampilkan PHP 8.2 atau lebih baru dan `composer --version` tersedia. Mulai MySQL di XAMPP. Dari Command Prompt di folder proyek jalankan `composer install`, kemudian ikuti konfigurasi `.env`, database, dan admin di atas sebelum `php artisan serve`. Apabila ada beberapa versi PHP, `where php` menunjukkan urutan executable yang ditemukan.

Tidak ada `composer.lock` yang disertakan saat ini, sehingga `composer install` akan menyelesaikan versi dependensi dan membuat lock baru; dibutuhkan koneksi ke Packagist. Jika sebelumnya pernah memasang dependensi Laravel 13, gunakan checkout bersih untuk versi Laravel 12 ini dan pasang ulang dependensinya; jangan menyalin folder `vendor` lama. Simpan cadangan `.env`, konfigurasi admin, database dan logo sebelum mengganti proyek, dan jangan buat ulang `APP_KEY` pada instalasi yang ingin dipertahankan.

Untuk keamanan, lebih baik simpan proyek di luar `htdocs` ketika memakai `php artisan serve`. Jika tetap di dalam `htdocs`, pastikan Apache tidak mengekspos root proyek (termasuk `.env` dan konfigurasi); mengunjungi folder `public` saja tidak otomatis mengamankan root proyek.

## Membuat login admin lokal

Tidak ada password bawaan. Jalankan `php tools/generate-admin-hash.php` dari folder proyek. Ketik password kuat baru, **16–72 byte**; input akan terlihat. Salin `config/admin-local.example.php` menjadi `config/admin-local.php`, lalu isi username dan tempel hasil hash di antara tanda kutip tunggal sebagai `password_hash`. Jangan masukkan password asli dalam file. File `admin-local.php` diabaikan Git dan harus disimpan privat. File konfigurasi admin yang sudah digunakan pada paket login lokal sebelumnya bisa disalin secara aman ke lokasi ini.

Admin memakai sesi Laravel, CSRF, rotasi ID sesi, batas tidak aktif 30 menit, dan pembatasan 5 kegagalan per IP/50 total per 15 menit. Batas login disimpan dalam `storage/app/private/admin-login-attempts.json` dengan lock; login gagal tertutup bila penyimpanan tidak dapat ditulis. Limit bersifat per penyimpanan instalasi, bukan terdistribusi; gunakan juga pembatasan server/WAF untuk situs publik. Ganti hash atau username untuk mencabut sesi lama. Tidak tersedia reset password lewat web atau MFA.

## cPanel dan pemindahan dari versi lama

1. Siapkan staging terpisah, **backup database serta folder logo `config/uploads/` versi lama**. Jangan menimpa instalasi aktif sebelum staging berhasil. Pilih PHP 8.2+ dan aktifkan ekstensi yang diperlukan di cPanel.
2. Upload proyek tanpa `.env`, konfigurasi admin, atau vendor lokal. Jalankan `composer install --no-dev --optimize-autoloader` di server atau siapkan dependency sesuai PHP server pada lingkungan build tepercaya. Salin `.env.example` ke `.env`, isi database cPanel (termasuk prefix) dan jalankan `php artisan key:generate`. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, dan `SESSION_SECURE_COOKIE=true`. Jangan bagikan APP_KEY.
3. Arahkan domain/subdomain staging ke folder proyek `public/`; jangan arahkan ke root proyek. Upload `config/admin-local.php` secara aman dan pastikan root proyek serta `storage/` tidak dapat diakses HTTP. Pastikan PHP dapat menulis `storage/` dan `bootstrap/cache/`; jangan gunakan izin 777.
4. Jika memakai database lama, **jangan impor ulang `schema.sql`**. Periksa skema, termasuk `analytics_events.ip_address`; bila kolom belum ada, setelah backup pilih database lalu jalankan `migrations/001_analytics_ip_address.sql`. Salin isi folder logo lama ke `storage/app/private/uploads/`; file logo harus tetap privat dan disajikan melalui aplikasi.
5. Buka halaman publik dan `?page=admin`, lalu uji login, logout, penolakan akses tanpa login, tambah/edit/hapus/urutkan tautan, unggah logo, analytics dan ekspor. `?api=health` hanya memeriksa koneksi, bukan skema. Cek ulang direktori privat dan backup sebelum berpindah dari versi lama.

Jika `config:cache` digunakan, jalankan `php artisan config:clear` setelah mengubah konfigurasi dan perbarui cache sesuai kebutuhan. Nilai config yang di-cache dapat mencakup hash admin; `bootstrap/cache` tetap harus privat. Dokumen Word lama di `deliverables/` membahas implementasi PHP native/SSO dan **bukan** petunjuk untuk versi Laravel ini.

## Tes

Jalankan `php artisan test` untuk test Laravel yang tersedia. Tes komponen mandiri: `php tests/mysql-config-standalone.php`, `php tests/admin-credentials-standalone.php`, `php tests/local-login-limiter-standalone.php`, `php tests/link-actions-standalone.php`, `php tests/dashboard-data.php`, `php tests/dashboard-chart.php`, dan `php tests/dashboard-xlsx.php`. Untuk UI: `npm ci && npm run test:dashboard-links && npm run test:dashboard-activity`. Tes `tests/integration-http.py` juga tersedia untuk staging dengan `SAIMED_TEST_CONFIRM=STAGING_ONLY`, `SAIMED_TEST_BASE_URL`, `SAIMED_TEST_USERNAME`, dan `SAIMED_TEST_PASSWORD` disetel secara privat. Tes ini membuat/menghapus tautan serta meninggalkan event analytics uji. Gunakan database dan file logo **khusus pengujian**; jangan jalankan terhadap data produksi.

Analytics mencatat IP dari `REMOTE_ADDR`, bukan header yang diberikan pengguna. Di belakang proxy, atur server hanya memercayai proxy milik Anda dan sesuaikan kebijakan privasi, retensi, dan backup. Ekspor tidak menyertakan IP.
