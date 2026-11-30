<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckJwtCookie
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('jwt.get', 'jwt.create-cookie', 'jwt.failed')) {
            return $next($request);
        }

        $jwt = env('JWT_TOKEN');
        $token = $request->cookie($jwt);

        if (empty($token)) {
            session([
                'from_url' => $request->getSchemeAndHttpHost(),
            ]);

            return redirect()->route('jwt.get');
        }

        session([
            $jwt => $token,
            'from_url' => $request->getSchemeAndHttpHost(),
        ]);

        $verify = verifySsoToken();

        if (!$verify['success']) {
            return redirect($verify['redirect']);
        }

        return $next($request);
    }
}