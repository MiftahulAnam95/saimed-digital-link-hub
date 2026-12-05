<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class VisitorLocationTest extends TestCase
{
    public function test_location_event_requires_valid_coordinates_and_consent(): void
    {
        $this->postJson('/?api=track', ['eventType' => 'location_shared', 'location' => ['latitude' => -6.2, 'longitude' => 106.8]])->assertStatus(400);
        $this->postJson('/?api=track', ['eventType' => 'location_shared', 'locationConsent' => true, 'location' => ['latitude' => 91, 'longitude' => 106.8]])->assertStatus(400);
        $this->postJson('/?api=track', ['eventType' => 'location_shared', 'locationConsent' => true, 'location' => ['latitude' => -6.2]])->assertStatus(400);
    }

    public function test_admin_activity_remains_sso_protected(): void
    {
        $this->get('/?page=admin&tab=activity')->assertRedirect(route('sso.bridge'));
    }
}
