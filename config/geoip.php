<?php

declare(strict_types=1);

return [
    // File MMDB lokal dan privat, bukan URL dan bukan berada di public/.
    'database_path' => env('GEOIP_DATABASE_PATH', storage_path('app/private/geoip/GeoLite2-Country.mmdb')),
];
