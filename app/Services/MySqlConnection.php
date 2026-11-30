<?php

declare(strict_types=1);

namespace App\Services;

use mysqli;

/** Koneksi MySQLi lazily initialized. Jangan log konfigurasi atau kredensial. */
final class MySqlConnection
{
    private ?mysqli $connection = null;

    public function get(): mysqli
    {
        if ($this->connection instanceof mysqli) return $this->connection;
        $settings = MySqlConfig::normalize(config('saimed_mysql'));
        mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
        $connection = mysqli_connect($settings['host'], $settings['username'], $settings['password'], $settings['database'], $settings['port']);
        mysqli_set_charset($connection, 'utf8mb4');
        mysqli_query($connection, "SET time_zone = '+00:00'");
        return $this->connection = $connection;
    }
}
