<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StokKeluar extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'stok_keluars';

    protected $fillable = [
        'produk_id',
        'jumlah',
        'keterangan',
        'tanggal_keluar',
    ];

    protected $casts = [
        'tanggal_keluar' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::created(function ($stokKeluar) {
            // Kurangi jumlah ke stok produk
            $stokKeluar->produk->decrement('stok', $stokKeluar->jumlah);

            Pengeluaran::create([
                'nama_pengeluaran' => 'Kerugian karena ' . $stokKeluar->keterangan,
                'jumlah_pengeluaran' => $stokKeluar->jumlah * $stokKeluar->produk->harga_beli,
                'tanggal_pengeluaran' => $stokKeluar->tanggal_keluar,
                'deskripsi' => 'Stok keluar karena ' . $stokKeluar->keterangan . ', ID: ' . $stokKeluar->id,
            ]);
        });

        // Jika kamu ingin juga manambah stok saat record dihapus
        static::deleted(function ($stokKeluar) {
            $stokKeluar->produk->increment('stok', $stokKeluar->jumlah);
        });
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}
