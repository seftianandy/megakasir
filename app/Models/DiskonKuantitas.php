<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

// ============================================
// Model DiskonKuantitas
// ============================================
class DiskonKuantitas extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'diskon_kuantitas';

    protected $fillable = [
        'produk_id',
        'satuan_id',
        'minimal_qty',
        'maksimal_qty',
        'tipe_diskon',
        'nilai_diskon',
        'is_active',
    ];

    protected $casts = [
        'nilai_diskon' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /**
     * Relasi ke Produk
     */
    public function produk()
    {
        return $this->belongsTo(Produk::class);
    }

    /**
     * Relasi ke Satuan Produk
     */
    public function satuan()
    {
        return $this->belongsTo(SatuanProduk::class, 'satuan_id');
    }

    /**
     * Hitung diskon untuk qty tertentu
     */
    public function hitungDiskon($hargaSatuan, $qty): float
    {
        $subtotal = $hargaSatuan * $qty;

        if ($this->tipe_diskon === 'persen') {
            return ($subtotal * $this->nilai_diskon) / 100;
        }

        return $this->nilai_diskon * $qty;
    }

    /**
     * Scope untuk mendapatkan diskon berdasarkan qty dan satuan
     */
    public function scopeForQty($query, $produkId, $qty, $satuanId = null)
    {
        $query = $query->where('produk_id', $produkId)
            ->where('is_active', true)
            ->where('minimal_qty', '<=', $qty)
            ->where(function($q) use ($qty) {
                $q->whereNull('maksimal_qty')
                ->orWhere('maksimal_qty', '>=', $qty);
            });

        // Filter by satuan jika ada
        if ($satuanId) {
            $query->where('satuan_id', $satuanId);
        }

        return $query->orderBy('minimal_qty', 'desc'); // HAPUS ->first()
    }

    /**
     * Accessor untuk nama lengkap diskon
     */
    public function getNamaLengkapAttribute(): string
    {
        $range = $this->minimal_qty . ($this->maksimal_qty ? '-' . $this->maksimal_qty : '+');
        $satuan = $this->satuan ? $this->satuan->nama_satuan : 'Semua';
        $nilai = $this->tipe_diskon === 'persen'
            ? $this->nilai_diskon . '%'
            : 'Rp ' . number_format($this->nilai_diskon, 0, ',', '.');

        return "Beli {$range} {$satuan} → Diskon {$nilai}";
    }
}
