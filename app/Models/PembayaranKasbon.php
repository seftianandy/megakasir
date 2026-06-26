<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PembayaranKasbon extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pembayaran_kasbons';

    protected $fillable = [
        'pelanggan_id',
        'transaksi_id',
        'jumlah_bayar',
        'metode_pembayaran_id',
        'metode_pembayaran_old', // Backup field lama
        'user_id',
        'shift_id',
        'status',
        'catatan',
        'tanggal_bayar',
    ];

    protected $casts = [
        'tanggal_bayar' => 'datetime',
        'jumlah_bayar' => 'decimal:2',
    ];

    /**
     * Boot method
     */
    protected static function boot()
    {
        parent::boot();

        // Auto set tanggal bayar jika kosong
        static::creating(function ($pembayaran) {
            if (empty($pembayaran->tanggal_bayar)) {
                $pembayaran->tanggal_bayar = now();
            }

            // Auto set user jika kosong
            if (empty($pembayaran->user_id)) {
                $pembayaran->user_id = auth()->id();
            }
        });

        // Catat jurnal penerimaan kas & pengurangan piutang (sekali saat dibuat)
        static::created(function ($pembayaran) {
            app(\App\Services\JurnalService::class)->pembayaranKasbon($pembayaran);
        });

        // Update sisa pembayaran transaksi setelah save
        static::saved(function ($pembayaran) {
            $pembayaran->updateSisaPembayaran();
        });
    }

    /**
     * Relasi
     */
    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class);
    }

    public function metodePembayaran()
    {
        return $this->belongsTo(MetodePembayaran::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function shiftKerja()
    {
        return $this->belongsTo(ShiftKerja::class, 'shift_id');
    }

    /**
     * Update sisa pembayaran di transaksi
     */
    public function updateSisaPembayaran(): void
    {
        $transaksi = $this->transaksi;

        if (!$transaksi) return;

        // Hitung total yang sudah dibayar
        $totalBayar = $transaksi->pembayaranKasbon()->sum('jumlah_bayar');

        // Hitung sisa
        $grandTotal = $transaksi->getGrandTotalValue();
        $sisaPembayaran = max(0, $grandTotal - $totalBayar);

        // Update status
        $status = $sisaPembayaran <= 0 ? 'lunas' : 'kasbon';

        $transaksi->update([
            'sisa_pembayaran' => $sisaPembayaran,
            'status_pembayaran' => $status,
        ]);
    }

    /**
     * Scopes
     */
    public function scopeLunas($query)
    {
        return $query->where('status', 'lunas');
    }

    public function scopeSebagian($query)
    {
        return $query->where('status', 'sebagian');
    }

    public function scopePeriode($query, $start, $end)
    {
        return $query->whereBetween('tanggal_bayar', [$start, $end]);
    }
}
