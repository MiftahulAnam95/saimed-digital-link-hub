<?php

declare(strict_types=1);

namespace App\Services;

use InvalidArgumentException;

/** Validasi konfigurasi koneksi MySQLi tanpa membuka koneksi. */
final class MySqlConfig
{
    public static function normalize(array $config): array
    {
        $host = $config['host'] ?? '127.0.0.1';
        $port = $config['port'] ?? '3306';
        $database = $config['database'] ?? 'test_link_saimed';
        $username = $config['username'] ?? 'root';
        $password = $config['password'] ?? '';
        $url = $config['url'] ?? null;
        if ($url !== null && $url !== '') {
            if (!is_string($url)) throw new InvalidArgumentException('DATABASE_URL tidak valid.');
            $parts = parse_url($url);
            if (!is_array($parts) || ($parts['scheme'] ?? '') !== 'mysql' || empty($parts['host']) || empty($parts['path']) || (isset($parts['query']) || isset($parts['fragment']))) {
                throw new InvalidArgumentException('DATABASE_URL harus berupa URL MySQL yang valid.');
            }
            $host = $parts['host'];
            $port = (string) ($parts['port'] ?? 3306);
            $database = rawurldecode(ltrim($parts['path'], '/'));
            $username = rawurldecode($parts['user'] ?? '');
            $password = rawurldecode($parts['pass'] ?? '');
        }
        if (!is_string($host) || !preg_match('/^[a-zA-Z0-9_.:-]+$/D', $host)
            || !is_string($database) || !preg_match('/^[a-zA-Z0-9_$-]+$/D', $database)
            || (!is_string($port) && !is_int($port)) || !preg_match('/^[0-9]+$/D', (string) $port)
            || (int) $port < 1 || (int) $port > 65535 || !is_string($username) || !is_string($password)) {
            throw new InvalidArgumentException('Konfigurasi MySQL tidak valid.');
        }
        return compact('host', 'database', 'username', 'password') + ['port' => (int) $port];
    }
}
