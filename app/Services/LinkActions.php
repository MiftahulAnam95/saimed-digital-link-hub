<?php

declare(strict_types=1);
namespace App\Services;

use Illuminate\Http\Request;
use InvalidArgumentException;
use Throwable;

final class LinkActions
{
    public function run(Request $request, string $action): void
    {
        $newIcon = null;
        try {
            $db = db();
            if ($action === 'save' || $action === 'add') {
                $title = substr(trim((string) $request->input('title', '')), 0, 80);
                $url = safe_url((string) $request->input('url', ''));
                if (!$title || !$url) throw new InvalidArgumentException('Nama dan URL http/https atau tautan internal yang valid wajib diisi.');
                $id = null; $position = null;
                if ($action === 'save') {
                    $id = filter_var($request->input('id'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
                    if (!$id) throw new InvalidArgumentException('ID tidak valid.');
                    $position = filter_var($request->input('sort_order'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
                    if (!$position) throw new InvalidArgumentException('Pilih posisi urutan yang valid.');
                }
                $uploaded = $request->file('icon_file');
                if ($uploaded === null && $action === 'add') throw new InvalidArgumentException('Pilih gambar logo/icon terlebih dahulu.');
                if ($uploaded !== null) {
                    if (!$uploaded->isValid()) throw new InvalidArgumentException('Gagal mengunggah logo.');
                    $extension = validate_icon_image($uploaded->getPathname());
                    $newIcon = 'u'.bin2hex(random_bytes(12)).'.'.$extension;
                    $destination = uploaded_icon_path($newIcon);
                    $directory = dirname($destination);
                    if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) throw new \RuntimeException('Folder logo tidak dapat dibuat.');
                    $uploaded->move($directory, $newIcon);
                }
                $oldIcon = link_order_transaction($db, function () use ($db, $request, $action, $title, $url, $newIcon, $id, $position) {
                    $rows = link_order_rows($db);
                    if ($action === 'add') {
                        link_order_write($db, $rows);
                        $key = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($title)), '-') ?: 'tautan';
                        $stmt = $db->prepare('INSERT INTO links (`key`, title, url, icon, sort_order) VALUES (?, ?, ?, ?, ?)');
                        $stmt->execute([substr($key, 0, 38).'-'.bin2hex(random_bytes(3)), $title, $url, $newIcon, count($rows)+1]);
                        return null;
                    }
                    $index = link_order_find($rows, $id);
                    $version = $request->input('order_version');
                    if (!is_string($version) || !hash_equals(link_order_version($rows), $version)) throw new InvalidArgumentException('Urutan tautan telah berubah. Perbarui halaman dan pilih kembali.');
                    $old = (string) $rows[$index]['icon'];
                    $reordered = link_order_move($rows, $id, $position);
                    $stmt = $db->prepare('UPDATE links SET title = ?, url = ?, icon = ?, is_active = ?, featured = ?, updated_at = NOW() WHERE id = ?');
                    $stmt->execute([$title, $url, $newIcon ?? $old, $request->has('is_active') ? 1 : 0, $request->has('featured') ? 1 : 0, $id]);
                    link_order_write($db, $reordered);
                    return $old;
                });
                if ($newIcon !== null) { $newIcon = null; if ($oldIcon !== null) delete_uploaded_icon($oldIcon); }
                $request->session()->flash('notice', 'Tautan berhasil disimpan.');
            } elseif ($action === 'delete') {
                $id = filter_var($request->input('id'), FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
                if (!$id) throw new InvalidArgumentException('ID tidak valid.');
                $old = link_order_transaction($db, function () use ($db, $id) {
                    $rows = link_order_rows($db); $index = link_order_find($rows, $id); $old = (string) $rows[$index]['icon'];
                    array_splice($rows, $index, 1);
                    $stmt = $db->prepare('DELETE FROM links WHERE id = ?'); $stmt->execute([$id]);
                    link_order_write($db, $rows);
                    return $old;
                });
                delete_uploaded_icon($old);
                $request->session()->flash('notice', 'Tautan berhasil dihapus.');
            } else throw new InvalidArgumentException('Tindakan tidak dikenal.');
            $request->session()->flash('notice_type', 'success');
        } catch (Throwable $e) {
            if ($newIcon !== null) delete_uploaded_icon($newIcon);
            error_log('SAIMED admin: '.$e->getMessage());
            $request->session()->flash('notice_type', 'error');
            $request->session()->flash('notice', $e instanceof InvalidArgumentException ? $e->getMessage() : 'Gagal menyimpan data. Periksa koneksi dan skema database.');
        }
    }
}
