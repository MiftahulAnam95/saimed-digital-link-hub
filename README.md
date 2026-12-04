# SAIMED Digital Link Hub — Laravel 12

Aplikasi SAIMED dalam satu proyek Laravel 12: halaman publik, dashboard dengan login SSO, pengelolaan tautan dan logo, analytics, DataTables, dan ekspor CSV/XLSX. Admin memakai SSO lintas domain; hanya role **Super Admin** yang diizinkan. Database aplikasi menggunakan **MySQLi**, bukan PDO/Eloquent. Skema `links` dan `analytics_events` tetap kompatibel dengan versi sebelumnya.

## Kebutuhan

- PHP **8.2 atau lebih baru**, Composer 2, ekstensi yang diwajibkan Laravel (termasuk OpenSSL, mbstring, XML, tokenizer, ctype, fileinfo) dan **mysqli dengan mysqlnd**. Ekspor Excel memerlukan `zip`.
- MySQL/MariaDB dengan database `test_link_saimed` atau nama yang dikonfigurasi. Node.js hanya untuk pengujian JavaScript, bukan untuk menyajikan aplikasi.
- Web server harus menjadikan folder **`public/` sebagai document root**, bukan root repository. Folder `.env`, `config/`, `storage/`, `vendor/` dan source lain tidak boleh diakses dari web. Di Apache, izinkan `.htaccess` dan `mod_rewrite`. Jangan memasang atau menyalin isi `public` secara terpisah dari aplikasi.
- `storage/` dan `bootstrap/cache/` harus dapat ditulis proses PHP. Untuk produksi gunakan HTTPS dan `APP_DEBUG=false`.

## Instalasi lokal

1. Di folder proyek jalankan `composer install`. Salin `.env.example` menjadi `.env`, lalu jalankan `php artisan key:generate`.
2. Isi konfigurasi `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` pada `.env`. Bawaan database adalah `test_link_saimed`. Bila `DATABASE_URL` disetel, nilainya menimpa semua `DB_*`. Jangan simpan `.env` atau password di Git/chat.
3. Untuk database **baru dan kosong**, buat dan pilih database di phpMyAdmin lalu impor `schema.sql`. Aplikasi menggunakan MySQLi sehingga jangan gunakan migrasi Laravel berbasis PDO sebagai pengganti skema tersebut.
4. Siapkan konfigurasi SSO seperti bagian berikut, lalu jalankan `php artisan serve`. Buka `http://127.0.0.1:8000/?page=admin`. Di XAMPP, jika aplikasi diletakkan di `htdocs/saimed`, dapat juga membuka `http://localhost/saimed/public/?page=admin`; untuk produksi tetap arahkan document root ke `public/`.

### Windows dan XAMPP PHP 8.2

Pastikan perintah `php -v` menampilkan PHP 8.2 atau lebih baru dan `composer --version` tersedia. Mulai MySQL di XAMPP. Dari Command Prompt di folder proyek jalankan `composer install`, kemudian ikuti konfigurasi `.env`, database, dan SSO di atas sebelum `php artisan serve`. Apabila ada beberapa versi PHP, `where php` menunjukkan urutan executable yang ditemukan.

Tidak ada `composer.lock` yang disertakan saat ini, sehingga `composer install` akan menyelesaikan versi dependensi dan membuat lock baru; dibutuhkan koneksi ke Packagist. Jika sebelumnya pernah memasang dependensi Laravel 13, gunakan checkout bersih untuk versi Laravel 12 ini dan pasang ulang dependensinya; jangan menyalin folder `vendor` lama. Simpan cadangan `.env`, konfigurasi SSO, database dan logo sebelum mengganti proyek, dan jangan buat ulang `APP_KEY` pada instalasi yang ingin dipertahankan.

Untuk keamanan, lebih baik simpan proyek di luar `htdocs` ketika memakai `php artisan serve`. Jika tetap di dalam `htdocs`, pastikan Apache tidak mengekspos root proyek (termasuk `.env` dan konfigurasi); mengunjungi folder `public` saja tidak otomatis mengamankan root proyek.

## Menghubungkan SSO lintas domain

