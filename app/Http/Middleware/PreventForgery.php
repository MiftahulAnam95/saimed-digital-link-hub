<?php

declare(strict_types=1);
namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;

/** Endpoint tracking publik hanya menerima analytics, tidak pernah tindakan admin. */
final class PreventForgery extends PreventRequestForgery
{
    public function handle($request, Closure $next)
    {
        if ($request->isMethod('POST') && (($request->is('/') && $request->query('api') === 'track') || ($request->is('api/track') || $request->is('api/track.php')))) {
            return $next($request);
        }
        return parent::handle($request, $next);
    }
}
