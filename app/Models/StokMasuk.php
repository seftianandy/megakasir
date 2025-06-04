<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StokMasuk extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'stok_masuks';

    protected $fillable = [
        'produk_id',
        'jumlah',
        'tanggal_masuk',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_masuk' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::created(function ($stokMasuk) {
            // Tambahkan jumlah ke stok produk
            $stokMasuk->produk->increment('stok', $stokMasuk->jumlah);

            // Ambil harga beli dari produk
            $hargaBeli = $stokMasuk->produk->harga_beli;

            // Simpan catatan pengeluaran
            Pengeluaran::create([
                'nama_pengeluaran' => 'Pembelian Stok: ' . $stokMasuk->produk->nama_produk,
                'jumlah_pengeluaran' => $stokMasuk->jumlah * $hargaBeli,
                'tanggal_pengeluaran' => $stokMasuk->tanggal_masuk,
                'deskripsi' => 'Stok masuk otomatis, ID StokMasuk #' . $stokMasuk->id,
                'stok_masuk_id' => $stokMasuk->id,
            ]);
        });

        // Jika kamu ingin juga mengurangi stok saat record dihapus
        static::deleted(function ($stokMasuk) {
            $stokMasuk->produk->decrement('stok', $stokMasuk->jumlah);
        });
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
}