Aplikasi tidak menyediakan login password lokal. Saat admin membuka `?page=admin`, SAIMED mengambil token menggunakan browser dari `DOMAIN_SSO/api/send-jwt.php` sesuai contoh, mengirimnya dengan POST yang dilindungi CSRF ke SAIMED, lalu SAIMED memvalidasinya ke `DOMAIN_SSO/api/validate.php` dengan parameter `url=APP_URL`. Hanya `data.nama_role` bernilai `Super Admin` yang dapat masuk. SAIMED memvalidasi ulang token setiap akses admin; error atau penolakan SSO menutup akses. Token disimpan pada sesi server, tidak pada URL, dan tidak ditulis ke log oleh aplikasi ini.

Konfigurasi pada `.env` (jangan bagikan isi `.env`):

```dotenv
APP_URL=http://localhost:8000
DOMAIN_SSO=http://localhost/test-sso
GET_JWT_NAME=jwt_token
SSO_LOGIN_URL=
SESSION_DRIVER=file
SESSION_ENCRYPT=true
SESSION_DOMAIN=
```

- `GET_JWT_NAME=jwt_token` adalah **nama properti** token dalam objek `data` dari `test-sso/api/send-jwt.php`, bukan nilai token. Cookie yang dibaca SSO bernama `jwt_token_test`; keduanya berbeda dan cookie tetap berada pada domain SSO. `DOMAIN_SSO` dapat berupa URL produksi HTTPS, misalnya `https://test-sso.mandirialkesindo.co.id`.
- Jika cookie SSO belum ada, SAIMED meminta `validate.php` tanpa token untuk mendapatkan parameter `url` terenkripsi, lalu membuka halaman login SSO dengan parameter tersebut secara otomatis. SAIMED hanya menerima parameter dari respons `logout.php` pada origin dan path SSO yang diizinkan, dan tidak memanggil `logout.php` sehingga tidak sengaja mengakhiri sesi SSO lain.
- `SSO_LOGIN_URL` opsional, default ke root `DOMAIN_SSO`; jika halaman login bukan di root, isi URL lengkap tanpa query pada origin SSO yang sama. Saat login dimulai dari SAIMED atau setelah logout, jika SSO kembali ke root `APP_URL` dalam 10 menit pada browser dan sesi SAIMED yang sama, SAIMED meneruskan navigasi sekali ke admin. Penanda ini bukan autentikasi: token dan role Super Admin tetap divalidasi. Kunjungan publik lain tetap normal; jika proses login berlangsung lebih lama, buka admin lagi. Jika cookie pihak ketiga diblokir, browser dapat terus kembali ke login; uji dalam browser dan konfigurasi yang sesuai.
- Pastikan `APP_URL` **persis sama** dengan `website_management.url_website` yang terdaftar di database SSO dan memiliki akses aktif untuk akun tersebut; `validate.php` membandingkannya secara persis. Ini berbeda dari daftar CORS origin. Untuk localhost, buka `http://localhost:8000/?page=admin` jika menggunakan contoh di atas dan pastikan origin `http://localhost:8000` diizinkan SSO; `localhost` dan `127.0.0.1` adalah origin berbeda. Untuk produksi gunakan HTTPS pada kedua domain, `APP_ENV=production`, `APP_DEBUG=false`, dan `SESSION_SECURE_COOKIE=true`. Jalankan `php artisan config:clear` setelah perubahan konfigurasi.
- `send-jwt.php` memeriksa `HTTP_ORIGIN` terhadap `$allowed_origins` dari `domain.php`; origin SAIMED yang tepat (skema, host, port) harus sudah masuk daftar di server SSO. Kode SSO yang diberikan merespons 400 ketika cookie `jwt_token_test` tidak ada dan 403 untuk origin yang tidak diizinkan. Origin yang ditolak tidak mendapat header CORS dan dapat terlihat sebagai error CORS di browser. SSO juga perlu mengirim `Access-Control-Allow-Credentials`; wildcard tidak dapat dipakai bersama credentials. Cookie SSO untuk lintas situs perlu `SameSite=None; Secure`. Beberapa browser memblokir cookie pihak ketiga sehingga pendekatan contoh ini dapat gagal walau CORS benar. Pengaturan ini berada di server SSO dan belum dapat dijamin hanya dengan perubahan SAIMED.
- Jika token sesi SAIMED lama ditolak, halaman admin memeriksa token browser saat ini melalui bridge dan tetap memvalidasinya sebelum masuk. SAIMED tidak otomatis mengikuti `logout.php` dari validasi token lama karena dapat mengakhiri sesi SSO yang lebih baru. Jika token terbaru tetap ditolak, SAIMED berhenti dan menampilkan pesan atau halaman error SSO yang diizinkan, tanpa mengulang otomatis. Hanya `error/401.php` dan `error/403.php` pada origin dan base path SSO yang dikonfigurasi boleh diikuti. Akun yang diblokir atau bukan Super Admin tetap ditolak.
- Validasi dilakukan lagi pada setiap request admin untuk mendeteksi token yang dicabut dan perubahan akses. Berdasarkan kode `validate.php` yang diberikan, setiap validasi sukses juga mereset `jumlah_gagal_login` dan menambah `status_klik_active` di database SSO; hitungan itu akan naik saat dashboard diakses, termasuk POST dan ekspor.
- Gunakan sesi server seperti `file`, bukan driver `cookie`, dan biarkan `SESSION_DOMAIN` kosong agar cookie sesi SAIMED terbatas pada host SAIMED (bukan domain SSO). Storage harus privat dan dapat ditulis. Masa tidak aktif SAIMED 30 menit.
- Tombol **Keluar** menghapus sesi SAIMED lalu mengarahkan browser ke `logout.php` SSO dengan URL tujuan terenkripsi. Ini meminta logout pusat dan dapat mengakhiri sesi sistem lain yang memakai token SSO sama. Penghapusan token dan cookie dilakukan oleh SSO, sehingga perlu diuji dengan server dan browser sebenarnya. Jika SSO tidak terhubung atau memberikan respons tidak aman, sesi SAIMED tetap dihapus tetapi halaman memperingatkan bahwa logout pusat belum diselesaikan. Penolakan token lama tidak secara otomatis memicu logout pusat.
- Uji dahulu dengan akun Super Admin dan akun bukan Super Admin, token kedaluwarsa, SSO tidak tersedia, dan browser lintas domain. Jangan memasang di produksi sebelum uji end-to-end berhasil.

