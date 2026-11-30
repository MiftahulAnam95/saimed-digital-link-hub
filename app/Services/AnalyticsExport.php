<?php

declare(strict_types=1);
namespace App\Services;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class AnalyticsExport
{
    public function export(Request $request): Response
    {
        $period = dashboard_period($request->query('days', '7'));
        try {
            $sql = 'SELECT created_at, event_type, target_label, device FROM analytics_events WHERE is_demo = 0 AND created_at < ?';
            $params = [$period['end']];
            if ($period['start'] !== null) { $sql .= ' AND created_at >= ?'; $params[] = $period['start']; }
            $stmt = db()->prepare($sql.' ORDER BY created_at ASC, id ASC');
            $stmt->execute($params); $result = $stmt->get_result();
        } catch (Throwable) {
            return response('Ekspor tidak tersedia. Periksa koneksi database.', 503);
        }
        $name = 'saimed-analytics-'.($period['days'] === 'all' ? 'semua' : $period['days'].'-hari');
        $headers = ['Cache-Control'=>'no-store, private', 'X-Content-Type-Options'=>'nosniff'];
        if ($request->query('export') === 'xlsx') {
            $path = tempnam(sys_get_temp_dir(), 'saimed-xlsx-');
            if ($path === false) return response('Ekspor Excel tidak tersedia.', 503);
            try { dashboard_write_xlsx($result, $path); }
            catch (Throwable $e) { @unlink($path); error_log('SAIMED Excel: '.$e->getMessage()); return response('Ekspor Excel tidak tersedia. Periksa ekstensi ZIP dan penyimpanan.', 503); }
            return response()->download($path, $name.'.xlsx', $headers + ['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
        }
        return response()->streamDownload(static function () use ($result) {
            $out = fopen('php://output', 'wb'); fwrite($out, "\xEF\xBB\xBFsep=;\r\n");
            fputcsv($out, ['Waktu (WIB)', 'Aktivitas', 'Nama tautan', 'Perangkat'], ';', '"', '');
            while ($event = $result->fetch_assoc()) fputcsv($out, dashboard_csv_row($event), ';', '"', '');
            fclose($out);
        }, $name.'.csv', $headers + ['Content-Type'=>'text/csv; charset=UTF-8']);
    }
}
