<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DetailTransaksiFifo extends Model
{
    use HasFactory;

    protected $table = 'detail_transaksi_fifos';

    protected $fillable = [
        'detail_transaksi_id',
        'stok_masuk_id',
        'jumlah', // Backward compatibility
        'qty_terkecil', // BARU
        'harga_beli',
        'total_hpp', // BARU
    ];

    protected $casts = [
        'jumlah' => 'integer',
        'qty_terkecil' => 'integer',
        'harga_beli' => 'decimal:2',
        'total_hpp' => 'decimal:2',
    ];

    /**
     * Boot method
     */
    protected static function booted()
    {
        static::creating(function ($fifo) {
            // Auto-calculate total_hpp jika belum ada
            if (!$fifo->total_hpp) {
                $qty = $fifo->qty_terkecil ?? $fifo->jumlah ?? 0;
                $fifo->total_hpp = $qty * ($fifo->harga_beli ?? 0);
            }

            // Set jumlah untuk backward compatibility
            if (!$fifo->jumlah && $fifo->qty_terkecil) {
                $fifo->jumlah = $fifo->qty_terkecil;
            }
        });
    }

    /**
     * Relasi ke detail transaksi
     */
    public function detailTransaksi()
    {
        return $this->belongsTo(DetailTransaksi::class, 'detail_transaksi_id');
    }

    /**
     * Relasi ke stok masuk
     */
    public function stokMasuk()
    {
        return $this->belongsTo(StokMasuk::class, 'stok_masuk_id');
    }

    /**
     * Accessor: Display qty dengan batch info
     */
    public function getQtyDisplayAttribute(): string
    {
        if (!$this->stokMasuk || !$this->stokMasuk->produk) {
            return $this->qty_terkecil . ' unit';
        }

        $produk = $this->stokMasuk->produk;

        if (!$produk->has_harga_eceran) {
            return $this->qty_terkecil . ' ' . ($this->stokMasuk->satuan->nama_satuan ?? 'unit');
        }

        $converted = $produk->konversiDariSatuanTerkecil(
            $this->qty_terkecil,
            $this->stokMasuk->satuan_id
        );

        return $converted['display'] ?? ($this->qty_terkecil . ' unit');
    }
}