### Foto profil admin

Opsional: foto memakai `photo_profile.nama_file` dari database pengguna SSO (terpisah dari `test_link_saimed`), berdasarkan `id_user` yang sudah divalidasi SSO dan hanya setelah akses Super Admin diizinkan. Atur `PROFILE_DB_HOST`, `PROFILE_DB_PORT`, `PROFILE_DB_DATABASE`, `PROFILE_DB_USERNAME`, dan `PROFILE_DB_PASSWORD` secara privat di `.env`; gunakan akun MySQL **read-only** dengan hak SELECT pada tabel `photo_profile`. Jangan gunakan kredensial database aplikasi bila database pengguna berbeda. Set `PROFILE_PHOTO_BASE_URL` ke URL direktori foto, misalnya `http://localhost/test-user-account/profile%20user` di lokal. Spasi pada URL direktori harus dienkode `%20`. Di staging/produksi gunakan URL HTTPS direktori aplikasi user account yang dapat diakses browser, bukan `localhost`. Jalankan `php artisan config:clear` setelah perubahan. Jika belum dikonfigurasi, database/foto tidak tersedia, atau browser gagal memuat foto, ikon bawaan tetap tampil. Akses lintas domain, izin gambar, dan koneksi ke database pengguna harus diuji di lingkungan sebenarnya. Jangan bagikan `.env` atau kredensial.

### Negara pengunjung (GeoIP lokal)

Kolom Negara di Log Aktivitas Pengunjung dihitung saat dashboard dibuka dari IP yang sudah tersimpan, termasuk event lama. Hasil event lama memakai database GeoIP saat ini, bukan rekaman negara pada saat kunjungan. Tidak ada perubahan skema atau pengiriman IP ke layanan luar. Pencarian hanya pada 50 event yang ditampilkan dan menggunakan file MMDB lokal. Negara adalah perkiraan, bukan lokasi pasti; VPN, jaringan seluler, proxy, dan data yang sudah usang dapat memengaruhi hasil. IP privat/localhost, alamat tidak valid, IP yang tidak ditemukan, atau file hilang/rusak ditampilkan sebagai `—`. Ekspor tetap tidak menyertakan IP maupun negara.

