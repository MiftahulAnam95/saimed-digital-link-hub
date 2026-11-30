<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\PublicController;
use App\Services\AdminCredentialStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], '/', function (Request $request, AdminController $admin, PublicController $public) {
    if ($request->query->has('api')) {
        $api = $request->query('api');
        return $public->api($request, is_string($api) ? $api : '');
    }
    if ($request->query('page') === 'admin') return $admin->handle($request, app(AdminCredentialStore::class));
    return $public->page($request);
});
Route::match(['get', 'post'], '/api/{api}', fn (Request $request, string $api, PublicController $controller) => $controller->api($request, preg_replace('/\.php$/', '', $api)));
Route::get('/admin', fn () => redirect(url('/').'?page=admin'));
Route::get('/official', fn () => redirect(url('/').'?page=official'));
