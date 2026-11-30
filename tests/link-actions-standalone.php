<?php

declare(strict_types=1);
require __DIR__.'/fixtures/FakeRequest.php';
require __DIR__.'/../app/Support/link-order.php';
require __DIR__.'/../app/Services/LinkActions.php';
use App\Services\LinkActions;
use Illuminate\Http\Request;
function safe_url(string $url): ?string { return str_starts_with($url, 'https://') ? $url : null; }
function expect_admin(bool $condition, string $message): void { if (!$condition) throw new RuntimeException($message); }
function delete_uploaded_icon(string $name): void { global $removedIcons; $removedIcons[] = $name; }
class AdminFakeResult {
    public function __construct(private array $rows) {}
    public function fetch_assoc(): ?array { return $this->rows[0] ?? null; }
    public function fetch_all(int $mode): array { return $this->rows; }
}
class AdminFakeStatement {
    public function __construct(private AdminFakeDb $db, private string $sql) {}
    public function execute(array $params): bool {
        expect_admin(substr_count($this->sql, '?') === count($params), 'Jumlah parameter salah');
        $this->db->calls[] = [$this->sql, $params];
        if ($this->db->failWrites || ($this->db->failAt && count($this->db->calls) === $this->db->failAt)) throw new RuntimeException('Simulasi gagal');
        if (str_starts_with($this->sql, 'INSERT')) {
            $this->db->rows[] = ['id' => 10, 'icon' => $params[3], 'sort_order' => $params[4], 'title' => $params[1]];
        } elseif (str_starts_with($this->sql, 'DELETE')) {
            $this->db->rows = array_values(array_filter($this->db->rows, fn($row) => $row['id'] !== $params[0]));
        } elseif (str_starts_with($this->sql, 'UPDATE links SET sort_order')) {
            foreach ($this->db->rows as &$row) if ($row['id'] === $params[1]) $row['sort_order'] = $params[0];
        } elseif (str_starts_with($this->sql, 'UPDATE links SET title')) {
            foreach ($this->db->rows as &$row) if ($row['id'] === $params[5]) { $row['title'] = $params[0]; $row['icon'] = $params[2]; }
        } else throw new RuntimeException('SQL tidak diharapkan: ' . $this->sql);
        return true;
    }
}
class AdminFakeDb {
    public array $calls = [];
    public array $rows;
    public array $before = [];
    public bool $failWrites = false;
    public int $failAt = 0;
    public bool $lockAvailable = true;
    public bool $released = false;
    public int $rollbacks = 0;
    public function __construct() {
        $this->rows = [
            ['id' => 1, 'icon' => 'first', 'sort_order' => 2, 'title' => 'Pertama'],
            ['id' => 7, 'icon' => 'old', 'sort_order' => 2, 'title' => 'Kedua'],
            ['id' => 8, 'icon' => 'third', 'sort_order' => 8, 'title' => 'Ketiga'],
        ];
    }
    public function query(string $sql): AdminFakeResult {
        if (str_contains($sql, 'GET_LOCK')) return new AdminFakeResult([['acquired' => $this->lockAvailable ? 1 : 0]]);
        if (str_contains($sql, 'RELEASE_LOCK')) { $this->released = true; return new AdminFakeResult([['released' => 1]]); }
        if (str_contains($sql, 'FOR UPDATE')) { $rows = $this->rows; usort($rows, fn($a, $b) => [$a['sort_order'], $a['id']] <=> [$b['sort_order'], $b['id']]); return new AdminFakeResult($rows); }
        throw new RuntimeException('SQL tidak diharapkan: ' . $sql);
    }
    public function prepare(string $sql): AdminFakeStatement { return new AdminFakeStatement($this, $sql); }
    public function begin_transaction(): bool { $this->before = $this->rows; return true; }
    public function commit(): bool { return true; }
    public function rollback(): bool { $this->rows = $this->before; $this->rollbacks++; return true; }
}
function db(): AdminFakeDb { global $fakeDb; return $fakeDb; }

function run_action(array $input, AdminFakeDb $database): void {
    global $fakeDb, $removedIcons;
    $fakeDb = $database; $removedIcons = []; $_SESSION = [];
    (new LinkActions())->run(new Request($input), $input['action']);
}
function save_input(AdminFakeDb $db, int $id, mixed $position): array {
    return ['action'=>'save', 'id'=>(string)$id, 'title'=>'Toko', 'url'=>'https://example.test', 'sort_order'=>$position, 'order_version'=>link_order_version(link_order_rows($db))];
}
function ordered_ids(AdminFakeDb $db): array { return array_column(link_order_rows($db), 'id'); }
function ordered_positions(AdminFakeDb $db): array { return array_column(link_order_rows($db), 'sort_order'); }
$db = new AdminFakeDb();
run_action(save_input($db, 8, '1'), $db);
expect_admin(ordered_ids($db) === [8,1,7] && ordered_positions($db) === [1,2,3] && $db->released && $_SESSION['notice_type'] === 'success', 'Pindah ke atas dan lepas lock');
run_action(save_input($db, 8, '3'), $db);
expect_admin(ordered_ids($db) === [1,7,8] && ordered_positions($db) === [1,2,3], 'Pindah ke bawah');
run_action(['action'=>'delete', 'id'=>'7'], $db);
expect_admin(ordered_ids($db) === [1,8] && ordered_positions($db) === [1,2] && $removedIcons === ['old'], 'Hapus dan rapikan');
foreach (['0','-1','4','2.5','abc','', ['2']] as $bad) {
    $db = new AdminFakeDb(); $before = $db->rows; run_action(save_input($db,7,$bad),$db);
    expect_admin($_SESSION['notice_type'] === 'error' && $db->rows === $before, 'Posisi tidak valid ditolak');
}
$db = new AdminFakeDb(); $stale = save_input($db,7,'1');
run_action(['action'=>'delete','id'=>'1'], $db); $before = $db->rows;
run_action($stale,$db); expect_admin(str_contains($_SESSION['notice'],'telah berubah') && $db->rows === $before, 'Snapshot basi ditolak');
$db = new AdminFakeDb(); $before = $db->rows; $db->failAt = 2;
run_action(save_input($db,7,'1'),$db); expect_admin($db->rollbacks === 1 && $db->rows === $before && $db->released, 'Kegagalan rollback dan lepas lock');
$db = new AdminFakeDb(); $db->lockAvailable = false;
run_action(save_input($db,7,'1'),$db); expect_admin($_SESSION['notice_type'] === 'error' && !$db->calls, 'Kegagalan lock menolak perubahan');
$db = new AdminFakeDb(); run_action(['action'=>'add','title'=>'Toko','url'=>'javascript:alert(1)'],$db);
expect_admin($_SESSION['notice_type'] === 'error' && !$db->calls, 'URL berbahaya ditolak');
echo "Tes tindakan Laravel MySQLi simulasi berhasil.\n";
