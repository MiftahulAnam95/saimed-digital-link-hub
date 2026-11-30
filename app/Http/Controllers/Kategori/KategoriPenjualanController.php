<?php

namespace App\Http\Controllers\Kategori;

use App\Http\Controllers\Controller;
use App\Models\KategoriPenjualanModel;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Yajra\DataTables\Facades\DataTables;

class KategoriPenjualanController extends Controller
{
    public function index()
    {
        $kategori = KategoriPenjualanModel::orderBy('nama_kategori')->get();

        return view('kategori.kategori-penjualan', compact('kategori'));
    }

    public function data()
    {
        $query = KategoriPenjualanModel::query();

        // Get Data User
        $users = Cache::remember('all_users_sso', 300, function () {

            $token = session('jwt_token_test');
            $domainSSO = env('DOMAIN_SSO');

            $response = Http::withToken($token)
                ->get($domainSSO.'/api/data-user.php');

            if ($response->successful()) {

                $result = $response->json();

                if ($result['success']) {

                    return collect($result['data'])
                        ->pluck('nama_user', 'id_user')
                        ->toArray();
                }
            }

            return [];
        });

        return DataTables::of($query)
            ->addIndexColumn()

            ->addColumn('status', function ($row) {
                $checked = $row->status_active ? 'checked' : '';

                return '
                    <div class="form-check form-switch d-flex justify-content-center">
                        <input
                            class="form-check-input toggle-status"
                            type="checkbox"
                            '.$checked.'
                            data-id="'.$row->id_kategori_penjualan.'"
                            style="cursor:pointer">
                    </div>
                ';
            })

            ->addColumn('aksi', function ($row) use ($users) {
                $namaKategori = e($row->nama_kategori);
                $createdBy = e($users[$row->created_by] ?? '-');
                $updatedBy = e($users[$row->updated_by] ?? '-');

                return '
                    <button
                        type="button"
                        class="btn btn-aksi btn-details"
                        data-nama-kategori="'.$namaKategori.'"
                        data-created-at="'.$row->created_at.'"
                        data-created-by="'.$createdBy.'"
                        data-updated-at="'.$row->updated_at.'"
                        data-updated-by="'.$updatedBy.'"
                        title="Details Data">
                        <i class="bi bi-eye-fill"></i>
                    </button>

                    <button
                        type="button"
                        class="btn btn-aksi btn-edit"
                        data-id="'.$row->id_kategori_penjualan.'"
                        data-nama="'.$namaKategori.'"
                        data-min="'.$row->min_stock.'"
                        data-max="'.$row->max_stock.'"
                        data-min-ready="'.$row->min_stock_ready.'"
                        data-max-ready="'.$row->max_stock_ready.'"
                        title="Edit Data">
                        <i class="bi bi-pencil-square"></i>
                    </button>

                    <button
                        type="button"
                        class="btn btn-aksi btn-hapus"
                        data-id="'.$row->id_kategori_penjualan.'"
                        data-nama="'.$namaKategori.'"
                        title="Hapus Data">
                        <i class="bi bi-trash"></i>
                    </button>
                ';
            })

            ->rawColumns(['status', 'aksi'])
            ->make(true);
    }

    public function updateStatus(Request $request, $id)
    {
        $kategori = KategoriPenjualanModel::findOrFail($id);

        $kategori->status_active = $request->status_active;

        $kategori->save();

        return response()->json([
            'success' => true,
            'message' => 'Status berhasil diperbarui.',
        ]);
    }

    private function cleanNumber($value)
    {
        return (int) str_replace('.', '', $value);
    }

    public function store(Request $request)
    {
        $request->merge([
            'min_stock' => $this->cleanNumber($request->min_stock),
            'max_stock' => $this->cleanNumber($request->max_stock),
            'min_stock_ready' => $this->cleanNumber($request->min_stock_ready),
            'max_stock_ready' => $this->cleanNumber($request->max_stock_ready),
        ]);

        $request->validate([
            'nama_kategori' => 'required|string|max:50|unique:kategori_penjualan,nama_kategori',
            'min_stock' => 'required|integer|min:0',
            'max_stock' => 'required|integer|min:0',
            'min_stock_ready' => 'required|integer|min:0',
            'max_stock_ready' => 'required|integer|min:0',
        ]);

        KategoriPenjualanModel::create([
            'id_kategori_penjualan' => (string) Str::ulid(),
            'nama_kategori' => $request->nama_kategori,
            'min_stock' => $request->min_stock,
            'max_stock' => $request->max_stock,
            'min_stock_ready' => $request->min_stock_ready,
            'max_stock_ready' => $request->max_stock_ready,
            'status_active' => 1,
            'created_by' => session('id_user'),
        ]);

        return redirect()
            ->route('kategori-penjualan')
            ->with('success', 'Kategori penjualan berhasil disimpan.');
    }

    public function update(Request $request, $id)
    {
        $request->merge([
            'min_stock' => $this->cleanNumber($request->min_stock),
            'max_stock' => $this->cleanNumber($request->max_stock),
            'min_stock_ready' => $this->cleanNumber($request->min_stock_ready),
            'max_stock_ready' => $this->cleanNumber($request->max_stock_ready),
        ]);

        $request->validate([
            'nama_kategori' => 'required|string|max:50|unique:kategori_penjualan,nama_kategori,'.$id.',id_kategori_penjualan',
            'min_stock' => 'required|integer|min:0',
            'max_stock' => 'required|integer|min:0',
            'min_stock_ready' => 'required|integer|min:0',
            'max_stock_ready' => 'required|integer|min:0',
        ]);

        $kategori = KategoriPenjualanModel::findOrFail($id);

        $kategori->update([
            'nama_kategori' => $request->nama_kategori,
            'min_stock' => $request->min_stock,
            'max_stock' => $request->max_stock,
            'min_stock_ready' => $request->min_stock_ready,
            'max_stock_ready' => $request->max_stock_ready,
            'updated_by' => session('id_user'),
        ]);

        return redirect()
            ->route('kategori-penjualan')
            ->with('success', 'Kategori penjualan berhasil diperbarui.');
    }

    public function destroy(string $id): RedirectResponse
    {
        $kategori = KategoriPenjualanModel::findOrFail($id);

        $kategori->delete();

        return redirect()
            ->route('kategori-penjualan')
            ->with('success', 'Kategori penjualan berhasil dihapus.');
    }
}
