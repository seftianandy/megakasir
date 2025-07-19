<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Produk extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'produks';

    protected $fillable = [
        'nama_produk',
        'kategori_produk_id',
        'satuan_produk_id',
        'supplier_id',
        'harga_beli',
        'harga_jual',
        'stok',
        'stok_minimal',
        'keterangan',
        'gambar',
        'is_active',
        'is_discounted',
        'diskon',
        'kode_produk',
        'barcode',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::updating(function ($produk) {
            if ($produk->isDirty('harga_beli')) {
                ProdukHargaHistory::create([
                    'produk_id' => $produk->id,
                    'tipe' => 'beli',
                    'harga' => $produk->harga_beli,
                    'mulai_berlaku' => now(),
                ]);
            }

            if ($produk->isDirty('harga_jual')) {
                ProdukHargaHistory::create([
                    'produk_id' => $produk->id,
                    'tipe' => 'jual',
                    'harga' => $produk->harga_jual,
                    'mulai_berlaku' => now(),
                ]);
            }
        });
    }

    public function kategoriProduk()
    {
        return $this->belongsTo(KategoriProduk::class, 'kategori_produk_id');
    }

    public function satuanProduk()
    {
        return $this->belongsTo(SatuanProduk::class, 'satuan_produk_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function detailTransaksi()
    {
        return $this->hasMany(DetailTransaksi::class, 'produk_id');
    }

    public function stokPenyesuaians()
    {
        return $this->hasMany(StokPenyesuaian::class, 'produk_id');
    }

    public function stokMasuk()
    {
        return $this->hasMany(StokMasuk::class, 'produk_id');
    }

    public function stokKeluar()
    {
        return $this->hasMany(StokKeluar::class, 'produk_id');
    }

    public function hargaHistories()
    {
        return $this->hasMany(ProdukHargaHistory::class, 'produk_id');
    }

    public function getGambarUrlAttribute()
    {
        return $this->gambar ? asset('storage/' . $this->gambar) : asset('images/default-product.png');
    }

    public function scopeSearchByBarcode($query, $searchTerm)
    {
        if (is_numeric($searchTerm) && strlen($searchTerm) >= 8) {
            return $query->where('barcode', $searchTerm);
        }

        return $query->where('nama_produk', 'like', '%' . $searchTerm . '%')
                    ->orWhere('kode_produk', 'like', '%' . $searchTerm . '%');
    }

}
