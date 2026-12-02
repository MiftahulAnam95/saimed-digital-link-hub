<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\MySqlConnection;
use Tests\TestCase;

final class MySqlConnectionLifetimeTest extends TestCase
{
    public function test_connection_service_is_shared_within_request_and_reset_between_lifecycles(): void
    {
        $first = app(MySqlConnection::class);
        $this->assertSame($first, app(MySqlConnection::class));

        app()->forgetScopedInstances();
        $this->assertNotSame($first, app(MySqlConnection::class));
    }

    public function test_prepared_statement_keeps_connection_alive(): void
    {
        if (getenv('SAIMED_TEST_MYSQL') !== '1') {
            $this->markTestSkipped('Set SAIMED_TEST_MYSQL=1 with a dedicated test database to run the MySQLi integration test.');
        }
        // This executes a read-only statement without relying on the application schema.
        // Do not keep a local reference to db(): this exercises the dashboard pattern.
        $stmt = db()->prepare('SELECT ? AS value');
        gc_collect_cycles();
        $stmt->execute(['ok']);
        $this->assertSame('ok', $stmt->get_result()->fetch_assoc()['value']);
        $stmt->close();
    }
}
