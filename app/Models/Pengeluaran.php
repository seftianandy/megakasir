<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Pengeluaran extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'nama_pengeluaran',
        'jumlah_pengeluaran',
        'tanggal_pengeluaran',
        'deskripsi',
        'stok_masuk_id', // ID stok masuk terkait jika ada
        'stok_keluar_id', // ID stok keluar terkait jika ada
    ];

    protected $casts = [
        'tanggal_pengeluaran' => 'date',
        'jumlah_pengeluaran' => 'decimal:2',
    ];

    public function stokMasuk()
    {
        return $this->belongsTo(StokMasuk::class, 'stok_masuk_id');
    }
    public function stokKeluar()
    {
        return $this->belongsTo(StokKeluar::class, 'stok_keluar_id');
    }
}
