<?php

declare(strict_types=1);

/** Periode memakai hari kalender WIB; parameter SQL tetap dalam UTC. */
function dashboard_period($value, ?int $now = null): array
{
    $value = is_scalar($value) ? (string) $value : '';
    $days = in_array($value, ['7', '14', '30', '90', 'all'], true) ? $value : '7';
    $wib = new DateTimeZone('Asia/Jakarta');
    $utc = new DateTimeZone('UTC');
    $today = (new DateTimeImmutable('@' . ($now ?? time())))->setTimezone($wib)->setTime(0, 0);
    $start = $days === 'all' ? null : $today->modify('-' . ((int) $days - 1) . ' days');
    return [
        'days' => $days,
        'today' => $today->format('Y-m-d'),
        'start' => $start ? $start->setTimezone($utc)->format('Y-m-d H:i:s') : null,
        'previous_start' => $start ? $start->modify('-' . (int) $days . ' days')->setTimezone($utc)->format('Y-m-d H:i:s') : null,
        'end' => $today->modify('+1 day')->setTimezone($utc)->format('Y-m-d H:i:s'),
    ];
}

/** Waktu DATETIME analytics tersimpan dalam UTC, tampilkan dalam WIB. */
function dashboard_wib($value, string $format): string
{
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/D', $value)) return '';
    $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, new DateTimeZone('UTC'));
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date || ($errors && ($errors['warning_count'] || $errors['error_count']))) return '';
    return $date->setTimezone(new DateTimeZone('Asia/Jakarta'))->format($format);
}

/** Daftar tanggal grafik berdasarkan kalender WIB, termasuk hari tanpa aktivitas. */
function dashboard_daily_dates(int $days, string $today): array
{
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $today, new DateTimeZone('Asia/Jakarta'));
    if (!$date || $days < 1) return [];
    $dates = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $dates[] = $date->modify('-' . $i . ' days')->format('Y-m-d');
    }
    return $dates;
}

function dashboard_trend(int $current, int $previous): string
{
    if ($previous === 0) return '— vs periode sebelumnya';
    $change = ($current - $previous) / $previous * 100;
    return ($change > 0 ? '+' : '') . number_format($change, 1, ',', '.') . '% vs periode sebelumnya';
}

/** Label tampilan tanpa mengubah data analytics yang tersimpan. */
function dashboard_event_label(array $event, string $fallback = ''): string
{
    if (($event['event_type'] ?? '') === 'view') return 'Landing Page';
    return (string) ($event['target_label'] ?? $fallback);
}

/** Terjemahkan jenis aktivitas untuk tampilan dan ekspor, tanpa mengubah data tersimpan. */
function dashboard_event_type_label(mixed $type): string
{
    if (!is_string($type) || trim($type) === '') return '—';
    return match ($type) {
        'view' => 'Kunjungan halaman',
        'link_click' => 'Klik tautan',
        'social_click' => 'Klik media sosial',
        'link_action' => 'Tindakan tautan',
        'location_shared' => 'Berbagi lokasi',
        default => $type,
    };
}

