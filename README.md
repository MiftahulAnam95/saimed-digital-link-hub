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
- `send-jwt.php` memeriksa `HTTP_ORIGIN` terhadap `$allowed_origins` dari `domain.php`; origin SAIMED yang tepat (skema, host, port) harus sudah masuk daftar di server SSO. Kode SSO yang diberikan merespons 400 ketika cookie `jwt_token_test` tidak ada dan 403 untuk origin yang tidak diizinkan. Respons HTTP 200 dengan `success: false` dan pesan `Pengguna belum login` juga memulai login SSO; jika login berulang tanpa sesi yang tersedia, SAIMED berhenti mengalihkan otomatis dan menawarkan tombol coba lagi. Penanda percobaan di sessionStorage tidak berisi token. Origin yang ditolak tidak mendapat header CORS dan dapat terlihat sebagai error CORS di browser. SSO juga perlu mengirim `Access-Control-Allow-Credentials`; wildcard tidak dapat dipakai bersama credentials. Cookie SSO untuk lintas situs perlu `SameSite=None; Secure`. Beberapa browser memblokir cookie pihak ketiga sehingga pendekatan contoh ini dapat gagal walau CORS benar. Pengaturan ini berada di server SSO dan belum dapat dijamin hanya dengan perubahan SAIMED.
- Jika token sesi SAIMED lama ditolak, halaman admin memeriksa token browser saat ini melalui bridge dan tetap memvalidasinya sebelum masuk. SAIMED tidak otomatis mengikuti `logout.php` dari validasi token lama karena dapat mengakhiri sesi SSO yang lebih baru. Jika token terbaru tetap ditolak, SAIMED berhenti dan menampilkan pesan atau halaman error SSO yang diizinkan, tanpa mengulang otomatis. Hanya `error/401.php` dan `error/403.php` pada origin dan base path SSO yang dikonfigurasi boleh diikuti. Akun yang diblokir atau bukan Super Admin tetap ditolak.
- Validasi dilakukan lagi pada setiap request admin untuk mendeteksi token yang dicabut dan perubahan akses. Berdasarkan kode `validate.php` yang diberikan, setiap validasi sukses juga mereset `jumlah_gagal_login` dan menambah `status_klik_active` di database SSO; hitungan itu akan naik saat dashboard diakses, termasuk POST dan ekspor.
- Gunakan sesi server seperti `file`, bukan driver `cookie`, dan biarkan `SESSION_DOMAIN` kosong agar cookie sesi SAIMED terbatas pada host SAIMED (bukan domain SSO). Storage harus privat dan dapat ditulis. Masa tidak aktif SAIMED 30 menit.
- Tombol **Keluar** menghapus sesi SAIMED lalu mengarahkan browser ke `logout.php` SSO dengan URL tujuan terenkripsi. Ini meminta logout pusat dan dapat mengakhiri sesi sistem lain yang memakai token SSO sama. Penghapusan token dan cookie dilakukan oleh SSO, sehingga perlu diuji dengan server dan browser sebenarnya. Jika SSO tidak terhubung atau memberikan respons tidak aman, sesi SAIMED tetap dihapus tetapi halaman memperingatkan bahwa logout pusat belum diselesaikan. Penolakan token lama tidak secara otomatis memicu logout pusat.
- Uji dahulu dengan akun Super Admin dan akun bukan Super Admin, token kedaluwarsa, SSO tidak tersedia, dan browser lintas domain. Jangan memasang di produksi sebelum uji end-to-end berhasil.

### Font

Antarmuka memakai Roboto Variable yang disajikan dari `public/assets/fonts/roboto/`, tanpa layanan font eksternal. File font berasal dari `@fontsource-variable/roboto` 5.3.1 dan dilisensikan di bawah SIL Open Font License 1.1; teks lisensi disertakan pada folder tersebut. Jika font tidak dapat dimuat, browser memakai font `sans-serif` bawaan.

### Foto profil admin

