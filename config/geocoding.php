<?php

declare(strict_types=1);

return [
    // Kunci disimpan hanya di server; batasi penggunaan ke Geocoding API.
    'api_key' => env('GOOGLE_GEOCODING_API_KEY', ''),
];
