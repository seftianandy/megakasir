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
        'harga_eceran_id',
        'tipe',
        'jenis_penjualan',
        'nama_satuan',
        'harga',
        'mulai_berlaku',
    ];

    protected $casts = [
        'mulai_berlaku' => 'datetime',
        'harga' => 'decimal:2',
    ];

    /**
     * Relasi ke Produk
     */
    public function produk()
    {
        return $this->belongsTo(Produk::class);
    }

    /**
     * Relasi ke HargaEceran
     */
    public function hargaEceran()
    {
        return $this->belongsTo(HargaEceran::class);
    }

    /**
     * Accessor untuk mendapatkan deskripsi lengkap perubahan
     */
    public function getDeskripsiPerubahanAttribute(): string
    {
        $tipe = ucfirst($this->tipe); // Beli/Jual

        if ($this->jenis_penjualan === 'reguler') {
            return "Harga {$tipe} Reguler";
        }

        if ($this->jenis_penjualan === 'eceran_paket') {
            $satuan = $this->nama_satuan ?? 'Paket';
            return "Harga {$tipe} Eceran ({$satuan})";
        }

        if ($this->jenis_penjualan === 'eceran_satuan') {
            $satuan = $this->nama_satuan ?? 'Satuan';
            return "Harga {$tipe} Eceran ({$satuan})";
        }

        return "Harga {$tipe}";
    }

    /**
     * Accessor untuk format harga
     */
    public function getHargaFormatAttribute(): string
    {
        return 'Rp ' . number_format($this->harga, 0, ',', '.');
    }

    /**
     * Scope untuk filter berdasarkan jenis penjualan
     */
    public function scopeReguler($query)
    {
        return $query->where('jenis_penjualan', 'reguler');
    }

    public function scopeEceran($query)
    {
        return $query->whereIn('jenis_penjualan', ['eceran_paket', 'eceran_satuan']);
    }

    public function scopeEceranPaket($query)
    {
        return $query->where('jenis_penjualan', 'eceran_paket');
    }

    public function scopeEceranSatuan($query)
    {
        return $query->where('jenis_penjualan', 'eceran_satuan');
    }

    public function getNamaSatuanFinalAttribute(): ?string
    {
        return $this->nama_satuan
            ?? $this->produk?->satuanProduk?->nama_satuan;
    }

}