Opsional: foto memakai `photo_profile.nama_file` dari database pengguna SSO (terpisah dari `test_link_saimed`), berdasarkan `id_user` yang sudah divalidasi SSO dan hanya setelah akses Super Admin diizinkan. Atur `PROFILE_DB_HOST`, `PROFILE_DB_PORT`, `PROFILE_DB_DATABASE`, `PROFILE_DB_USERNAME`, dan `PROFILE_DB_PASSWORD` secara privat di `.env`; gunakan akun MySQL **read-only** dengan hak SELECT pada tabel `photo_profile`. Jangan gunakan kredensial database aplikasi bila database pengguna berbeda. Set `PROFILE_PHOTO_BASE_URL` ke URL direktori foto, misalnya `http://localhost/test-user-account/profile%20user` di lokal. Spasi pada URL direktori harus dienkode `%20`. Di staging/produksi gunakan URL HTTPS direktori aplikasi user account yang dapat diakses browser, bukan `localhost`. Jalankan `php artisan config:clear` setelah perubahan. Jika belum dikonfigurasi, database/foto tidak tersedia, atau browser gagal memuat foto, ikon bawaan tetap tampil. Akses lintas domain, izin gambar, dan koneksi ke database pengguna harus diuji di lingkungan sebenarnya. Jangan bagikan `.env` atau kredensial.

### Negara pengunjung (GeoIP lokal)

Jika pembacaan analytics gagal, Ringkasan, Aktivitas, dan Log Aktivitas menampilkan peringatan tanpa menyajikan angka, grafik, tabel kosong, atau data parsial sebagai hasil yang valid. Setelah koneksi pulih, gunakan Perbarui. Kelola Tautan tetap ditampilkan; ekspor analytics menolak permintaan saat terjadi kesalahan.

Jenis aktivitas ditampilkan dan diekspor dalam bahasa Indonesia: `view` sebagai Kunjungan halaman, `link_click` sebagai Klik tautan, `social_click` sebagai Klik media sosial, `link_action` sebagai Tindakan tautan, dan data lama `location_shared` sebagai Berbagi lokasi. Kode yang tidak dikenal tetap ditampilkan apa adanya; data yang tersimpan tidak diubah.

Pada tab Aktivitas, pilihan tautan dan IP tetap dipertahankan saat mengganti periode atau menekan Perbarui selama pilihan tersebut tersedia. Jika IP tidak memiliki klik pada periode baru, halaman kembali ke daftar IP; jika tautan tidak tersedia, halaman kembali ke daftar tautan dan menampilkan pemberitahuan.

Ekspor CSV dan Excel mengikuti tab yang dibuka. Ringkasan berisi metrik dan data bagian ringkasan; Kelola Tautan berisi daftar tautan; Aktivitas mengikuti tingkat daftar tautan, daftar IP, atau riwayat IP yang dipilih; Log Aktivitas berisi seluruh event dalam periode yang dipilih. Pencarian dan halaman DataTables di browser tidak memengaruhi ekspor. File Log Aktivitas dan detail IP dapat berisi data pribadi (IP dan tautan Maps); simpan dan bagikan dengan hati-hati. URL tujuan adalah URL saat ini. Pada daftar IP, klik tanpa IP valid tidak termasuk baris daftar IP.

Pada tab **Log Aktivitas**, kolom Negara di Log Aktivitas Pengunjung dihitung saat dashboard dibuka dari IP yang sudah tersimpan, termasuk event lama. Hasil event lama memakai database GeoIP saat ini, bukan rekaman negara pada saat kunjungan. Tidak ada perubahan skema atau pengiriman IP ke layanan luar. Di log, pencarian dilakukan pada seluruh event dalam periode yang dipilih; di riwayat klik, negara dicari untuk IP yang dipilih dan diterapkan pada seluruh barisnya. Keduanya menggunakan file MMDB lokal. Negara adalah perkiraan, bukan lokasi pasti; VPN, jaringan seluler, proxy, dan data yang sudah usang dapat memengaruhi hasil. IP privat/localhost, alamat tidak valid, IP yang tidak ditemukan, atau file hilang/rusak ditampilkan sebagai `—`. Ekspor Log Aktivitas menyertakan IP, negara dan tautan Maps jika tersedia; ekspor riwayat klik juga menyertakan IP yang dipilih.

