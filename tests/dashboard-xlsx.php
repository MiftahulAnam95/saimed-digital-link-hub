<?php

declare(strict_types=1);

require __DIR__ . '/../app/Support/dashboard-data.php';
require __DIR__ . '/../app/Support/dashboard-xlsx.php';
function expect_xlsx(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
class XlsxFakeResult {
    private int $index = 0;
    public function __construct(private array $rows) {}
    public function fetch_assoc(): mixed { return $this->rows[$this->index++] ?? false; }
}
function check_xlsx(array $rows): void {
    $path = tempnam(sys_get_temp_dir(), 'test-xlsx-');
    try {
        dashboard_write_xlsx(new XlsxFakeResult($rows), $path);
        $zip = new ZipArchive();
        expect_xlsx($zip->open($path) === true, 'File harus menjadi ZIP/XLSX yang valid');
        foreach (['[Content_Types].xml', '_rels/.rels', 'xl/workbook.xml', 'xl/_rels/workbook.xml.rels', 'xl/styles.xml', 'xl/worksheets/sheet1.xml'] as $part) {
            $xml = $zip->getFromName($part);
            expect_xlsx(is_string($xml), 'Bagian XLSX tidak ada: ' . $part);
            $dom = new DOMDocument();
            expect_xlsx($dom->loadXML($xml), 'XML tidak valid: ' . $part);
        }
        $sheet = new DOMDocument(); $sheet->loadXML($zip->getFromName('xl/worksheets/sheet1.xml'));
        $xpath = new DOMXPath($sheet); $xpath->registerNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        expect_xlsx((int) $xpath->evaluate('count(//x:cols/x:col[@customWidth="1"])') === 4, 'Empat lebar kolom harus ditentukan');
        expect_xlsx($xpath->evaluate('string(//x:col[@min="3"]/@width)') === '48', 'Kolom nama tautan harus lebar');
        expect_xlsx($xpath->evaluate('string(//x:pane/@state)') === 'frozen', 'Header harus dibekukan');
        expect_xlsx($xpath->evaluate('string(//x:autoFilter/@ref)') === 'A1:D' . (count($rows) + 1), 'Filter harus mencakup semua baris');
        expect_xlsx($xpath->evaluate('string(//x:c[@r="A1"]/x:is/x:t)') === 'Waktu (WIB)', 'Header harus benar');
        if ($rows) {
            expect_xlsx($xpath->evaluate('string(//x:c[@r="A2"]/x:is/x:t)') === '2026-01-01 19:00:00', 'Waktu harus dikonversi ke WIB');
            expect_xlsx($xpath->evaluate('string(//x:c[@r="B2"]/x:is/x:t)') === 'Klik tautan', 'Jenis aktivitas Excel harus diterjemahkan');
            expect_xlsx($xpath->evaluate('string(//x:c[@r="C2"]/x:is/x:t)') === "=SUM(1;2) & <tautan>\nÉ", 'Teks harus dipertahankan dan di-escape');
            expect_xlsx($xpath->evaluate('string(//x:c[@r="C2"]/@t)') === 'inlineStr' && $xpath->evaluate('count(//x:f)') === 0.0, 'Input tidak boleh menjadi formula');
            expect_xlsx($xpath->evaluate('string(//x:c[@r="C3"]/x:is/x:t)') === 'Landing Page', 'View harus berlabel Landing Page');
            expect_xlsx($xpath->evaluate('string(//x:c[@r="C4"]/x:is/x:t)') === 'Landing Page', 'View dengan label lama tetap berlabel Landing Page');
        }
        $zip->close();
    } finally { @unlink($path); }
}
check_xlsx([]);
check_xlsx([
    ['created_at' => '2026-01-01 12:00:00', 'event_type' => 'link_click', 'target_label' => "=SUM(1;2) & <tautan>\nÉ\x01\u{FFFE}", 'device' => 'Mobile'],
    ['event_type' => 'view', 'target_label' => null],
    ['event_type' => 'view', 'target_label' => 'Label lama'],
]);
$path = tempnam(sys_get_temp_dir(), 'test-table-xlsx-');
try {
    dashboard_write_table_xlsx(['A', 'B', 'C', 'D', 'E', 'F', 'G'], [['a', 'b', '=1+1', 'd', 'e', 'f', 'g']], $path);
    $zip = new ZipArchive(); expect_xlsx($zip->open($path) === true, 'File tabel tidak valid');
    $sheet = new DOMDocument(); $sheet->loadXML($zip->getFromName('xl/worksheets/sheet1.xml'));
    $xpath = new DOMXPath($sheet); $xpath->registerNamespace('x', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
    expect_xlsx($xpath->evaluate('string(//x:autoFilter/@ref)') === 'A1:G2', 'Filter tabel harus mencakup seluruh kolom');
    expect_xlsx($xpath->evaluate('string(//x:c[@r="G2"]/x:is/x:t)') === 'g', 'Kolom terakhir harus ada');
    expect_xlsx($xpath->evaluate('string(//x:c[@r="C2"]/@t)') === 'inlineStr' && $xpath->evaluate('count(//x:f)') === 0.0, 'Teks tidak boleh menjadi formula');
    $zip->close();
} finally { @unlink($path); }
echo "Tes Excel dashboard berhasil.\n";
