<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProdukHargaHistory extends Model
{
    use HasFactory;

    protected $table = 'produk_harga_histories';

    protected $fillable = [
        'produk_id',
        'tipe',
        'harga',
        'mulai_berlaku',
    ];

    protected $casts = [
        'mulai_berlaku' => 'datetime',
    ];

    public function produk()
    {
        return $this->belongsTo(Produk::class);
    }
}
