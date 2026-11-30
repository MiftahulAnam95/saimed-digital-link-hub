<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class KategoriPenjualanModel extends Model
{
    use HasFactory;

    protected $table = 'kategori_penjualan';
    protected $primaryKey = 'id_kategori_penjualan';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = [
        'id_kategori_penjualan',
        'nama_kategori',
        'min_stock',
        'max_stock',
        'min_stock_ready',
        'max_stock_ready',
        'status_active',
        'created_by',
        'updated_by',
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            $model->id_kategori_penjualan = 'KAT_PENJ_' . Str::ulid() . '_' . now()->timestamp;
            $model->created_by = session('id_user') ?? 'system';
            $model->updated_at = null;
        });

        static::updating(function ($model) {
            $model->updated_by = session('id_user') ?? 'system';
        });
    }

    // Relasi ke tabel users
    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater()
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
