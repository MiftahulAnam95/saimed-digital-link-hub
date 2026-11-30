<?php

declare(strict_types=1);
namespace Tests\Unit;

use App\Services\AdminCredentials;
use PHPUnit\Framework\TestCase;

final class AdminCredentialsTest extends TestCase
{
    public function test_validates_credentials_and_revocation_fingerprint(): void
    {
        self::assertNull(AdminCredentials::fromArray(['username'=>'admin', 'password_hash'=>'not-a-hash']));
        $hash = password_hash('test-password-only-123', PASSWORD_DEFAULT);
        $admin = AdminCredentials::fromArray(['username'=>'admin', 'password_hash'=>$hash]);
        self::assertNotNull($admin);
        self::assertTrue($admin->verify('admin', 'test-password-only-123'));
        self::assertFalse($admin->verify('admin', 'wrong'));
        self::assertFalse($admin->verify('other', 'test-password-only-123'));
        self::assertFalse($admin->verify('admin', str_repeat('x', 73)));
        self::assertNotSame($admin->fingerprint(), AdminCredentials::fromArray(['username'=>'other', 'password_hash'=>$hash])->fingerprint());
    }
}
