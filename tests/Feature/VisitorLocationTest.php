<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class VisitorLocationTest extends TestCase
{
    public function test_removed_location_event_cannot_be_recorded_even_with_coordinates(): void
    {
        $this->postJson('/?api=track', [
            'eventType' => 'location_shared',
            'targetLabel' => 'Lokasi saat masuk halaman',
            'locationConsent' => true,
            'location' => ['latitude' => -6.2, 'longitude' => 106.8],
        ])->assertStatus(400)->assertJson(['ok' => false]);
    }

    public function test_admin_activity_remains_sso_protected(): void
    {
        $this->get('/?page=admin&tab=activity')->assertRedirect(route('sso.bridge'));
        $this->get('/?page=admin&tab=activity-log')->assertRedirect(route('sso.bridge'));
    }
}
