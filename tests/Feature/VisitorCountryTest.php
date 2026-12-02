<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\VisitorCountry;
use Tests\TestCase;

final class VisitorCountryTest extends TestCase
{
    public function test_country_is_read_locally_from_a_real_mmdb_fixture(): void
    {
        config(['geoip.database_path' => base_path('tests/fixtures/GeoIP2-Country-Test.mmdb')]);
        $countries = new VisitorCountry();
        $this->assertSame('United Kingdom', $countries->forIp('81.2.69.142'));
        $this->assertSame('United States', $countries->forIp('149.101.100.0'));
        $this->assertSame('Japan', $countries->forIp('2001:218::1'));
        $this->assertSame('United Kingdom', $countries->forIp('81.2.69.142'));
        $this->assertNull($countries->forIp('8.8.8.8'));
    }

    public function test_private_invalid_and_missing_ips_never_have_a_country(): void
    {
        config(['geoip.database_path' => base_path('tests/fixtures/GeoIP2-Country-Test.mmdb')]);
        $countries = new VisitorCountry();
        foreach ([null, '', 'localhost', '127.0.0.1', '10.0.0.1', '192.168.1.10', '100.64.0.1', '::1', 'fe80::1', '2001:db8::1'] as $ip) {
            $this->assertNull($countries->forIp($ip));
        }
    }

    public function test_activity_view_displays_country_after_ip_and_keeps_unknown_as_dash(): void
    {
        config(['geoip.database_path' => base_path('tests/fixtures/GeoIP2-Country-Test.mmdb')]);
        $event = ['created_at' => '2026-01-01 00:00:00', 'event_type' => 'view', 'target_label' => null, 'device' => 'Mobile'];
        $html = view('admin-dashboard', [
            'tab' => 'activity', 'days' => '7', 'daily' => [], 'devices' => [], 'browsers' => [], 'allLinks' => [],
            'views' => 0, 'clicks' => 0, 'visitors' => [], 'dbError' => false, 'linkClicks' => [], 'notice' => '',
            'events' => [$event + ['ip_address' => '81.2.69.142'], $event + ['ip_address' => '127.0.0.1']],
        ])->render();
        $this->assertStringContainsString('<th>Alamat IP</th><th>Negara</th>', $html);
        $this->assertMatchesRegularExpression('/<td>81\\.2\\.69\\.142<\\/td>\\s*<td>United Kingdom<\\/td>/', $html);
        $this->assertMatchesRegularExpression('/<td>127\\.0\\.0\\.1<\\/td>\\s*<td>—<\\/td>/', $html);
    }

    public function test_missing_or_corrupt_mmdb_does_not_break_dashboard(): void
    {
        foreach (['missing.mmdb', 'GeoIP2-Country-Test-LICENSE.txt'] as $filename) {
            config(['geoip.database_path' => base_path('tests/fixtures/'.$filename)]);
            $this->assertNull((new VisitorCountry())->forIp('81.2.69.142'));
        }
    }
}
