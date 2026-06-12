<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class SatuanProduk extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'satuan_produks';

    protected $fillable = [
        'nama_satuan',
        'keterangan',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function produk()
    {
        return $this->hasMany(Produk::class, 'satuan_produk_id');
    }
}
