<?php

declare(strict_types=1);

/** Data laporan mengikuti tab dan tingkat detail yang dipilih, bukan filter pencarian di browser. */
function dashboard_export_report(string $tab, array $data, callable $country): array
{
    $rows = [];
    if ($tab === 'links') {
        foreach ($data['allLinks'] as $index => $link) {
            $rows[] = [$link['title'], $link['url'], $index + 1, boolval_db($link['is_active']) ? 'Aktif' : 'Nonaktif', boolval_db($link['featured']) ? 'Ya' : 'Tidak'];
        }
        return ['name' => 'tautan', 'headers' => ['Nama Tautan', 'URL Tujuan', 'Urutan', 'Status', 'Unggulan'], 'rows' => $rows];
    }
    if ($tab === 'activity-log') {
        foreach ($data['events'] as $event) {
            $rows[] = [dashboard_wib($event['created_at'] ?? null, 'd M Y H:i'), dashboard_event_type_label($event['event_type'] ?? null), dashboard_event_label($event, 'Halaman publik'), ($event['device'] ?? '') ?: '—', ($event['ip_address'] ?? '') ?: '—', $country($event['ip_address'] ?? null) ?? '—', dashboard_location_maps_url($event['latitude'] ?? null, $event['longitude'] ?? null) ?? '—'];
        }
        return ['name' => 'log-aktivitas', 'headers' => ['Waktu (WIB)', 'Aktivitas', 'Label', 'Perangkat', 'Alamat IP', 'Negara', 'Alamat (Google Maps)'], 'rows' => $rows];
    }
    if ($tab === 'activity') {
        $link = $data['selectedLink'] ?? null;
        $ip = $data['selectedIp'] ?? null;
        if ($link && $ip) {
            $countryName = $country($ip['ip']) ?? '—';
            foreach ($ip['events'] as $event) {
                $rows[] = [$link['label'], $ip['ip'], ($event['device'] ?? '') ?: '—', dashboard_wib($event['created_at'] ?? null, 'd M Y H:i:s') ?: 'Waktu tidak tersedia', $countryName, dashboard_location_maps_url($event['latitude'] ?? null, $event['longitude'] ?? null) ?? '—'];
            }
            return ['name' => 'riwayat-klik-ip', 'headers' => ['Nama Tautan', 'Alamat IP', 'Jenis Perangkat', 'Waktu klik (WIB)', 'Negara', 'Alamat (Google Maps)'], 'rows' => $rows];
        }
        if ($link) {
            foreach ($link['ips'] as $item) $rows[] = [$link['label'], $item['ip'], $item['total']];
            return ['name' => 'daftar-ip', 'headers' => ['Nama Tautan', 'Alamat IP', 'Total Klik'], 'rows' => $rows];
        }
        foreach ($data['clicksByLink'] as $item) $rows[] = [$item['label'], ($item['url'] ?? '') ?: '—', $item['total']];
        return ['name' => 'klik-tautan', 'headers' => ['Nama Tautan', 'URL Tujuan', 'Total Klik'], 'rows' => $rows];
    }
    $views = $data['views']; $clicks = $data['clicks'];
    $rows[] = ['Ringkasan', 'Total Kunjungan', $views, ''];
    $rows[] = ['Ringkasan', 'Total Klik', $clicks, ''];
    $rows[] = ['Ringkasan', 'Pengunjung Unik', count($data['visitors']), ''];
    $rows[] = ['Ringkasan', 'Click-through Rate', ($views ? round($clicks / $views * 100, 1) : 0).'%', ''];
    foreach ($data['daily'] as $date => $point) $rows[] = ['Aktivitas Harian (WIB)', $date, $point['views'], $point['clicks']];
    foreach ($data['devices'] as $name => $count) $rows[] = ['Perangkat Pengunjung', $name, $count, ''];
    foreach ($data['performance'] as $item) $rows[] = ['Performa Tautan', $item['title'], $item['count'], $clicks > 0 ? round($item['count'] * 100 / $clicks, 1).'%' : '0%'];
    foreach (array_slice($data['browsers'], 0, 4, true) as $name => $count) $rows[] = ['Browser Teratas', $name, $count, ''];
    foreach (array_slice($data['events'], 0, 4) as $event) $rows[] = ['Aktivitas Terbaru', dashboard_event_label($event, 'Halaman publik'), dashboard_event_type_label($event['event_type'] ?? null), dashboard_wib($event['created_at'] ?? null, 'd M H:i').' WIB'];
    return ['name' => 'ringkasan', 'headers' => ['Bagian', 'Nama / Tanggal', 'Nilai / Kunjungan', 'Detail / Klik'], 'rows' => $rows];
}
