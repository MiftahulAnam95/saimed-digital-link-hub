<?php

declare(strict_types=1);

namespace App\Services;

/** Pemeriksaan kredensial murni; sesi, CSRF dan batas login harus ditangani terpisah. */
final class AdminCredentials
{
    private function __construct(private string $username, private string $hash) {}

    public static function fromArray(array $config): ?self
    {
        $username = $config['username'] ?? null;
        $hash = $config['password_hash'] ?? null;
        if (!is_string($username) || trim($username) === '' || strlen($username) > 100
            || !is_string($hash) || (password_get_info($hash)['algoName'] ?? 'unknown') === 'unknown') {
            return null;
        }
        return new self($username, $hash);
    }

    public function verify(mixed $username, mixed $password): bool
    {
        $valid = is_string($username) && strlen($username) <= 100
            && is_string($password) && strlen($password) > 0 && strlen($password) <= 72;
        $passwordOk = password_verify($valid ? $password : '', $this->hash);
        return $valid && hash_equals($this->username, $username) && $passwordOk;
    }

    public function username(): string { return $this->username; }

    /** Berguna untuk membatalkan sesi setelah username/hash diganti. */
    public function fingerprint(): string
    {
        return hash('sha256', $this->username."\0".$this->hash);
    }
}
