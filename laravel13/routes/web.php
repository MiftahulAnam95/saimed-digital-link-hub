<?php

use Illuminate\Support\Facades\Route;

// Fail closed sampai login lokal, dashboard, API dan migrasi data selesai.
Route::any('/{path?}', function () {
    return response('Migrasi SAIMED ke Laravel masih dalam pengerjaan.', 503)
        ->header('Cache-Control', 'no-store');
})->where('path', '.*');
