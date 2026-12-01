<?php

declare(strict_types=1);
namespace App\Http\Controllers;

use App\Services\SsoClient;
use App\Services\LinkActions;
use App\Services\AnalyticsExport;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AdminController extends Controller
{
    private const TIMEOUT = 1800;

    public function handle(Request $request, SsoClient $sso): Response
    {
        // Logout tetap tersedia ketika layanan SSO sedang tidak bisa dihubungi.
        if ($request->isMethod('POST') && $request->input('action') === 'logout') {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect(url('/'), 303);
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
        if (!in_array($tab, ['overview', 'links', 'activity'], true)) $tab = 'overview';
        if ($request->isMethod('POST')) {
            app(LinkActions::class)->run($request, (string) $request->input('action', ''));
            return redirect('?page=admin&tab=links', 303);
        }
        if (in_array($request->query('export'), ['csv', 'xlsx'], true)) return app(AnalyticsExport::class)->export($request);
        $identity = ['name'=>$result['name']];
        $profilePhotoUrl = null;
        $sessionRemaining = self::TIMEOUT;
        $notice = $request->session()->get('notice', '');
        $noticeType = $request->session()->get('notice_type', '');
        $requestedDays = $request->query('days', '7');
        require app_path('Support/admin-stats.php');
        return response()->view('admin-dashboard', get_defined_vars())->header('Cache-Control', 'no-store, private');
    }

}
