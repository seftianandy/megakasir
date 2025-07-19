<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class MetodePembayaran extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'metode_pembayarans';

    protected $fillable = [
        'nama_metode',
        'keterangan',
        'aktif',
        'is_cash', // Menandakan apakah metode pembayaran ini adalah cash
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function transaksi()
    {
        return $this->hasMany(Transaksi::class, 'metode_pembayaran_id');
    }

    public function isCash()
    {
        return (bool) $this->is_cash; // pastikan boolean
    }
}