/** Ringkas klik berdasarkan tautan, lalu IP; data sudah dibatasi periode oleh pemanggil. */
function dashboard_clicks_by_link(array $events, array $links, array $socialUrls = []): array
{
    $groups = [];
    $addLink = static function (string $type, string $key, string $label, string $icon = 'link', string $url = '') use (&$groups): string {
        // Kunci dan jenis event membedakan tautan resmi dari tombol sosial.
        $id = hash('sha256', json_encode([$type, $key !== '' ? $key : null, $key === '' ? $label : null], JSON_INVALID_UTF8_SUBSTITUTE));
        if (!isset($groups[$id])) $groups[$id] = ['id' => $id, 'label' => $label !== '' ? $label : ($key !== '' ? $key : 'Tautan tidak diketahui'), 'icon' => $icon, 'url' => $url, 'total' => 0, 'missing_ip_clicks' => 0, 'ips' => []];
        return $id;
    };
    foreach ($links as $link) {
        $key = (string) ($link['key'] ?? '');
        if ($key !== '') $addLink('link_click', $key, trim((string) ($link['title'] ?? '')), (string) ($link['icon'] ?? 'link'), (string) ($link['url'] ?? ''));
    }
    $addLink('social_click', 'instagram', 'Instagram Profil', 'instagram', (string) ($socialUrls['instagram'] ?? ''));
    $addLink('social_click', 'whatsapp-social', 'WhatsApp Profil', 'whatsapp', (string) ($socialUrls['whatsapp-social'] ?? ''));
    foreach ($events as $event) {
        $type = $event['event_type'] ?? '';
        if (!in_array($type, ['link_click', 'social_click'], true) || !empty($event['is_demo'])) continue;
        $key = (string) ($event['link_key'] ?? '');
        $id = $addLink($type, $key, trim((string) ($event['target_label'] ?? '')));
        $groups[$id]['total']++;
        $ip = $event['ip_address'] ?? null;
        if (!is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP) === false || ($packed = inet_pton($ip)) === false) {
            $groups[$id]['missing_ip_clicks']++;
            continue;
        }
        $ipId = hash('sha256', $packed);
        if (!isset($groups[$id]['ips'][$ipId])) $groups[$id]['ips'][$ipId] = ['id' => $ipId, 'ip' => inet_ntop($packed), 'total' => 0, 'events' => []];
        $groups[$id]['ips'][$ipId]['total']++;
        $groups[$id]['ips'][$ipId]['events'][] = [
            'id' => $event['id'] ?? null,
            'created_at' => $event['created_at'] ?? null,
            'device' => $event['device'] ?? null,
            'latitude' => $event['latitude'] ?? null,
            'longitude' => $event['longitude'] ?? null,
        ];
    }
    foreach ($groups as &$group) {
        uasort($group['ips'], static fn(array $a, array $b): int => ($b['total'] <=> $a['total']) ?: strcmp($a['ip'], $b['ip']));
    }
    unset($group);
    uasort($groups, static fn(array $a, array $b): int => ($b['total'] <=> $a['total']) ?: strcmp($a['label'], $b['label']));
    return $groups;
}

/** Resolve only validated identifiers against the current period; explain unavailable selections. */
function dashboard_click_selection(array $groups, mixed $linkId, mixed $ipId): array
{
    $validLink = is_string($linkId) && preg_match('/^[a-f0-9]{64}$/D', $linkId) === 1;
    $validIp = is_string($ipId) && preg_match('/^[a-f0-9]{64}$/D', $ipId) === 1;
    $link = $validLink ? ($groups[$linkId] ?? null) : null;
    $ip = $link && $validIp ? ($link['ips'][$ipId] ?? null) : null;
    $notice = null;
    if ($validLink && !$link) $notice = 'Tautan yang dipilih tidak tersedia pada periode ini. Menampilkan daftar tautan.';
    elseif ($link && $validIp && !$ip) $notice = 'IP yang dipilih tidak memiliki klik pada periode ini. Menampilkan daftar IP untuk tautan tersebut.';
    return ['link' => $link, 'ip' => $ip, 'notice' => $notice];
}

/** Lindungi nilai dari eksekusi formula saat CSV dibuka di spreadsheet. */
function dashboard_csv_cell($value): string
{
    $text = (string) ($value ?? '');
    return preg_match('/^[\x00-\x20]*[=+@\-]/', $text) || preg_match('/^[\t\r\n]/', $text) ? "'" . $text : $text;
}

function dashboard_csv_row(array $event): array
{
    $row = [
        dashboard_wib($event['created_at'] ?? null, 'Y-m-d H:i:s'), dashboard_event_type_label($event['event_type'] ?? null),
        dashboard_event_label($event), $event['device'] ?? '',
    ];
    return array_map('dashboard_csv_cell', $row);
}

/** URL hanya dibentuk dari koordinat valid yang tersimpan, bukan dari alamat IP. */
function dashboard_location_maps_url(mixed $latitude, mixed $longitude): ?string
{
    if (!is_numeric($latitude) || !is_numeric($longitude)) return null;
    $lat = (float) $latitude;
    $lng = (float) $longitude;
    if (!is_finite($lat) || !is_finite($lng) || abs($lat) > 90 || abs($lng) > 180) return null;
    return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode(sprintf('%.7F,%.7F', $lat, $lng));
}
