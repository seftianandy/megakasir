<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetailTransaksiFifo extends Model
{
    use HasFactory;

    protected $table = 'detail_transaksi_fifos';

    protected $fillable = [
        'detail_transaksi_id',
        'stok_masuk_id',
        'jumlah',
        'harga_beli',
    ];

    /**
     * Relasi ke detail transaksi
     */
    public function detailTransaksi()
    {
        return $this->belongsTo(DetailTransaksi::class, 'detail_transaksi_id');
    }

    /**
     * Relasi ke stok masuk
     */
    public function stokMasuk()
    {
        return $this->belongsTo(StokMasuk::class, 'stok_masuk_id');
    }
}