1. Jalankan `composer install` setelah pembaruan agar library pembaca MMDB terpasang.
2. Dapatkan database **Country MMDB** yang kompatibel, misalnya [GeoLite2 Country dari MaxMind](https://dev.maxmind.com/geoip/geolite2-free-geolocation-data/). File database **tidak disertakan di repository**. Periksa pendaftaran, lisensi dan kewajiban atribusi penyedia, termasuk apakah penggunaan komersial memerlukan lisensi tersendiri. Untuk GeoLite, ikuti ketentuan MaxMind tentang pembaruan dan penghapusan versi lama; jangan bagikan license key.
3. Letakkan file di `storage/app/private/geoip/GeoLite2-Country.mmdb`, di luar document root `public/`, dan pastikan proses PHP boleh membaca file tersebut. Alternatif: set `GEOIP_DATABASE_PATH` di `.env` ke path file privat server; gunakan path Windows untuk XAMPP dan path server yang sesuai di cPanel. Jangan memakai URL. Jalankan `php artisan config:clear` setelah mengubah `.env`.
4. Akses halaman aktivitas admin. Di localhost IP `127.0.0.1` atau `::1` memang tidak menghasilkan negara; uji menggunakan IP publik yang benar-benar tercatat. Jika menggunakan Cloudflare/reverse proxy, IP dari `REMOTE_ADDR` bisa jadi milik proxy. Jangan mempercayai `X-Forwarded-For` atau header negara dari sembarang pengunjung; atur proxy tepercaya pada infrastruktur sebelum mengubah cara pencatatan IP. Hasil GeoIP terkait IP yang tersimpan tidak otomatis berubah menjadi IP asli pengunjung.

### Klik tautan per IP

Pada tab Aktivitas, pilih tautan untuk melihat daftar IP yang mengkliknya, lalu pilih IP untuk melihat jumlah dan waktu kliknya. Ringkasan menghitung semua `link_click` dan `social_click` non-demo dalam periode yang dipilih; klik salin/bagikan tidak dihitung. Klik tanpa IP valid tetap masuk total tautan, tetapi dilaporkan terpisah dan tidak masuk daftar IP. Data lama tanpa IP tidak dapat dikelompokkan. Satu IP dapat dipakai banyak pengunjung, berubah, atau merupakan alamat proxy, sehingga bukan identitas unik. Data berasal dari aktivitas yang sudah disimpan, bukan kunjungan yang gagal tercatat. Akses tetap khusus Super Admin; lindungi dan tinjau retensi data IP. Tidak diperlukan migrasi database baru.

### Lokasi pengunjung pada log aktivitas

Kolom **Alamat** pada Log Aktivitas dan Riwayat Klik menampilkan tautan Google Maps hanya untuk aktivitas yang memiliki koordinat dari browser pengunjung. Tautan tidak memerlukan Geocoding API key dan ketika diklik koordinat dikirim ke Google. Ini adalah posisi perangkat yang dilaporkan browser, bukan alamat jalan; dapat tidak akurat atau dimanipulasi. Aktivitas lama, lokasi yang ditolak/tidak tersedia, atau aktivitas sebelum pengunjung memilih berbagi akan tetap `—`. Negara tetap berasal dari GeoIP dan tidak digunakan sebagai lokasi GPS.

Halaman utama langsung terlihat dan meminta izin lokasi saat dibuka melalui browser; tautan dan tombol belum aktif sampai browser memberikan koordinat valid. Jika ditolak atau tidak tersedia, pengunjung harus mengubah izin dan mencoba lagi; beberapa browser memerlukan klik tombol sebelum menampilkan permintaan izin. JavaScript dan HTTPS diperlukan (pengecualian `http://localhost` pada perangkat yang sama). Lokasi saat masuk disertakan pada kunjungan yang dicatat dan aktivitas berikutnya selama halaman terbuka sebagai **snapshot**: lokasi bisa menjadi tidak akurat jika perangkat berpindah. Lokasi tidak disimpan di localStorage. Jika browser mendukung pemantauan izin, pencabutan izin menonaktifkan kembali interaksi pada halaman dan menampilkan pesan untuk mencoba lagi. Jika penyimpanan kunjungan gagal, halaman tetap terbuka setelah izin lokasi diberikan dan peringatan ditampilkan; aktivitas mungkin tanpa lokasi. Aktivitas khusus `location_shared` tidak lagi dicatat; data lama tetap tersimpan dan tidak dihapus otomatis. Ini adalah pembatasan antarmuka, bukan kontrol keamanan: pengguna tetap dapat melihat HTML atau menggunakan tautan yang sudah diketahui.

Meminta lokasi sebagai syarat mengakses halaman dapat menimbulkan konsekuensi privasi dan hukum; persetujuan yang dipaksakan untuk mengakses layanan belum tentu memenuhi ketentuan yang berlaku. Sebelum produksi, tinjau kebutuhan dan dasar hukum pemrosesan, kebijakan privasi, akses, periode retensi dan prosedur penghapusan bersama penanggung jawab privasi. Data yang sudah dikirim tidak terhapus otomatis. Admin hanya melihat data setelah validasi SSO Super Admin.

Sebelum menggunakan: **backup database aplikasi**, pilih database SAIMED yang benar dan jalankan `migrations/003_analytics_visitor_location.sql` via phpMyAdmin. Jangan mengimpor ulang `schema.sql` di database yang sudah berisi data atau mengubah database lain. File migrasi hanya menambah kolom nullable dan dapat dijalankan ulang. Tabel untuk instalasi baru sudah mencakupnya. Setelah deploy, uji izin ditolak, diberikan, dicabut, kegagalan database dan lokasi pada baris baru di browser nyata; pengiriman lokasi memerlukan migrasi, sedangkan aktivitas biasa tetap berjalan tanpa kolom tersebut.

### Data dari demo geocoding yang telah dihapus

Menu dan endpoint demo foto geocoding telah dihapus. Penghapusan fitur **tidak menghapus** tabel lama `geocoding_photo_tests`, file foto privat di `storage/app/private/geocoding-photos`, atau konfigurasi `.env` yang sudah ada. Data sensitif lama tetap memerlukan perlindungan dan kebijakan retensi. Rencanakan backup dan penghapusan terpisah hanya setelah pemilik data menyetujuinya. `GOOGLE_GEOCODING_API_KEY` lama tidak lagi digunakan oleh fitur demo; kelola atau cabut kunci tersebut di Google Cloud jika tidak digunakan aplikasi lain. Fitur lokasi pengunjung pada Aktivitas tetap terpisah.

## cPanel dan pemindahan dari versi lama

1. Siapkan staging terpisah, **backup database serta folder logo `config/uploads/` versi lama**. Jangan menimpa instalasi aktif sebelum staging berhasil. Pilih PHP 8.2+ dan aktifkan ekstensi yang diperlukan di cPanel.
2. Upload proyek tanpa `.env` atau vendor lokal. Jalankan `composer install --no-dev --optimize-autoloader` di server atau siapkan dependency sesuai PHP server pada lingkungan build tepercaya. Salin `.env.example` ke `.env`, isi database cPanel (termasuk prefix) dan jalankan `php artisan key:generate`. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` HTTPS, dan `SESSION_SECURE_COOKIE=true`. Jangan bagikan APP_KEY.
3. Arahkan domain/subdomain staging ke folder proyek `public/`; jangan arahkan ke root proyek. Konfigurasi SSO secara privat dan pastikan root proyek serta `storage/` tidak dapat diakses HTTP. Pastikan PHP dapat menulis `storage/` dan `bootstrap/cache/`; jangan gunakan izin 777.
4. Jika memakai database lama, **jangan impor ulang `schema.sql`**. Periksa skema, termasuk `analytics_events.ip_address`; bila kolom belum ada, setelah backup pilih database lalu jalankan `migrations/001_analytics_ip_address.sql`. Salin isi folder logo lama ke `storage/app/private/uploads/`; file logo harus tetap privat dan disajikan melalui aplikasi.
5. Buka halaman publik dan `?page=admin`, lalu uji login, logout, penolakan akses tanpa login, tambah/edit/hapus/urutkan tautan, unggah logo, analytics dan ekspor. `?api=health` hanya memeriksa koneksi, bukan skema. Cek ulang direktori privat dan backup sebelum berpindah dari versi lama.

Jika `config:cache` digunakan, jalankan `php artisan config:clear` setelah mengubah konfigurasi dan perbarui cache sesuai kebutuhan. Nilai config yang di-cache dapat mencakup konfigurasi privat; `bootstrap/cache` tetap harus privat. Dokumen Word lama di `deliverables/` membahas implementasi PHP native/SSO dan **bukan** petunjuk untuk versi Laravel ini.

## Tes

Jalankan `php artisan test` untuk test Laravel yang tersedia. Tes komponen mandiri: `php tests/mysql-config-standalone.php`, `php tests/link-actions-standalone.php`, `php tests/dashboard-data.php`, `php tests/dashboard-chart.php`, dan `php tests/dashboard-xlsx.php`. Untuk UI: `npm ci && npm run test:dashboard-links && npm run test:dashboard-activity` dan `node tests/sso-bridge.js`. Tes Laravel memakai respons SSO simulasi, bukan layanan SSO yang sebenarnya. Uji integrasi end-to-end di staging dengan database dan file logo **khusus pengujian**; jangan jalankan terhadap data produksi.

Analytics mencatat IP dari `REMOTE_ADDR`, bukan header yang diberikan pengguna. Di belakang proxy, atur server hanya memercayai proxy milik Anda dan sesuaikan kebijakan privasi, retensi, dan backup. Ekspor Log Aktivitas dan detail IP dapat menyertakan IP dan tautan koordinat GPS; batasi akses dan penyimpanan file sesuai kebijakan privasi.
