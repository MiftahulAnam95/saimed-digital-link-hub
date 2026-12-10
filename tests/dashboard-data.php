<?php

declare(strict_types=1);

require __DIR__ . '/../app/Support/dashboard-data.php';
function expect_data(bool $ok, string $message): void { if (!$ok) throw new RuntimeException($message); }
$now = strtotime('2026-01-31 12:30:00 UTC');
$p = dashboard_period('7', $now);
expect_data($p['start'] === '2026-01-24 17:00:00' && $p['end'] === '2026-01-31 17:00:00', 'Batas periode WIB dalam UTC salah');
expect_data($p['previous_start'] === '2026-01-17 17:00:00', 'Periode sebelumnya salah');
$beforeMidnight = dashboard_period('7', strtotime('2025-12-31 16:59:59 UTC'));
$afterMidnight = dashboard_period('7', strtotime('2025-12-31 17:00:00 UTC'));
expect_data($beforeMidnight['today'] === '2025-12-31' && $beforeMidnight['end'] === '2025-12-31 17:00:00', 'Menjelang tengah malam WIB salah');
expect_data($afterMidnight['today'] === '2026-01-01' && $afterMidnight['end'] === '2026-01-01 17:00:00', 'Pergantian tahun WIB salah');
expect_data(dashboard_wib('2025-12-31 16:59:59', 'Y-m-d H:i:s') === '2025-12-31 23:59:59', 'Konversi sebelum tengah malam salah');
expect_data(dashboard_wib('2025-12-31 17:00:00', 'Y-m-d H:i:s') === '2026-01-01 00:00:00', 'Konversi melewati tahun salah');
expect_data(dashboard_wib('2026-02-30 00:00:00', 'Y-m-d H:i:s') === '' && dashboard_wib("invalid\0", 'Y-m-d') === '', 'Waktu tidak valid harus ditangani');
expect_data(dashboard_daily_dates(3, '2026-01-01') === ['2025-12-30', '2025-12-31', '2026-01-01'], 'Tanggal grafik WIB salah');
expect_data(dashboard_period('90', $now)['days'] === '90', 'Periode 90 hari tidak tersedia');
expect_data(dashboard_period('all', $now)['start'] === null && dashboard_period('all', $now)['previous_start'] === null, 'Semua waktu harus tanpa batas awal');
expect_data(dashboard_period(['all'], $now)['days'] === '7', 'Periode tidak valid harus ditolak');
expect_data(dashboard_trend(20, 10) === '+100,0% vs periode sebelumnya', 'Tren positif salah');
expect_data(dashboard_trend(5, 10) === '-50,0% vs periode sebelumnya', 'Tren negatif salah');
expect_data(dashboard_trend(0, 0) === '— vs periode sebelumnya', 'Pembagi nol harus ditangani');
foreach (['=1+1', '+SUM(A1)', '-1+2', '@cmd', "  =cmd", "\t@cmd", "\rtext"] as $value) {
    expect_data(str_starts_with(dashboard_csv_cell($value), "'"), 'Formula spreadsheet harus dinetralkan');
}
expect_data(dashboard_csv_cell('Biasa') === 'Biasa', 'Teks biasa harus tetap');
foreach ([null, '', 'Label lama'] as $label) {
    $view = ['event_type' => 'view', 'target_label' => $label];
    expect_data(dashboard_event_label($view) === 'Landing Page', 'Aktivitas view harus berlabel Landing Page');
    expect_data(dashboard_csv_row($view)[2] === 'Landing Page', 'CSV harus menampilkan Landing Page');
}
expect_data(dashboard_event_label(['event_type' => 'social_click', 'target_label' => 'Instagram']) === 'Instagram', 'Label klik harus tetap');
expect_data(dashboard_event_label(['event_type' => 'link_click']) === '' && dashboard_event_label(['event_type' => 'link_click'], 'Halaman publik') === 'Halaman publik', 'Fallback non-view harus tetap');
foreach (['view' => 'Kunjungan halaman', 'link_click' => 'Klik tautan', 'social_click' => 'Klik media sosial', 'link_action' => 'Tindakan tautan', 'location_shared' => 'Berbagi lokasi'] as $type => $label) {
    expect_data(dashboard_event_type_label($type) === $label, 'Jenis aktivitas harus diterjemahkan');
}
expect_data(dashboard_event_type_label('kode_lama') === 'kode_lama' && dashboard_event_type_label(null) === '—', 'Jenis tidak dikenal atau kosong tidak boleh hilang');
expect_data(dashboard_csv_row(['event_type' => '=cmd'])[1] === "'=cmd", 'Jenis event tidak dikenal harus aman pada CSV');
$row = dashboard_csv_row(['created_at' => '2026-01-01 00:00:00', 'event_type' => 'link_click', 'target_label' => '=cmd', 'device' => 'Mobile', 'visitor_id' => 'secret']);
expect_data($row === ['2026-01-01 07:00:00', 'Klik tautan', "'=cmd", 'Mobile'], 'Kolom ekspor salah atau membocorkan ID');
$events = [
    ['id' => 123, 'event_type' => 'link_click', 'ip_address' => '2001:db8::1', 'link_key' => 'shop', 'target_label' => 'Toko lama', 'created_at' => '2026-01-02 00:00:00', 'device' => 'Mobile', 'latitude' => '-6.2000000', 'longitude' => '106.8000000'],
    ['event_type' => 'link_click', 'ip_address' => '2001:0db8:0:0:0:0:0:1', 'link_key' => 'shop', 'target_label' => 'Toko lebih lama', 'created_at' => '2026-01-01 00:00:00'],
    ['event_type' => 'link_click', 'ip_address' => null, 'link_key' => 'shop'],
    ['event_type' => 'social_click', 'ip_address' => '2001:db8::1', 'link_key' => 'shop', 'target_label' => 'Media sosial'],
    ['event_type' => 'social_click', 'ip_address' => '192.0.2.1', 'link_key' => 'instagram', 'target_label' => 'Instagram'],
    ['event_type' => 'view', 'ip_address' => '192.0.2.1'],
    ['event_type' => 'link_action', 'ip_address' => '192.0.2.1'],
    ['event_type' => 'link_click', 'ip_address' => '192.0.2.1', 'link_key' => 'shop', 'is_demo' => 1],
];
$groups = dashboard_clicks_by_link($events, [['key' => 'shop', 'title' => 'Toko', 'icon' => 'shopee', 'url' => 'https://example.test/shop'], ['key' => 'empty', 'title' => 'Belum diklik']], ['instagram' => 'https://example.test/ig', 'whatsapp-social' => 'https://example.test/wa']);
$shopId = hash('sha256', json_encode(['link_click', 'shop', null]));
$socialId = hash('sha256', json_encode(['social_click', 'shop', null]));
$ipId = hash('sha256', inet_pton('2001:db8::1'));
expect_data($groups[$shopId]['label'] === 'Toko' && $groups[$shopId]['total'] === 3 && $groups[$shopId]['missing_ip_clicks'] === 1, 'Total tautan atau IP kosong salah');
expect_data(count($groups[$shopId]['ips']) === 1 && $groups[$shopId]['ips'][$ipId]['total'] === 2, 'IP setara harus dikelompokkan');
$history = $groups[$shopId]['ips'][$ipId]['events'];
expect_data(count($history) === 2 && $history[0] === ['id' => 123, 'created_at' => '2026-01-02 00:00:00', 'device' => 'Mobile', 'latitude' => '-6.2000000', 'longitude' => '106.8000000'], 'Detail klik harus berasal dari event yang sama');
expect_data($history[1] === ['id' => null, 'created_at' => '2026-01-01 00:00:00', 'device' => null, 'latitude' => null, 'longitude' => null], 'Event lama tanpa perangkat atau koordinat harus tetap tersedia');
expect_data($groups[$socialId]['total'] === 1, 'Tautan sosial dengan kunci sama harus terpisah');
expect_data($groups[$shopId]['url'] === 'https://example.test/shop' && $groups[$shopId]['icon'] === 'shopee', 'Metadata tautan terkini salah');
expect_data($groups[$socialId]['url'] === '' && $groups[$socialId]['icon'] === 'link', 'Event historis tanpa metadata harus fallback');
$instagramId = hash('sha256', json_encode(['social_click', 'instagram', null]));
expect_data($groups[$instagramId]['url'] === 'https://example.test/ig' && $groups[$instagramId]['icon'] === 'instagram', 'Metadata sosial salah');
$emptyId = hash('sha256', json_encode(['link_click', 'empty', null]));
expect_data($groups[$emptyId]['total'] === 0 && $groups[$emptyId]['ips'] === [], 'Tautan tanpa klik tetap tampil');
expect_data(count(dashboard_clicks_by_link([], [])) === 2, 'Sosial bawaan harus tetap tampil');
$selection = dashboard_click_selection($groups, $shopId, $ipId);
expect_data($selection['link']['id'] === $shopId && $selection['ip']['id'] === $ipId && $selection['notice'] === null, 'Tautan dan IP tersedia harus tetap dipilih');
$selection = dashboard_click_selection($groups, $emptyId, $ipId);
expect_data($selection['link']['id'] === $emptyId && $selection['ip'] === null && str_contains($selection['notice'], 'IP yang dipilih'), 'IP tanpa klik harus kembali ke daftar IP dan diberi penjelasan');
$selection = dashboard_click_selection($groups, str_repeat('f', 64), $ipId);
expect_data($selection['link'] === null && $selection['ip'] === null && str_contains($selection['notice'], 'Tautan yang dipilih'), 'Tautan yang tidak tersedia harus kembali ke daftar tautan');
$selection = dashboard_click_selection($groups, ['invalid'], '<script>');
expect_data($selection['link'] === null && $selection['ip'] === null && $selection['notice'] === null, 'Parameter tidak valid harus diabaikan');
echo "Tes data dashboard berhasil.\n";
