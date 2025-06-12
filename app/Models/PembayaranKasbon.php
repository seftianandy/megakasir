<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PembayaranKasbon extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pembayaran_kasbons';

    protected $fillable = [
        'pelanggan_id',
        'transaksi_id',
        'jumlah_bayar',
        'metode_pembayaran',
        'catatan',
        'tanggal_bayar',
    ];
    protected $casts = [
        'tanggal_bayar' => 'datetime',
    ];
    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class);
    }
    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class);
    }
}
