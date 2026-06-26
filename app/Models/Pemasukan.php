<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Services\JurnalService;

class Pemasukan extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'tipe_pemasukan',
        'tanggal',
        'jumlah',
        'keterangan',
        'bukti_pemasukan',
        'user_id',
        'is_saldo_awal',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'jumlah' => 'decimal:2',
        'is_saldo_awal' => 'boolean',
    ];

    protected static function booted()
    {
        // Catat jurnal untuk SEMUA tipe pemasukan (Kas masuk). JurnalService
        // yang menentukan akun lawannya berdasarkan tipe (Modal / Utang /
        // Pendapatan Lain-lain) dan menjaga idempotensi.
        static::created(function ($pemasukan) {
            app(JurnalService::class)->pemasukan($pemasukan);
        });
    }

    /**
     * Relasi ke User
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Scope untuk saldo awal saja
     */
    public function scopeSaldoAwal($query)
    {
        return $query->where('is_saldo_awal', true);
    }

    /**
     * Scope untuk pemasukan operasional (bukan saldo awal)
     */
    public function scopeOperasional($query)
    {
        return $query->where('is_saldo_awal', false);
    }

    /**
     * Scope berdasarkan tipe
     */
    public function scopeTipe($query, $tipe)
    {
        return $query->where('tipe_pemasukan', $tipe);
    }

    /**
     * Scope berdasarkan periode
     */
    public function scopePeriode($query, $startDate, $endDate)
    {
        return $query->whereBetween('tanggal', [$startDate, $endDate]);
    }

    /**
     * Get label tipe pemasukan
     */
    public function getTipeLabelAttribute(): string
    {
        return match($this->tipe_pemasukan) {
            'saldo_awal' => 'Saldo Awal',
            'modal_tambahan' => 'Modal Tambahan',
            'bagi_hasil' => 'Bagi Hasil',
            'pinjaman' => 'Pinjaman',
            'investasi' => 'Investasi',
            'pendapatan_lain' => 'Pendapatan Lain-lain',
            'lainnya' => 'Lainnya',
            default => 'Tidak Diketahui',
        };
    }

    /**
     * Get icon untuk setiap tipe
     */
    public function getTipeIconAttribute(): string
    {
        return match($this->tipe_pemasukan) {
            'saldo_awal' => 'heroicon-o-banknotes',
            'modal_tambahan' => 'heroicon-o-currency-dollar',
            'bagi_hasil' => 'heroicon-o-chart-pie',
            'pinjaman' => 'heroicon-o-hand-raised',
            'investasi' => 'heroicon-o-arrow-trending-up',
            'pendapatan_lain' => 'heroicon-o-gift',
            'lainnya' => 'heroicon-o-inbox-arrow-down',
            default => 'heroicon-o-question-mark-circle',
        };
    }

    /**
     * Get color untuk setiap tipe
     */
    public function getTipeColorAttribute(): string
    {
        return match($this->tipe_pemasukan) {
            'saldo_awal' => 'success',
            'modal_tambahan' => 'info',
            'bagi_hasil' => 'warning',
            'pinjaman' => 'danger',
            'investasi' => 'primary',
            'pendapatan_lain' => 'gray',
            'lainnya' => 'secondary',
            default => 'gray',
        };
    }

    /**
     * Get total pemasukan by tipe
     */
    public static function totalByTipe($tipe, $startDate = null, $endDate = null)
    {
        $query = self::where('tipe_pemasukan', $tipe);

        if ($startDate && $endDate) {
            $query->periode($startDate, $endDate);
        }

        return $query->sum('jumlah');
    }

    /**
     * Get saldo awal terakhir
     */
    public static function getSaldoAwal($beforeDate = null)
    {
        $query = self::saldoAwal();

        if ($beforeDate) {
            $query->where('tanggal', '<=', $beforeDate);
        }

        return $query->orderBy('tanggal', 'desc')->first();
    }
}
