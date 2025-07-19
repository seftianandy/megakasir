<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StokKeluarDetail extends Model
{
    use HasFactory;

    protected $fillable = [
        'stok_keluar_id',
        'stok_masuk_id',
        'jumlah',
        'harga_beli'];

    public function stokMasuk()
    {
        return $this->belongsTo(StokMasuk::class, 'stok_masuk_id');
    }

    public function stokKeluar()
    {
        return $this->belongsTo(StokKeluar::class, 'stok_keluar_id');
    }
}
