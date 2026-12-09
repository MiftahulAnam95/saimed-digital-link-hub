<?php

declare(strict_types=1);
namespace App\Http\Controllers;

use App\Services\SsoClient;
use App\Services\SsoLoginIntent;
use App\Services\LinkActions;
use App\Services\AnalyticsExport;
use App\Services\ProfilePhoto;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AdminController extends Controller
{
    private const TIMEOUT = 1800;

    public function handle(Request $request, SsoClient $sso): Response
    {
        // Logout lokal selalu dilakukan, bahkan bila SSO tidak dapat dihubungi.
        if ($request->isMethod('POST') && $request->input('action') === 'logout') {
            $token = $request->session()->get('sso_token');
            $last = $request->session()->get('sso_last');
            $canLogoutSso = config('session.driver') !== 'cookie' && is_string($token) && $token !== '' && is_int($last);
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            if (!$canLogoutSso) {
                return response('Sesi SAIMED sudah berakhir. Logout SSO tidak dapat dipastikan; keluar melalui SSO sebelum menggunakan perangkat bersama.', 401)
                    ->header('Cache-Control', 'no-store, private');
            }
            $logoutUrl = $sso->logoutUrl();
            if ($logoutUrl === null) {
                return response('Sesi SAIMED sudah berakhir, tetapi logout SSO tidak dapat diselesaikan. Periksa koneksi SSO dan keluar melalui SSO sebelum menggunakan perangkat bersama.', 503)
                    ->header('Cache-Control', 'no-store, private');
            }
            // logout.php SSO menampilkan login; setelah login SSO kembali ke APP_URL.
            SsoLoginIntent::begin($request->session());
            return redirect()->away($logoutUrl, 303)->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
        }
        if (config('session.driver') === 'cookie') abort(503, 'SSO memerlukan penyimpanan sesi server.');
        $last = $request->session()->get('sso_last');
        $token = $request->session()->get('sso_token');
        if (!is_int($last) || $last > time() || time() - $last >= self::TIMEOUT || !is_string($token)) {
            $request->session()->forget(['sso_token', 'sso_last']);
            if ($request->isMethod('POST')) abort(401, 'Sesi admin berakhir.');
            return redirect()->route('sso.bridge');
        }
        $result = $sso->validateToken($token);
        if ($result['status'] !== 'ok') {
            if ($result['status'] !== 'unavailable') $request->session()->forget(['sso_token', 'sso_last']);
            if ($result['status'] === 'unavailable') abort(503, 'Validasi SSO sementara tidak tersedia.');
            if ($result['status'] === 'blocked') abort(403, 'Akun diblokir oleh SSO.');
            if ($result['status'] === 'forbidden') abort(403, 'Hanya Super Admin yang dapat mengakses halaman ini.');
            // Token sesi lama dapat terhapus setelah logout di aplikasi lain. Untuk GET,
            // periksa token browser yang sekarang satu kali, lalu tetap validasi di SSO.
            if ($request->isMethod('GET')) return redirect()->route('sso.bridge');
            if ($result['status'] === 'denied') abort(403, 'Akun atau website tidak diizinkan oleh SSO.');
            abort(401, 'Sesi SSO tidak valid.');
        }
        $request->session()->put('sso_last', time());
        $tab = $request->query('tab', 'overview');
        // Endpoint demo yang sudah dihapus tidak boleh menangani data lama.
        if ($tab === 'geocoding') abort(404);
        if (!in_array($tab, ['overview', 'links', 'activity', 'activity-log'], true)) $tab = 'overview';
        if ($request->isMethod('POST')) {
            $action = (string) $request->input('action', '');
            if (in_array($action, ['geocoding_test', 'geocoding_delete', 'geocoding_address'], true)) abort(404);
            app(LinkActions::class)->run($request, $action);
            return redirect('?page=admin&tab=links', 303);
        }
        $identity = ['name'=>$result['name']];
        $sessionRemaining = self::TIMEOUT;
        $notice = $request->session()->get('notice', '');
        $noticeType = $request->session()->get('notice_type', '');
        $requestedDays = $request->query('days', '7');
        require app_path('Support/admin-stats.php');
        if ($tab === 'activity') {
            $clicksByLink = dashboard_clicks_by_link($events, $allLinks, ['instagram' => INSTAGRAM, 'whatsapp-social' => WHATSAPP]);
            $linkParam = $request->query('click_link');
            $ipParam = $request->query('click_ip');
            $selectedLink = is_string($linkParam) && preg_match('/^[a-f0-9]{64}$/D', $linkParam) ? ($clicksByLink[$linkParam] ?? null) : null;
            $selectedIp = $selectedLink && is_string($ipParam) && preg_match('/^[a-f0-9]{64}$/D', $ipParam) ? ($selectedLink['ips'][$ipParam] ?? null) : null;
        }
        if (in_array($request->query('export'), ['csv', 'xlsx'], true)) {
            if ($dbError && $tab !== 'links') return response('Ekspor tidak tersedia. Periksa koneksi database.', 503);
            return app(AnalyticsExport::class)->export($request, $tab, get_defined_vars());
        }
        $profilePhotoUrl = app(ProfilePhoto::class)->forUser($result['user_id']);
        return response()->view('admin-dashboard', get_defined_vars())->header('Cache-Control', 'no-store, private');
    }

}
