<?php

declare(strict_types=1);
namespace App\Services;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class AnalyticsExport
{
    public function export(Request $request, string $tab, array $data): Response
    {
        $country = app(VisitorCountry::class);
        $report = dashboard_export_report($tab, $data, static fn ($ip) => $country->forIp($ip));
        $name = 'saimed-'.$report['name'].'-'.($data['days'] === 'all' ? 'semua' : $data['days'].'-hari');
        $headers = ['Cache-Control'=>'no-store, private', 'X-Content-Type-Options'=>'nosniff'];
        if ($request->query('export') === 'xlsx') {
            $path = tempnam(sys_get_temp_dir(), 'saimed-xlsx-');
            if ($path === false) return response('Ekspor Excel tidak tersedia.', 503);
            try { dashboard_write_table_xlsx($report['headers'], $report['rows'], $path); }
            catch (Throwable $e) { @unlink($path); error_log('SAIMED Excel: '.$e->getMessage()); return response('Ekspor Excel tidak tersedia. Periksa ekstensi ZIP dan penyimpanan.', 503); }
            return response()->download($path, $name.'.xlsx', $headers + ['Content-Type'=>'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'])->deleteFileAfterSend(true);
        }
        return response()->streamDownload(static function () use ($report) {
            $out = fopen('php://output', 'wb'); fwrite($out, "\xEF\xBB\xBFsep=;\r\n");
            fputcsv($out, array_map('dashboard_csv_cell', $report['headers']), ';', '"', '');
            foreach ($report['rows'] as $row) fputcsv($out, array_map('dashboard_csv_cell', $row), ';', '"', '');
            fclose($out);
        }, $name.'.csv', $headers + ['Content-Type'=>'text/csv; charset=UTF-8']);
    }
}
