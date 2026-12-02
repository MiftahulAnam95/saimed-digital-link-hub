<?php

declare(strict_types=1);

namespace App\Services;

use Illuminate\Contracts\Session\Session;

/** Penanda navigasi sekali pakai; bukan bukti login atau otorisasi. */
final class SsoLoginIntent
{
    private const KEY = 'sso_admin_return_started';
    private const LIFETIME = 600;

    public static function begin(Session $session): void
    {
        $session->put(self::KEY, time());
    }

    public static function clear(Session $session): void
    {
        $session->forget(self::KEY);
    }

    public static function consume(Session $session): bool
    {
        $started = $session->pull(self::KEY);
        return is_int($started) && $started <= time() && time() - $started <= self::LIFETIME;
    }
}
