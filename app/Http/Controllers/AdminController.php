<?php

declare(strict_types=1);
namespace App\Http\Controllers;

use App\Services\AdminCredentialStore;
use App\Services\AdminCredentials;
use App\Services\LocalLoginLimiter;
use App\Services\LinkActions;
use App\Services\AnalyticsExport;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AdminController extends Controller
{
    private const TIMEOUT = 1800;

    public function handle(Request $request, AdminCredentialStore $store): Response
    {
        $credentials = $store->load();
        $loggedIn = $this->checkSession($request, $credentials);
        if ($request->isMethod('POST') && $request->input('action') === 'local-login') {
            if ($loggedIn) return redirect('?page=admin', 303);
            $result = $credentials ? (new LocalLoginLimiter(storage_path('app/private/admin-login-attempts.json')))
                ->attempt($credentials, $request->input('username'), $request->input('password'), $request->server('REMOTE_ADDR')) : 'unavailable';
            if ($result === 'success') {
                $request->session()->regenerate(true);
                $request->session()->regenerateToken();
                $request->session()->put(['local_admin_fingerprint'=>$credentials->fingerprint(), 'local_admin_last'=>time()]);
                return redirect('?page=admin', 303);
            }
            $message = match ($result) {
                'invalid' => 'Username atau password tidak sesuai.',
                'blocked' => 'Terlalu banyak percobaan. Tunggu 15 menit sebelum mencoba lagi.',
                default => 'Login sementara tidak tersedia. Periksa konfigurasi dan penyimpanan server.',
            };
            return redirect('?page=admin', 303)->with('notice', $message);
        }
        if (!$loggedIn) {
            if ($request->isMethod('POST')) abort(403);
            return response()->view('admin-login', ['configured'=>$credentials !== null, 'notice'=>$request->session()->get('notice', '')])
                ->header('Cache-Control', 'no-store, private');
        }
        if ($request->isMethod('POST') && $request->input('action') === 'logout') {
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return redirect('?page=admin', 303);
        }
        $tab = $request->query('tab', 'overview');
        if (!in_array($tab, ['overview', 'links', 'activity'], true)) $tab = 'overview';
        if ($request->isMethod('POST')) {
            app(LinkActions::class)->run($request, (string) $request->input('action', ''));
            return redirect('?page=admin&tab=links', 303);
        }
        if (in_array($request->query('export'), ['csv', 'xlsx'], true)) return app(AnalyticsExport::class)->export($request);
        $identity = ['name'=>$credentials->username()];
        $profilePhotoUrl = null;
        $sessionRemaining = self::TIMEOUT;
        $notice = $request->session()->get('notice', '');
        $noticeType = $request->session()->get('notice_type', '');
        $requestedDays = $request->query('days', '7');
        require app_path('Support/admin-stats.php');
        return response()->view('admin-dashboard', get_defined_vars())->header('Cache-Control', 'no-store, private');
    }

    private function checkSession(Request $request, ?AdminCredentials $credentials): bool
    {
        $last = $request->session()->get('local_admin_last');
        $fingerprint = $request->session()->get('local_admin_fingerprint');
        if (!$credentials || !is_int($last) || $last > time() || time() - $last >= self::TIMEOUT
            || !is_string($fingerprint) || !hash_equals($credentials->fingerprint(), $fingerprint)) {
            $request->session()->forget(['local_admin_last', 'local_admin_fingerprint']);
            return false;
        }
        $request->session()->put('local_admin_last', time());
        return true;
    }
}
