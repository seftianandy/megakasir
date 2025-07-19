<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class DetailTransaksi extends Model
{
    use HasFactory;

    protected $table = 'detail_transaksis';

    protected $fillable = [
        'transaksi_id',
        'produk_id',
        'jumlah',
        'harga_satuan',
        'total_harga',
    ];

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class, 'transaksi_id');
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function fifoDetails()
    {
        return $this->hasMany(DetailTransaksiFifo::class, 'detail_transaksi_id');
    }

    // Accessor untuk total HPP (Harga Pokok Penjualan)
    protected function totalHpp(): Attribute
    {
        return Attribute::get(fn () => $this->fifoDetails->sum(fn ($fifo) => $fifo->jumlah * $fifo->harga_beli));
    }

    // Accessor untuk total laba
    protected function laba(): Attribute
    {
        return Attribute::get(fn () => $this->total_harga - $this->total_hpp);
    }
}
