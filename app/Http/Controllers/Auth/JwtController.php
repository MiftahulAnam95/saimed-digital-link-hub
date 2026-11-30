<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

class JwtController extends Controller
{
    public function dashboard(Request $request)
    {
        $cookieName = env('JWT_TOKEN');

        $token = $request->cookie($cookieName);

        // Cek dulu isi cookie
        // dd([
        //     'app_env' => app()->environment(),
        //     'current_domain' => $request->getSchemeAndHttpHost(),
        //     'cookie_name' => $cookieName,
        //     'jwt_cookie_value' => $token,
        //     'all_cookies' => $request->cookies->all(),
        // ]);

        if (!$token) {
            return redirect()->route('jwt.get');
        }

        return redirect()->route('dashboard')->withCookie($cookie);
    }

    public function getJwt(Request $request)
    {
        $domainSso = env('DOMAIN_SSO');

        return view('auth.get-jwt', [
            'domainSso' => $domainSso,
            'currentDomain' => $request->getSchemeAndHttpHost(),
        ]);
    }

    public function createCookie(Request $request)
    {
        $token = $request->query('token');

        if (!$token) {
            return redirect()->route('jwt.get');
        }

        $isLocal = app()->environment('local');

        $cookieDomain = env('DOMAIN_JWT');
        $cookieSecure = $isLocal ? false : true;
        $cookieSameSite = $isLocal ? 'lax' : 'none';

        $cookieName = env('JWT_TOKEN');

        $cookie = Cookie::make(
            $cookieName,
            $token,
            240, // 4 jam
            '/',
            $cookieDomain,
            $cookieSecure,
            true,
            false,
            $cookieSameSite
        );

        return redirect()->route('dashboard')->withCookie($cookie);
    }
}