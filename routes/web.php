<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\SsoController;
use App\Services\SsoLoginIntent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::match(['get', 'post'], '/', function (Request $request, AdminController $admin, PublicController $public) {
    if ($request->query->has('api')) {
        $api = $request->query('api');
        return $public->api($request, is_string($api) ? $api : '');
    }
    if ($request->query('page') === 'admin') return $admin->handle($request, app(\App\Services\SsoClient::class));
    // SSO mengembalikan browser ke APP_URL (root), bukan ke URL admin.
    // Penanda ini hanya mengarahkan navigasi; admin tetap memvalidasi token SSO.
    if ($request->isMethod('GET') && $request->query('page', 'home') === 'home' && SsoLoginIntent::consume($request->session())) {
        return redirect(rtrim(url('/'), '/').'/?page=admin')->header('Cache-Control', 'no-store, private');
    }
    return $public->page($request);
});
Route::match(['get', 'post'], '/api/{api}', fn (Request $request, string $api, PublicController $controller) => $controller->api($request, preg_replace('/\.php$/', '', $api)));
Route::get('/admin', fn () => redirect(url('/').'?page=admin'));
Route::get('/official', fn () => redirect(url('/').'?page=official'));

Route::get('/auth/sso', [SsoController::class, 'bridge'])->name('sso.bridge');
Route::post('/auth/sso/start', [SsoController::class, 'start'])->middleware('throttle:20,1')->name('sso.start');
Route::post('/auth/sso', [SsoController::class, 'accept'])->middleware('throttle:20,1')->name('sso.accept');
