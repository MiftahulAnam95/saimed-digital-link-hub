<?php

use Illuminate\Support\Facades\Http;

if (!function_exists('verifySsoToken')) {

    function verifySsoToken()
    {
        $jwt = env('JWT_TOKEN');
        $token = session($jwt);

        $domainSso = env('DOMAIN_SSO');

        try {

            $response = Http::withToken($token)
                ->timeout(10)
                ->get($domainSso . '/api/validate.php', [
                    'url'     => config('app.url'),
                ]);

            $data = $response->json();

            if (empty($data['success'])) {

                return [
                    'success'  => false,
                    'redirect' => $data['redirect_url'] ?? route('jwt.get')
                ];
            }

            session([
                'id_user'       => $data['data']['id_user'] ?? null,
                'nama_user'     => $data['data']['nama_user'] ?? null,
                'role'          => $data['data']['nama_role'] ?? null,
                'key'           => $data['data']['key'] ?? null,
                'url_enc'       => $data['data']['url_enc'] ?? null,
                'domain_akses'  => $data['data']['domain_akses'] ?? null,
                'web_id'        => $data['data']['id_website'] ?? null,
                'current_url'   => config('app.url'),
            ]);

            return [
                'success' => true,
                'data'    => $data['data']
            ];

        } catch (\Throwable $e) {

            return [
                'success' => false,
                'redirect' => route('jwt.get'),
                'error' => $e->getMessage()
            ];
        }
    }
}