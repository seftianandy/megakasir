<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// ============================================
// Model HargaEceran
// ============================================
class HargaEceran extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'harga_eceran';

    protected $fillable = [
        'produk_id',
        'satuan_paket_id',
        'satuan_eceran_id',
        'jumlah_per_paket',
        'harga_paket',
        'harga_per_eceran',
        'is_active',
    ];

    protected $casts = [
        'harga_paket' => 'decimal:2',
        'harga_per_eceran' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Boot method untuk tracking perubahan harga
     */
    protected static function booted()
    {
        static::updating(function ($hargaEceran) {
            // Track perubahan harga paket
            if ($hargaEceran->isDirty('harga_paket')) {
                $satuanPaket = $hargaEceran->satuanPaket;

                ProdukHargaHistory::create([
                    'produk_id' => $hargaEceran->produk_id,
                    'harga_eceran_id' => $hargaEceran->id,
                    'tipe' => 'jual', // Harga eceran selalu untuk jual
                    'jenis_penjualan' => 'eceran_paket',
                    'nama_satuan' => $satuanPaket ? $satuanPaket->nama_satuan : 'Paket',
                    'harga' => $hargaEceran->harga_paket,
                    'mulai_berlaku' => now(),
                ]);
            }

            // Track perubahan harga per eceran
            if ($hargaEceran->isDirty('harga_per_eceran')) {
                $satuanEceran = $hargaEceran->satuanEceran;

                ProdukHargaHistory::create([
                    'produk_id' => $hargaEceran->produk_id,
                    'harga_eceran_id' => $hargaEceran->id,
                    'tipe' => 'jual', // Harga eceran selalu untuk jual
                    'jenis_penjualan' => 'eceran_satuan',
                    'nama_satuan' => $satuanEceran ? $satuanEceran->nama_satuan : 'Pcs',
                    'harga' => $hargaEceran->harga_per_eceran,
                    'mulai_berlaku' => now(),
                ]);
            }
        });

        // Optional: Track saat pertama kali create harga eceran
        static::created(function ($hargaEceran) {
            $satuanPaket = $hargaEceran->satuanPaket;
            $satuanEceran = $hargaEceran->satuanEceran;

            // Record harga paket awal
            ProdukHargaHistory::create([
                'produk_id' => $hargaEceran->produk_id,
                'harga_eceran_id' => $hargaEceran->id,
                'tipe' => 'jual',
                'jenis_penjualan' => 'eceran_paket',
                'nama_satuan' => $satuanPaket ? $satuanPaket->nama_satuan : 'Paket',
                'harga' => $hargaEceran->harga_paket,
                'mulai_berlaku' => now(),
            ]);

            // Record harga eceran awal
            ProdukHargaHistory::create([
                'produk_id' => $hargaEceran->produk_id,
                'harga_eceran_id' => $hargaEceran->id,
                'tipe' => 'jual',
                'jenis_penjualan' => 'eceran_satuan',
                'nama_satuan' => $satuanEceran ? $satuanEceran->nama_satuan : 'Pcs',
                'harga' => $hargaEceran->harga_per_eceran,
                'mulai_berlaku' => now(),
            ]);
        });
    }

    /**
     * Relasi ke Produk
     */
    public function produk()
    {
        return $this->belongsTo(Produk::class);
    }

    /**
     * Relasi ke Satuan Paket
     */
    public function satuanPaket()
    {
        return $this->belongsTo(SatuanProduk::class, 'satuan_paket_id');
    }

    /**
     * Relasi ke Satuan Eceran
     */
    public function satuanEceran()
    {
        return $this->belongsTo(SatuanProduk::class, 'satuan_eceran_id');
    }

    /**
     * Relasi ke History Harga
     */
    public function historyHarga()
    {
        return $this->hasMany(ProdukHargaHistory::class);
    }

    /**
     * Hitung harga berdasarkan qty dan tipe satuan
     */
    public function hitungHarga($qty, $tipeSatuan = 'paket'): float
    {
        if ($tipeSatuan === 'eceran') {
            return $this->harga_per_eceran * $qty;
        }

        return $this->harga_paket * $qty;
    }

    /**
     * Konversi qty dari paket ke eceran atau sebaliknya
     */
    public function konversi($qty, $dari = 'paket', $ke = 'eceran')
    {
        if ($dari === 'paket' && $ke === 'eceran') {
            return $qty * $this->jumlah_per_paket;
        }

        if ($dari === 'eceran' && $ke === 'paket') {
            return $qty / $this->jumlah_per_paket;
        }

        return $qty;
    }
}