1. Jalankan `composer install` setelah pembaruan agar library pembaca MMDB terpasang.
2. Dapatkan database **Country MMDB** yang kompatibel, misalnya [GeoLite2 Country dari MaxMind](https://dev.maxmind.com/geoip/geolite2-free-geolocation-data/). File database **tidak disertakan di repository**. Periksa pendaftaran, lisensi dan kewajiban atribusi penyedia, termasuk apakah penggunaan komersial memerlukan lisensi tersendiri. Untuk GeoLite, ikuti ketentuan MaxMind tentang pembaruan dan penghapusan versi lama; jangan bagikan license key.
3. Letakkan file di `storage/app/private/geoip/GeoLite2-Country.mmdb`, di luar document root `public/`, dan pastikan proses PHP boleh membaca file tersebut. Alternatif: set `GEOIP_DATABASE_PATH` di `.env` ke path file privat server; gunakan path Windows untuk XAMPP dan path server yang sesuai di cPanel. Jangan memakai URL. Jalankan `php artisan config:clear` setelah mengubah `.env`.
4. Akses halaman aktivitas admin. Di localhost IP `127.0.0.1` atau `::1` memang tidak menghasilkan negara; uji menggunakan IP publik yang benar-benar tercatat. Jika menggunakan Cloudflare/reverse proxy, IP dari `REMOTE_ADDR` bisa jadi milik proxy. Jangan mempercayai `X-Forwarded-For` atau header negara dari sembarang pengunjung; atur proxy tepercaya pada infrastruktur sebelum mengubah cara pencatatan IP. Hasil GeoIP terkait IP yang tersimpan tidak otomatis berubah menjadi IP asli pengunjung.

### Simulasi bukti kirim dengan lokasi dan foto (khusus Super Admin)

Menu **Geocoding API (Demo)** mensimulasikan pengambilan bukti kirim: admin menyetujui penggunaan data, memberi izin lokasi browser, lalu mengambil foto melalui kamera atau mengunggah foto JPEG dari perangkat, dan menyimpannya bersama koordinat. Ini bukan akses driver dan tidak terhubung ke data pengiriman. Lokasi berasal dari perangkat saat tes sebelum kamera atau unggah foto, **bukan EXIF foto**. Foto unggahan bisa diambil pada waktu dan tempat lain; lokasi perangkat tidak membuktikan lokasi foto. Jika lokasi gagal atau ditolak, pilihan kamera dan unggah foto tidak tersedia dalam alur demo. Lokasi yang terlalu lama harus diminta ulang. Perkiraan akurasi ditampilkan, namun tidak disimpan. Waktu dalam riwayat adalah waktu penyimpanan server, bukan bukti waktu pengambilan foto.

Lokasi browser merupakan perkiraan dan input dari klien dapat dimanipulasi; kamera virtual, lokasi palsu, foto lama yang ditampilkan di depan kamera, dan bukti pengiriman palsu tidak dapat dicegah hanya dengan demo ini. Jangan gunakan data ini sebagai bukti yang terverifikasi. Foto dan koordinat disimpan privat; hasil alamat Google hanya ditampilkan sementara. Jika Google gagal atau tidak dikonfigurasi, foto dan koordinat tetap tersimpan. Riwayat ditampilkan 50 data per halaman dengan tombol Hapus, Lihat alamat, dan Lihat di Google Maps. Tombol peta membuka Google Maps di tab baru dan mengirim koordinat tersimpan ke Google; tautan ini tidak memerlukan Geocoding API key dan tidak menyimpan alamat teks. Lihat alamat meminta Google setiap kali diklik berdasarkan koordinat tersimpan, mungkin menggunakan kuota/billing, memerlukan koneksi serta konfigurasi API, dan hanya menampilkan hasil sementara (bukan menyimpannya). Hasil bisa berbeda dari alamat yang sebenarnya atau dari permintaan sebelumnya. Tentukan kebijakan retensi dan backup privat; tidak ada penghapusan otomatis.

1. Backup database aplikasi, pilih database yang benar dan jalankan **hanya** `migrations/002_geocoding_photo_tests.sql` di phpMyAdmin jika tabel belum ada. Jika sudah menjalankannya pada PR sebelumnya, tidak perlu mengulang. Jangan impor ulang `schema.sql` pada database berisi data; jangan mengubah database lain.
2. Gunakan HTTPS saat dibuka dari perangkat lain. `http://localhost` adalah pengecualian untuk browser pada perangkat itu sendiri; HP tidak bisa menggunakan localhost komputer. Browser dan OS harus mendukung serta mengizinkan Geolocation API. Untuk opsi kamera diperlukan dukungan dan izin `getUserMedia`; unggah JPEG tidak memerlukan kamera. Gunakan PHP 8.2+, `mysqli`/mysqlnd, `fileinfo`, `mbstring`, `CACHE_STORE=file`, folder privat dan cache yang dapat ditulis. Atur `upload_max_filesize` dan `post_max_size` agar mendukung foto hingga 8 MB. EXIF tidak diperlukan.
3. Untuk alamat opsional, isi `GOOGLE_GEOCODING_API_KEY` di `.env` server, jangan di Git atau browser, lalu jalankan `php artisan config:clear`. Aktifkan Geocoding API dan periksa batas penggunaan/billing; batasi key ke API serta IP keluar server sesuai dukungan Google. Koordinat dikirim ke Google dan mungkin dikenai biaya. Gunakan `APP_DEBUG=false` dan pastikan proxy/APM/log HTTP keluar tidak menyimpan URL Google yang mengandung kunci dan koordinat.
4. Uji lokasi, unggah foto dan, bila tersedia, kamera setelah masuk SSO Super Admin. Pastikan data tersimpan dan izin yang ditolak ditangani. Tinjau [ketentuan Geocoding Google](https://developers.google.com/maps/documentation/geocoding/policies), atribusi, kebijakan privasi dan ketentuan layanan sebelum produksi.

## cPanel dan pemindahan dari versi lama

1. Siapkan staging terpisah, **backup database serta folder logo `config/uploads/` versi lama**. Jangan menimpa instalasi aktif sebelum staging berhasil. Pilih PHP 8.2+ dan aktifkan ekstensi yang diperlukan di cPanel.
2. Upload proyek tanpa `.env` atau vendor lokal. Jalankan `composer install --no-dev --optimize-autoloader` di server atau siapkan dependency sesuai PHP server pada lingkungan build tepercaya. Salin `.env.example` ke `.env`, isi database cPanel (termasuk prefix) dan jalankan `php artisan key:generate`. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, dan `SESSION_SECURE_COOKIE=true`. Jangan bagikan APP_KEY.
3. Arahkan domain/subdomain staging ke folder proyek `public/`; jangan arahkan ke root proyek. Konfigurasi SSO secara privat dan pastikan root proyek serta `storage/` tidak dapat diakses HTTP. Pastikan PHP dapat menulis `storage/` dan `bootstrap/cache/`; jangan gunakan izin 777.
4. Jika memakai database lama, **jangan impor ulang `schema.sql`**. Periksa skema, termasuk `analytics_events.ip_address`; bila kolom belum ada, setelah backup pilih database lalu jalankan `migrations/001_analytics_ip_address.sql`. Salin isi folder logo lama ke `storage/app/private/uploads/`; file logo harus tetap privat dan disajikan melalui aplikasi.
5. Buka halaman publik dan `?page=admin`, lalu uji login, logout, penolakan akses tanpa login, tambah/edit/hapus/urutkan tautan, unggah logo, analytics dan ekspor. `?api=health` hanya memeriksa koneksi, bukan skema. Cek ulang direktori privat dan backup sebelum berpindah dari versi lama.

Jika `config:cache` digunakan, jalankan `php artisan config:clear` setelah mengubah konfigurasi dan perbarui cache sesuai kebutuhan. Nilai config yang di-cache dapat mencakup konfigurasi privat; `bootstrap/cache` tetap harus privat. Dokumen Word lama di `deliverables/` membahas implementasi PHP native/SSO dan **bukan** petunjuk untuk versi Laravel ini.

## Tes

Jalankan `php artisan test` untuk test Laravel yang tersedia. Tes komponen mandiri: `php tests/mysql-config-standalone.php`, `php tests/link-actions-standalone.php`, `php tests/dashboard-data.php`, `php tests/dashboard-chart.php`, dan `php tests/dashboard-xlsx.php`. Untuk UI: `npm ci && npm run test:dashboard-links && npm run test:dashboard-activity` dan `node tests/sso-bridge.js`. Tes Laravel memakai respons SSO simulasi, bukan layanan SSO yang sebenarnya. Uji integrasi end-to-end di staging dengan database dan file logo **khusus pengujian**; jangan jalankan terhadap data produksi.

Analytics mencatat IP dari `REMOTE_ADDR`, bukan header yang diberikan pengguna. Di belakang proxy, atur server hanya memercayai proxy milik Anda dan sesuaikan kebijakan privasi, retensi, dan backup. Ekspor tidak menyertakan IP.
