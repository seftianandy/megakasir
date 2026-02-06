<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class OpeningBalance extends Model
{
    use HasFactory;

    protected $fillable = [
        'tanggal_cutoff',
        'modal_awal',
        'kas_awal',
        'piutang_awal',
        'persediaan_awal',
        'utang_awal',
        'laba_ditahan_awal',
        'keterangan',
    ];

    protected $casts = [
        'tanggal_cutoff' => 'date',
        'modal_awal' => 'decimal:2',
        'kas_awal' => 'decimal:2',
        'piutang_awal' => 'decimal:2',
        'persediaan_awal' => 'decimal:2',
        'utang_awal' => 'decimal:2',
        'laba_ditahan_awal' => 'decimal:2',
    ];

    protected static function booted()
    {
        static::saving(function ($ob) {
            if (!$ob->is_balance) {
                throw new \Exception("Opening balance tidak seimbang. Aktiva ≠ Passiva");
            }
        });
    }

    /**
     * Get total aktiva awal
     */
    public function getTotalAktivaAwalAttribute(): float
    {
        return $this->kas_awal + $this->piutang_awal + $this->persediaan_awal;
    }

    /**
     * Get total passiva awal
     */
    public function getTotalPassivaAwalAttribute(): float
    {
        return $this->utang_awal + $this->modal_awal + $this->laba_ditahan_awal;
    }

    /**
     * Check if balance
     */
    public function getIsBalanceAttribute(): bool
    {
        return abs($this->total_aktiva_awal - $this->total_passiva_awal) < 0.01;
    }

    /**
     * Get opening balance by date
     */
    public static function getByDate($date)
    {
        return self::where('tanggal_cutoff', '<=', $date)
            ->orderBy('tanggal_cutoff', 'desc')
            ->first();
    }

    /**
     * BARU: Hitung modal awal dari saldo awal di tabel pemasukan
     */
    public static function hitungModalDariPemasukan($sampaiTanggal = null)
    {
        $query = Pemasukan::saldoAwal();

        if ($sampaiTanggal) {
            $query->where('tanggal', '<=', $sampaiTanggal);
        }

        return $query->sum('jumlah');
    }

    /**
     * BARU: Hitung total pemasukan non-saldo awal
     */
    public static function hitungPemasukanOperasional($dari, $sampai)
    {
        return Pemasukan::operasional()
            ->periode($dari, $sampai)
            ->sum('jumlah');
    }

    public function getTotalAktivaAttribute(): float
    {
        return $this->total_aktiva_awal;
    }

    public function getTotalPassivaAttribute(): float
    {
        return $this->total_passiva_awal;
    }

}
