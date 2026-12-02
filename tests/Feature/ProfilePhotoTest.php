<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\ProfilePhoto;
use Tests\TestCase;

final class ProfilePhotoTest extends TestCase
{
    public function test_photo_url_encodes_filename_and_rejects_unsafe_values(): void
    {
        $photo = new ProfilePhoto();
        $base = 'http://localhost/test-user-account/profile%20user';
        $this->assertSame($base.'/foto%20user.jpg', $photo->urlForFilename($base, 'foto user.jpg'));
        foreach (['../secret', '..', 'foo\\bar', "bad\nfile", ''] as $filename) {
            $this->assertNull($photo->urlForFilename($base, $filename));
        }
        foreach (['javascript:alert(1)', 'http://user:password@example.test/path', 'https://example.test/path?query=1'] as $invalid) {
            $this->assertNull($photo->urlForFilename($invalid, 'photo.jpg'));
        }
    }

    public function test_unconfigured_photo_connection_falls_back(): void
    {
        config(['profile_photo.database' => '', 'profile_photo.base_url' => 'http://localhost/profile']);
        $this->assertNull((new ProfilePhoto())->forUser('5'));
    }
}
