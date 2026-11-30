<?php

declare(strict_types=1);
namespace App\Services;

use Throwable;

final class AdminCredentialStore
{
    public function __construct(private ?string $path = null) {}

    public function load(): ?AdminCredentials
    {
        $path = $this->path ?? config_path('admin-local.php');
        if (!is_file($path) || !is_readable($path)) return null;
        try {
            $value = require $path;
            return is_array($value) ? AdminCredentials::fromArray($value) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
