<?php

declare(strict_types=1);
require __DIR__.'/../app/Support/dashboard-data.php';
require __DIR__.'/../app/Support/dashboard-chart.php';
function h(mixed $value): string { return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); }
function public_path(string $path): string { return __DIR__.'/../public/'.$path; }
function uploaded_icon_path(string $name): ?string { return $name === 'uploads/example.png' ? '/tmp/example.png' : null; }
require __DIR__.'/../app/Support/views.php';
function csrf_token(): string { return 'test-token'; }
function app(string $class): object { return new class { public function forIp(mixed $ip): ?string { return $ip === '192.0.2.1' ? 'Negara & Uji' : null; } }; }
function check_ip_view(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
$tab = 'activity'; $days = '7'; $periodLabel = '7 hari terakhir'; $notice = ''; $dbError = false;
$allLinks = []; $daily = []; $devices = []; $browsers = []; $views = 0; $clicks = 0; $visitors = []; $events = [];
foreach (['7', '30', 'all'] as $overviewDays) {
    $tab = 'overview'; $days = $overviewDays; $periodLabel = $days === 'all' ? 'Semua waktu' : $days.' hari terakhir';
    ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $overviewHtml = ob_get_clean();
    check_ip_view(str_contains($overviewHtml, '<h2>Aktivitas Terbaru</h2></div><a class="panel-link" href="?page=admin&amp;tab=activity-log&amp;days='.$overviewDays.'">Lihat semua'), 'Lihat semua harus membuka Log Aktivitas dan mempertahankan periode');
    check_ip_view(str_contains($overviewHtml, 'tab=overview&amp;days='.$overviewDays.'&amp;export=csv'), 'Ekspor ringkasan harus mempertahankan tab dan periode');
}
$tab = 'overview'; $events = [['event_type' => 'social_click', 'target_label' => 'Instagram', 'device' => 'Mobile', 'created_at' => '2026-01-01 00:00:00']];
ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $overviewHtml = ob_get_clean();
check_ip_view(str_contains($overviewHtml, 'Mobile · Klik media sosial') && !str_contains($overviewHtml, 'Mobile · social_click'), 'Aktivitas terbaru harus menampilkan jenis aktivitas bahasa Indonesia');
$events = [];
$tab = 'activity'; $days = '7'; $periodLabel = '7 hari terakhir';
$clicksByLink = dashboard_clicks_by_link([
    ['event_type' => 'link_click', 'link_key' => 'shop', 'target_label' => '<script>alert(1)</script>', 'id' => 17, 'ip_address' => '192.0.2.1', 'created_at' => '2026-01-01 00:00:00', 'device' => 'Mobile', 'latitude' => '-6.2', 'longitude' => '106.8'],
    ['event_type' => 'link_click', 'link_key' => 'shop', 'target_label' => '<script>alert(1)</script>', 'id' => 18, 'ip_address' => '192.0.2.1', 'created_at' => '2026-01-01 00:01:00', 'device' => '<script>device</script>', 'latitude' => '999', 'longitude' => '106.8'],
    ['event_type' => 'link_click', 'link_key' => 'shop', 'target_label' => '<script>alert(1)</script>', 'ip_address' => null],
], [['key' => 'shop', 'title' => '<script>alert(1)</script>', 'url' => 'https://example.test/?a=1&b=2', 'icon' => 'shopee'], ['key' => 'custom', 'title' => 'Tautan kustom', 'url' => 'https://example.test/custom', 'icon' => 'uploads/example.png']], ['instagram' => 'https://example.test/instagram', 'whatsapp-social' => 'https://example.test/whatsapp']);
$linkId = hash('sha256', json_encode(['link_click', 'shop', null]));
$ipId = hash('sha256', inet_pton('192.0.2.1'));
$selectedLink = null; $selectedIp = null;
ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $html = ob_get_clean();
check_ip_view(str_contains($html, 'Klik Tautan per IP') && str_contains($html, 'Lihat IP') && str_contains($html, 'ip-period-badge') && str_contains($html, 'ip-count-badge'), 'Daftar tautan dan ringkasan visual tidak tampil');
check_ip_view(str_contains($html, 'ANALISIS TAUTAN') && !str_contains($html, 'ip-heading-icon'), 'Judul analisis harus tetap tampil tanpa ikon tautan');
check_ip_view(str_contains($html, '<img class="sidebar-logo" src="assets/images/saimed-sidebar-logo.png" alt="Logo SAIMED"') && !str_contains($html, 'class="brand-avatar brand-avatar--compact"'), 'Sidebar harus memakai logo baru tanpa bingkai avatar');
check_ip_view(str_contains($html, '<div class="sidebar-status">SAIMED DIGITAL HUB</div>') && !str_contains($html, 'Semua tautan dan aktivitas<br>di satu tempat.'), 'Footer sidebar harus hanya menampilkan SAIMED DIGITAL HUB');
check_ip_view(str_contains($html, '<th>Nama Tautan</th><th>URL Tujuan</th><th>Total Klik</th><th>Detail</th>'), 'Urutan kolom tautan salah');
check_ip_view(str_contains($html, 'assets/images/icons/shopee.svg') && str_contains($html, 'assets/images/icons/instagram.svg') && str_contains($html, 'assets/images/icons/whatsapp.svg') && str_contains($html, '?api=icon&amp;file=uploads%2Fexample.png'), 'Logo tautan dan sosial harus menggunakan ikon yang dikonfigurasi');
check_ip_view(str_contains($html, 'https://example.test/?a=1&amp;b=2') && str_contains($html, 'https://example.test/instagram') && str_contains($html, 'https://example.test/whatsapp'), 'URL tujuan harus tampil dan di-escape');
check_ip_view(str_contains($html, 'data-order="3"') && str_contains($html, 'aria-label="Lihat IP untuk &lt;script&gt;'), 'Urutan angka atau label aksesibel tautan salah');
check_ip_view(str_contains($html, '&lt;script&gt;alert(1)&lt;/script&gt;') && !str_contains($html, '<script>alert(1)</script>'), 'Label harus di-escape');
check_ip_view(str_contains($html, 'days=7&amp;click_link='.$linkId) && !str_contains($html, '<h2>Log Aktivitas Pengunjung</h2>') && str_contains($html, 'tab=activity-log&amp;days=7'), 'Analisis dan sidebar log harus terpisah');
check_ip_view(str_contains($html, 'ip-steps') && str_contains($html, 'aria-current="step"') && str_contains($html, 'Daftar IP') && str_contains($html, 'Riwayat klik'), 'Tahapan navigasi harus tampil');
$selectedLink = $clicksByLink[$linkId];
ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $html = ob_get_clean();
check_ip_view(str_contains($html, '192.0.2.1') && str_contains($html, 'Detail IP') && str_contains($html, '1 klik tanpa IP valid'), 'Daftar IP atau peringatan tidak tampil');
check_ip_view(str_contains($html, '<span class="ip-context-icon" aria-hidden="true"><span class="platform-icon icon-shopee" aria-hidden="true"><img src="assets/images/icons/shopee.svg"') && str_contains($html, 'TAUTAN DIPILIH') && str_contains($html, 'aria-label="Detail IP 192.0.2.1"') && str_contains($html, 'data-order="2"'), 'Ikon atau konteks daftar IP salah');
check_ip_view(str_contains($html, 'click_ip='.$ipId) && str_contains($html, 'href="?page=admin&amp;tab=activity&amp;days=7#ip-click-title"'), 'Navigasi detail IP atau kembali ke tautan tidak tampil');
check_ip_view(str_contains($html, 'tab=activity&amp;days=7&amp;click_link='.$linkId.'&amp;export=csv'), 'Ekspor daftar IP harus mempertahankan tautan yang dipilih');
check_ip_view(str_contains($html, 'name="click_link" value="'.$linkId.'"') && !str_contains($html, 'name="click_ip"') && str_contains($html, 'href="?page=admin&amp;tab=activity&amp;days=7&amp;click_link='.$linkId.'">Perbarui'), 'Filter dan Perbarui daftar IP harus mempertahankan tautan');
$originalSelectedLink = $selectedLink;
foreach (['tokopedia' => 'assets/images/icons/tokopedia.svg', 'uploads/example.png' => '?api=icon&amp;file=uploads%2Fexample.png', 'icon-tidak-valid' => 'assets/images/icons/link.svg'] as $iconName => $iconPath) {
    $selectedLink['icon'] = $iconName;
    ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $iconHtml = ob_get_clean();
    $start = strpos($iconHtml, '<span class="ip-context-icon"');
    $end = strpos($iconHtml, '<div class="ip-context-copy">', $start);
    check_ip_view($start !== false && $end !== false && str_contains(substr($iconHtml, $start, $end - $start), $iconPath), 'Ikon daftar IP tidak sesuai tautan atau fallback');
}
$selectedLink = $originalSelectedLink;

$selectedIp = $selectedLink['ips'][$ipId];
ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $html = ob_get_clean();
check_ip_view(str_contains($html, 'tab=activity&amp;days=7&amp;click_link='.$linkId.'&amp;click_ip='.$ipId.'&amp;export=xlsx'), 'Ekspor riwayat harus mempertahankan tautan dan IP');
check_ip_view(str_contains($html, 'name="click_link" value="'.$linkId.'"') && str_contains($html, 'name="click_ip" value="'.$ipId.'"') && str_contains($html, 'href="?page=admin&amp;tab=activity&amp;days=7&amp;click_link='.$linkId.'&amp;click_ip='.$ipId.'">Perbarui'), 'Filter dan Perbarui riwayat harus mempertahankan tautan dan IP');
check_ip_view(str_contains($html, '<div class="ip-context-identity">') && str_contains($html, '<span class="ip-context-icon" aria-hidden="true"><span class="platform-icon icon-shopee" aria-hidden="true"><img src="assets/images/icons/shopee.svg"') && str_contains($html, 'RIWAYAT UNTUK IP') && str_contains($html, '<strong class="ip-context-name">192.0.2.1</strong>') && str_contains($html, 'Tautan: &lt;script&gt;alert(1)&lt;/script&gt;'), 'Ikon dekoratif dan informasi riwayat IP harus tampil bersama');
check_ip_view(str_contains($html, 'Total klik IP') && str_contains($html, '<strong>2</strong>') && str_contains($html, '01 Jan 2026 07:00:00') && str_contains($html, '01 Jan 2026 07:01:00'), 'Riwayat klik IP tidak lengkap');
check_ip_view(str_contains($html, '<th>Jenis Perangkat</th><th>Waktu klik (WIB)</th><th>Negara</th><th>Alamat</th>'), 'Kolom riwayat tidak lengkap atau urutannya salah');
check_ip_view(str_contains($html, '<td>Mobile</td>') && str_contains($html, 'Negara &amp; Uji') && str_contains($html, '&lt;script&gt;device&lt;/script&gt;') && !str_contains($html, '<script>device</script>'), 'Perangkat dan negara harus di-escape');
check_ip_view(str_contains($html, 'https://www.google.com/maps/search/?api=1&amp;query=-6.2000000%2C106.8000000') && str_contains($html, 'rel="noopener noreferrer"'), 'Tautan Maps untuk event berkoordinat tidak valid');
check_ip_view(substr_count($html, 'Lihat di Google Maps ↗') === 1 && str_contains($html, '<td>—</td>'), 'Koordinat tidak valid harus menghasilkan tanda —');
check_ip_view(str_contains($html, 'Daftar tautan') && str_contains($html, 'Daftar IP') && str_contains($html, 'click_link='.$linkId) && str_contains($html, 'aria-current="step"'), 'Navigasi kembali harus ada');
// Ikon riwayat menggunakan metadata yang sama dengan daftar tautan, termasuk upload dan fallback.
$originalSelectedLink = $selectedLink;
foreach (['tokopedia' => 'assets/images/icons/tokopedia.svg', 'uploads/example.png' => '?api=icon&amp;file=uploads%2Fexample.png', 'icon-tidak-valid' => 'assets/images/icons/link.svg'] as $iconName => $iconPath) {
    $selectedLink['icon'] = $iconName;
    ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $iconHtml = ob_get_clean();
    $start = strpos($iconHtml, '<span class="ip-context-icon"');
    $end = strpos($iconHtml, '<div class="ip-context-copy">', $start);
    check_ip_view($start !== false && $end !== false && str_contains(substr($iconHtml, $start, $end - $start), $iconPath), 'Ikon riwayat tidak sesuai metadata tautan atau fallback');
}
$selectedLink = $originalSelectedLink;

$selection = dashboard_click_selection($clicksByLink, $linkId, str_repeat('f', 64));
$selectedLink = $selection['link']; $selectedIp = $selection['ip']; $selectionNotice = $selection['notice'];
ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $html = ob_get_clean();
check_ip_view(str_contains($html, 'IP yang dipilih tidak memiliki klik pada periode ini') && str_contains($html, 'Daftar alamat IP') && !str_contains($html, 'name="click_ip"'), 'IP yang tidak tersedia harus kembali ke daftar IP dengan pemberitahuan');
$selection = dashboard_click_selection($clicksByLink, str_repeat('f', 64), $ipId);
$selectedLink = $selection['link']; $selectedIp = $selection['ip']; $selectionNotice = $selection['notice'];
ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $html = ob_get_clean();
check_ip_view(str_contains($html, 'Tautan yang dipilih tidak tersedia pada periode ini') && !str_contains($html, 'name="click_link"') && !str_contains($html, 'name="click_ip"'), 'Tautan yang tidak tersedia harus kembali ke daftar tautan dengan pemberitahuan');
$selectedLink = $clicksByLink[$linkId]; $selectionNotice = null;
$selectedIp = ['ip' => '127.0.0.1', 'total' => 1, 'events' => [['created_at' => null, 'device' => null, 'latitude' => null, 'longitude' => null]]];
ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $html = ob_get_clean();
check_ip_view(str_contains($html, 'Waktu tidak tersedia') && substr_count($html, '<td>—</td>') >= 3 && !str_contains($html, 'Lihat di Google Maps ↗'), 'Perangkat, negara dan lokasi yang tidak tersedia harus tampil sebagai tanda —');
$selectedLink = $clicksByLink[hash('sha256', json_encode(['social_click', 'instagram', null]))]; $selectedIp = null;
ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $html = ob_get_clean();
check_ip_view(str_contains($html, 'Belum ada klik dengan alamat IP untuk tautan ini') && str_contains($html, 'icon-instagram'), 'Tampilan tautan kosong atau ikonnya salah');
$tab = 'activity-log'; $days = '30'; $periodLabel = '30 hari terakhir';
$events = [];
for ($i = 1; $i <= 51; $i++) {
    $events[] = ['id' => $i, 'event_type' => 'link_click', 'target_label' => 'Aktivitas '.$i,
        'device' => 'Mobile', 'ip_address' => '192.0.2.1', 'latitude' => null, 'longitude' => null, 'created_at' => '2026-01-01 00:00:00'];
}
$events[0]['event_type'] = 'view';
$events[1]['event_type'] = 'social_click';
$events[2]['event_type'] = 'link_action';
$events[3]['event_type'] = 'location_shared';
$events[4]['event_type'] = '<script>unknown</script>';
ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $html = ob_get_clean();
check_ip_view(str_contains($html, '<h2>Log Aktivitas Pengunjung</h2>') && str_contains($html, 'id="activity-table"') && !str_contains($html, 'id="ip-click-table"'), 'Tab log harus terpisah dari analisis klik');
foreach (['Kunjungan halaman', 'Klik tautan', 'Klik media sosial', 'Tindakan tautan', 'Berbagi lokasi'] as $label) check_ip_view(str_contains($html, '<td>'.$label.'</td>'), 'Jenis aktivitas log belum diterjemahkan');
check_ip_view(str_contains($html, '<td>&lt;script&gt;unknown&lt;/script&gt;</td>') && !str_contains($html, '<td><script>unknown</script></td>'), 'Jenis tidak dikenal harus aman dan tidak hilang');
check_ip_view(str_contains($html, 'Aktivitas 50') && str_contains($html, 'Aktivitas 51') && str_contains($html, 'Negara &amp; Uji') && str_contains($html, 'Seluruh aktivitas'), 'Log harus menampilkan seluruh event dan negara');
check_ip_view(str_contains($html, 'tab=activity-log&amp;days=30') && str_contains($html, 'name="tab" value="activity-log"') && str_contains($html, '30 hari terakhir'), 'Pilihan periode dan tab log harus tetap');
check_ip_view(str_contains($html, 'tab=activity-log&amp;days=30&amp;export=csv') && !str_contains($html, 'maksimal 50 aktivitas terbaru'), 'Ekspor log harus mempertahankan tab dan periode tanpa batas 50 event');
check_ip_view(str_contains($html, 'dataTables.dataTables.min.css') && str_contains($html, 'assets/js/dashboard-activity.js') && str_contains($html, 'dataTables.min.js'), 'Aset DataTables tab log tidak lengkap');
// Gagal membaca analytics tidak boleh terlihat sebagai data kosong atau data parsial.
foreach ([[], [['id' => 99, 'event_type' => 'link_click', 'target_label' => 'EVENT PARSIAL', 'device' => 'Mobile', 'ip_address' => '192.0.2.1', 'created_at' => '2026-01-01 00:00:00']]] as $failedEvents) {
    $events = $failedEvents; $dbError = true; $views = 42; $clicks = 17;
    foreach (['overview', 'activity', 'activity-log'] as $errorTab) {
        $tab = $errorTab;
        ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $errorHtml = ob_get_clean();
        check_ip_view(str_contains($errorHtml, 'Data analytics tidak dapat dimuat') && str_contains($errorHtml, 'role="alert"') && str_contains($errorHtml, '>Perbarui</a>'), 'Kesalahan analytics dan tombol Perbarui harus tampil');
        check_ip_view(!str_contains($errorHtml, 'Belum ada aktivitas') && !str_contains($errorHtml, 'EVENT PARSIAL'), 'Data kosong atau parsial tidak boleh disajikan saat gagal');
        if ($errorTab === 'overview') check_ip_view(!str_contains($errorHtml, 'class="kpis"') && !str_contains($errorHtml, 'chart-panel') && !str_contains($errorHtml, 'performance-panel'), 'Ringkasan tidak boleh menampilkan angka dan grafik saat gagal');
        if ($errorTab === 'activity') check_ip_view(!str_contains($errorHtml, 'id="ip-click-table"') && !str_contains($errorHtml, 'Belum ada tautan untuk ditampilkan'), 'Analisis klik tidak boleh terlihat kosong saat gagal');
        if ($errorTab === 'activity-log') check_ip_view(!str_contains($errorHtml, 'id="activity-table"'), 'Tabel log tidak boleh tampil saat gagal');
    }
}
$dbError = false; $events = []; $views = 0; $clicks = 0;
foreach (['overview', 'activity-log'] as $emptyTab) {
    $tab = $emptyTab;
    ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $emptyHtml = ob_get_clean();
    check_ip_view(str_contains($emptyHtml, 'Belum ada aktivitas.') && !str_contains($emptyHtml, 'Data analytics tidak dapat dimuat'), 'Data yang benar-benar kosong tetap harus ditampilkan sebagai kosong');
}
require_once __DIR__.'/../app/Support/link-order.php';
$tab = 'links'; $dbError = true; $allLinks = [];
ob_start(); require __DIR__.'/../resources/views/admin-dashboard.php'; $linksHtml = ob_get_clean();
check_ip_view(str_contains($linksHtml, 'Data analytics tidak dapat dimuat') && str_contains($linksHtml, 'id="links-table"') && str_contains($linksHtml, 'Tambah Tautan'), 'Kelola Tautan harus tetap tersedia saat analytics gagal');
echo "Tes tampilan bertingkat klik tautan dan IP berhasil.\n";
