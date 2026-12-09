<?php

declare(strict_types=1);

use App\Services\MySqlConnection;

function db(): mysqli { return app(MySqlConnection::class)->get(); }
foreach (['constants','helpers','uploaded-icons','links','link-order','analytics','dashboard-data','dashboard-export','dashboard-chart','dashboard-xlsx','views'] as $module) {
    require_once __DIR__.'/'.$module.'.php';
}
