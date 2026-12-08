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

/** Ringkas klik tautan dan media sosial dari seluruh event dalam periode yang dipilih. */
function dashboard_clicks_by_ip(array $events): array
{
    $groups = [];
    $missingIpClicks = 0;
    foreach ($events as $event) {
        $type = $event['event_type'] ?? '';
        if (!in_array($type, ['link_click', 'social_click'], true) || !empty($event['is_demo'])) continue;
        $ip = $event['ip_address'] ?? null;
        if (!is_string($ip) || filter_var($ip, FILTER_VALIDATE_IP) === false || ($packed = inet_pton($ip)) === false) {
            $missingIpClicks++;
            continue;
        }
        $ipKey = bin2hex($packed);
        if (!isset($groups[$ipKey])) $groups[$ipKey] = ['ip' => inet_ntop($packed), 'total' => 0, 'links' => []];
        $groups[$ipKey]['total']++;
        $key = (string) ($event['link_key'] ?? '');
        $label = trim((string) ($event['target_label'] ?? ''));
        // Pisahkan klik sosial dari tautan biasa meskipun kuncinya sama.
        $linkKey = json_encode([$type, $key !== '' ? $key : null, $key === '' ? $label : null], JSON_INVALID_UTF8_SUBSTITUTE);
        if (!isset($groups[$ipKey]['links'][$linkKey])) {
            $groups[$ipKey]['links'][$linkKey] = ['label' => $label !== '' ? $label : ($key !== '' ? $key : 'Tautan tidak diketahui'), 'count' => 0];
        }
        $groups[$ipKey]['links'][$linkKey]['count']++;
    }
    foreach ($groups as &$group) {
        $group['links'] = array_values($group['links']);
        usort($group['links'], static fn(array $a, array $b): int => ($b['count'] <=> $a['count']) ?: strcmp($a['label'], $b['label']));
    }
    unset($group);
    $groups = array_values($groups);
    usort($groups, static fn(array $a, array $b): int => ($b['total'] <=> $a['total']) ?: strcmp($a['ip'], $b['ip']));
    return ['groups' => $groups, 'missing_ip_clicks' => $missingIpClicks];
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
        dashboard_wib($event['created_at'] ?? null, 'Y-m-d H:i:s'), $event['event_type'] ?? '',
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
