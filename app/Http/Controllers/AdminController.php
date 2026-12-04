<?php

declare(strict_types=1);
namespace App\Http\Controllers;

use App\Services\SsoClient;
use App\Services\SsoLoginIntent;
use App\Services\LinkActions;
use App\Services\AnalyticsExport;
use App\Services\ProfilePhoto;
use App\Services\PhotoGeocoding;
use App\Services\GeocodingException;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;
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
        if (!in_array($tab, ['overview', 'links', 'activity', 'geocoding'], true)) $tab = 'overview';
        if ($request->isMethod('GET') && $tab === 'geocoding' && $request->query->has('photo')) {
            $id = $request->query('photo');
            if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,9}$/D', $id)) abort(404);
            try { $path = app(PhotoGeocoding::class)->imagePath((int) $id); } catch (Throwable $e) { abort(404); }
            if (!$path) abort(404);
            return response()->file($path, ['Content-Type' => 'image/jpeg', 'Content-Disposition' => 'inline', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; sandbox"]);
        }
        if ($request->isMethod('POST')) {
            $action = (string) $request->input('action', '');
            if ($action === 'geocoding_address') {
                $headers = ['Cache-Control' => 'no-store, private', 'X-Content-Type-Options' => 'nosniff'];
                $id = $request->input('id');
                if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,9}$/D', $id)) {
                    return response()->json(['ok' => false, 'message' => 'Data tes tidak valid.'], 422, $headers);
                }
                try {
                    $limitKey = 'geocoding-address:'.hash('sha256', $result['user_id']);
                    if (RateLimiter::tooManyAttempts($limitKey, 30)) return response()->json(['ok' => false, 'message' => 'Terlalu banyak permintaan. Coba lagi dalam satu menit.'], 429, $headers);
                    RateLimiter::hit($limitKey, 60);
                    $address = app(PhotoGeocoding::class)->addressForRecord((int) $id);
                    if ($address === null) return response()->json(['ok' => false, 'message' => 'Data tes tidak ditemukan.'], 404, $headers);
                    // Tidak disimpan pada database, sesi, atau log.
                    return response()->json(['ok' => true, 'address' => $address['address']], 200, $headers);
                } catch (GeocodingException $e) {
                    return response()->json(['ok' => false, 'message' => $e->getMessage()], 422, $headers);
                } catch (Throwable $e) {
                    return response()->json(['ok' => false, 'message' => 'Alamat belum dapat dimuat. Periksa koneksi dan konfigurasi server.'], 503, $headers);
                }
            }
            if ($action === 'geocoding_test' || $action === 'geocoding_delete') {
                try {
                    if ($action === 'geocoding_delete') {
                        $id = $request->input('id');
                        if (!is_string($id) || !preg_match('/^[1-9][0-9]{0,9}$/D', $id)) throw new InvalidArgumentException('Data tidak valid.');
                        app(PhotoGeocoding::class)->delete((int) $id);
                        $request->session()->flash('notice', 'Data tes berhasil dihapus.');
                        $request->session()->flash('notice_type', 'success');
                    } else {
                        $limitKey = 'geocoding-test:'.hash('sha256', $result['user_id']);
                        if (RateLimiter::tooManyAttempts($limitKey, 10)) throw new GeocodingException('Terlalu banyak percobaan. Coba lagi dalam satu menit.');
                        RateLimiter::hit($limitKey, 60);
                        if ($request->input('consent') !== '1') throw new InvalidArgumentException('Konfirmasi izin penggunaan foto dan pengiriman koordinat ke Google.');
                        $photo = $request->file('photo');
                        if (!$photo || is_array($photo)) throw new InvalidArgumentException('Ambil foto melalui kamera.');
                        $geoResult = app(PhotoGeocoding::class)->save($photo, $request->input('latitude'), $request->input('longitude'));
                        if ($request->expectsJson()) return response()->json(['ok' => true, 'result' => $geoResult])->header('Cache-Control', 'no-store, private');
                        // Respons langsung, tanpa menyimpan hasil Google ke sesi atau database.
                        return response()->view('geocoding-result', ['geoResult' => $geoResult])->header('Cache-Control', 'no-store, private')->header('Referrer-Policy', 'no-referrer');
                    }
                } catch (InvalidArgumentException|GeocodingException $e) {
                    if ($request->expectsJson()) return response()->json(['ok' => false, 'message' => $e->getMessage()], 422)->header('Cache-Control', 'no-store, private');
                    $request->session()->flash('notice', $e->getMessage());
                    $request->session()->flash('notice_type', 'error');
                } catch (Throwable $e) {
                    if ($request->expectsJson()) return response()->json(['ok' => false, 'message' => 'Tes tidak dapat diselesaikan. Periksa konfigurasi dan coba lagi.'], 500)->header('Cache-Control', 'no-store, private');
                    $request->session()->flash('notice', 'Tes tidak dapat diselesaikan. Periksa konfigurasi dan coba lagi.');
                    $request->session()->flash('notice_type', 'error');
                }
                return redirect('?page=admin&tab=geocoding', 303);
            }
            app(LinkActions::class)->run($request, $action);
            return redirect('?page=admin&tab=links', 303);
        }
        if (in_array($request->query('export'), ['csv', 'xlsx'], true)) return app(AnalyticsExport::class)->export($request);
        $identity = ['name'=>$result['name']];
        $profilePhotoUrl = app(ProfilePhoto::class)->forUser($result['user_id']);
        $sessionRemaining = self::TIMEOUT;
        $notice = $request->session()->get('notice', '');
        $noticeType = $request->session()->get('notice_type', '');
        $requestedDays = $request->query('days', '7');
        $geocodingTests = [];
        $geocodingUnavailable = false;
        $geoPageValue = $request->query('geo_page', '1');
        $geoPage = is_string($geoPageValue) && preg_match('/^[1-9][0-9]{0,5}$/D', $geoPageValue) ? (int) $geoPageValue : 1;
        $geoHasNext = false;
        if ($tab === 'geocoding') {
            try {
                $rows = app(PhotoGeocoding::class)->recent(($geoPage - 1) * 50);
                $geoHasNext = count($rows) > 50;
                $geocodingTests = array_slice($rows, 0, 50);
            } catch (Throwable $e) { $geocodingUnavailable = true; }
        }
        require app_path('Support/admin-stats.php');
        return response()->view('admin-dashboard', get_defined_vars())->header('Cache-Control', 'no-store, private');
    }

}
