<?php

declare(strict_types=1);

/** Mengambil informasi perangkat dari user agent pengunjung. */
function parse_agent(string $userAgent): array
{
    if (preg_match('/ipad|tablet/i', $userAgent)) {
        $device = 'Tablet';
    } elseif (preg_match('/iphone|android|mobile|windows phone/i', $userAgent)) {
        $device = 'Mobile';
    } else {
        $device = 'Desktop';
    }

    $browserPatterns = [
        'Edge' => '/edg\//i',
        'Opera' => '/opr\/|opera/i',
        'Firefox' => '/firefox\//i',
        'Chrome' => '/chrome\/|crios\//i',
        'Safari' => '/safari\//i',
    ];
    $osPatterns = [
        'Android' => '/android/i',
        'iOS' => '/iphone|ipad|ipod/i',
        'Windows' => '/windows/i',
        'macOS' => '/mac os|macintosh/i',
        'Linux' => '/linux/i',
    ];

    $browser = 'Lainnya';
    foreach ($browserPatterns as $name => $pattern) {
        if (preg_match($pattern, $userAgent)) {
            $browser = $name;
            break;
        }
    }

    $os = 'Lainnya';
    foreach ($osPatterns as $name => $pattern) {
        if (preg_match($pattern, $userAgent)) {
            $os = $name;
            break;
        }
    }

    return [$device, $browser, $os];
}

function clean($value, int $maxLength): ?string
{
    if (!is_string($value) || trim($value) === '') {
        return null;
    }

    return substr(trim($value), 0, $maxLength);
}

/** IP disediakan server web, bukan dari input atau header yang dikirim pengunjung. */
function analytics_client_ip($address): ?string
{
    return is_string($address) && filter_var($address, FILTER_VALIDATE_IP) !== false ? $address : null;
}
