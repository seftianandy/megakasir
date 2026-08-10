<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\JurnalService;

class Transaksi extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'transaksis';

    protected $fillable = [
        'user_id',
        'pelanggan_id',
        'metode_pembayaran_id',
        'kode_diskon_id',
        'shift_id',
        'pajak_ppn_id',

        // Field lama (tetap ada untuk backward compatibility)
        'diskon',
        'total_setelah_diskon',
        'total_bayar',

        // Field baru
        'subtotal',
        'total_diskon_produk',
        'total_diskon_kode',
        'total_diskon',
        'nilai_pajak',
        'grand_total',
        'total_titipan',
        'kembalian',
        'sisa_pembayaran',

        'nota_transaksi',
        'tanggal_transaksi',
        'status_pembayaran',
        'keterangan',

        'status_transaksi',
        'dibatalkan_pada',
        'dibatalkan_oleh',
        'alasan_pembatalan',
    ];

    protected $casts = [
        'tanggal_transaksi' => 'datetime',
        'diskon' => 'decimal:2',
        'total_setelah_diskon' => 'decimal:2',
        'total_bayar' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'total_diskon_produk' => 'decimal:2',
        'total_diskon_kode' => 'decimal:2',
        'total_diskon' => 'decimal:2',
        'nilai_pajak' => 'decimal:2',
        'grand_total' => 'decimal:2',
        'total_titipan' => 'decimal:2',
        'kembalian' => 'decimal:2',
        'sisa_pembayaran' => 'decimal:2',
    ];

    /**
     * Boot method
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($transaksi) {
            if (empty($transaksi->tanggal_transaksi)) {
                $transaksi->tanggal_transaksi = now();
            }
        });
    }

    // protected static function booted()
    // {
    //     static::created(function ($transaksi) {
    //         if ($transaksi->status_transaksi === 'batal') {
    //             return;
    //         }

    //         // lunas
    //         if ($transaksi->status_pembayaran === 'lunas') {
    //             app(JurnalService::class)->penjualanTunai($transaksi);
    //         }

    //         // 🔜 NANTI: kasbon / cicilan
    //     });
    // }

    /**
     * Relasi
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function pelanggan()
    {
        return $this->belongsTo(Pelanggan::class);
    }

    public function metodePembayaran()
    {
        return $this->belongsTo(MetodePembayaran::class);
    }

    public function kodeDiskon()
    {
        return $this->belongsTo(KodeDiskon::class);
    }

    public function shiftKerja()
    {
        return $this->belongsTo(ShiftKerja::class, 'shift_id');
    }

    public function pajakPpn()
    {
        return $this->belongsTo(PajakPpn::class, 'pajak_ppn_id');
    }

    public function detailTransaksi()
    {
        return $this->hasMany(DetailTransaksi::class);
    }

    public function pembayaranKasbon()
    {
        return $this->hasMany(PembayaranKasbon::class);
    }

    public function jurnal()
    {
        return $this->hasOne(JurnalUmum::class, 'referensi_id')
            ->where('referensi_tipe', 'transaksi');
    }

    /**
     * HELPER METHODS
     */

    /**
     * Cek apakah menggunakan struktur baru
     */
    public function isNewStructure(): bool
    {
        return !is_null($this->subtotal);
    }

    /**
     * Get subtotal (backward compatible)
     */
    public function getSubtotalValue(): float
    {
        if ($this->isNewStructure()) {
            return $this->subtotal;
        }
        // Data lama: sum dari detail
        return $this->detailTransaksi->sum('total_harga');
    }

    /**
     * Get total diskon (backward compatible)
     */
    public function getTotalDiskonValue(): float
    {
        if ($this->isNewStructure()) {
            return $this->total_diskon;
        }
        // Data lama: hitung dari diskon persen
        $subtotal = $this->getSubtotalValue();
        return ($this->diskon / 100) * $subtotal;
    }

    /**
     * Get grand total (backward compatible)
     */
    public function getGrandTotalValue(): float
    {
        if ($this->isNewStructure()) {
            return $this->grand_total;
        }
        // Data lama
        return $this->total_setelah_diskon ?? $this->getSubtotalValue();
    }

    /**
     * Get total laba kotor dari semua detail
     */
    public function getTotalLabaKotorAttribute(): float
    {
        return $this->detailTransaksi->sum('laba_kotor');
    }

    /**
     * Get margin rata-rata
     */
    public function getMarginRataRataAttribute(): float
    {
        $grandTotal = $this->getGrandTotalValue();
        if ($grandTotal == 0) return 0;

        return ($this->total_laba_kotor / $grandTotal) * 100;
    }

    /**
     * Cek apakah sudah lunas
     */
    public function isLunas(): bool
    {
        return $this->status_pembayaran === 'lunas' || $this->sisa_pembayaran <= 0;
    }

    /**
     * Cek apakah masih ada hutang
     */
    public function isKasbon(): bool
    {
        return in_array($this->status_pembayaran, ['kasbon', 'cicilan']) && $this->sisa_pembayaran > 0;
    }

    /**
     * SCOPES
     */

    public function scopeNewStructure($query)
    {
        return $query->whereNotNull('subtotal');
    }

    public function scopeOldStructure($query)
    {
        return $query->whereNull('subtotal');
    }

    public function scopeLunas($query)
    {
        return $query->where('status_pembayaran', 'lunas');
    }

    public function scopeKasbon($query)
    {
        return $query->whereIn('status_pembayaran', ['kasbon', 'cicilan'])
                     ->where('sisa_pembayaran', '>', 0);
    }

    public function scopePeriode($query, $start, $end)
    {
        return $query->whereBetween('tanggal_transaksi', [$start, $end]);
    }

    /**
     * Generate kode transaksi berdasarkan tanggal transaksi.
     * Mendukung tanggal selain hari ini (transaksi backdate).
     *
     * @param  \Carbon\Carbon|string|null $tanggal  Tanggal transaksi (default: hari ini)
     */
    public static function generateKodeTransaksi($tanggal = null): string
    {
        $prefix = 'TRX';
        $carbonDate = $tanggal ? \Carbon\Carbon::parse($tanggal) : now();
        $date = $carbonDate->format('Ymd');

        $lastTransaction = self::where('nota_transaksi', 'like', "{$prefix}/{$date}/%")
            ->orderBy('nota_transaksi', 'desc')
            ->lockForUpdate()
            ->first();

        if ($lastTransaction) {
            $lastNumber = (int) substr($lastTransaction->nota_transaksi, -4);
            $newNumber = $lastNumber + 1;
        } else {
            $newNumber = 1;
        }

        return sprintf('%s/%s/%04d', $prefix, $date, $newNumber);
    }
}
