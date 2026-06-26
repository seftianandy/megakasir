<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TutupBuku extends Model
{
    use HasFactory;

    protected $fillable = [
        'periode',
        'metode',
        'tanggal_awal',
        'tanggal_akhir',
        'total_penjualan',
        'total_hpp',
        'total_beban_operasional',
        'total_beban_lainnya',
        'total_pendapatan_lain',
        'laba_kotor',
        'laba_bersih',
        'jurnal_umum_id',
        'user_id',
        'status',
        'catatan',
    ];

    protected $casts = [
        'tanggal_awal' => 'date',
        'tanggal_akhir' => 'date',
        'total_penjualan' => 'decimal:2',
        'total_hpp' => 'decimal:2',
        'total_beban_operasional' => 'decimal:2',
        'total_beban_lainnya' => 'decimal:2',
        'total_pendapatan_lain' => 'decimal:2',
        'laba_kotor' => 'decimal:2',
        'laba_bersih' => 'decimal:2',
    ];

    /**
     * Relasi ke JurnalUmum
     */
    public function jurnalUmum(): BelongsTo
    {
        return $this->belongsTo(JurnalUmum::class);
    }

    /**
     * Relasi ke User (yang melakukan tutup buku)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Accessor untuk nama periode yang lebih readable
     */
    public function getNamaPeriodeAttribute(): string
    {
        $bulan = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret',
            '04' => 'April', '05' => 'Mei', '06' => 'Juni',
            '07' => 'Juli', '08' => 'Agustus', '09' => 'September',
            '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];

        [$tahun, $bulanNum] = explode('-', $this->periode);
        return $bulan[$bulanNum] . ' ' . $tahun;
    }

    /**
     * Accessor untuk label metode tutup buku
     */
    public function getNamaMetodeAttribute(): string
    {
        return match ($this->metode) {
            'badan_usaha' => 'Badan Usaha (PT/CV) — tutup ke Laba Ditahan',
            default => 'Perorangan (UMKM) — tutup ke Modal Pemilik',
        };
    }

    /**
     * Accessor untuk persentase laba kotor
     */
    public function getMarginLabaKotorAttribute(): float
    {
        if ($this->total_penjualan == 0) {
            return 0;
        }
        return ($this->laba_kotor / $this->total_penjualan) * 100;
    }

    /**
     * Accessor untuk persentase laba bersih
     */
    public function getMarginLabaBersihAttribute(): float
    {
        if ($this->total_penjualan == 0) {
            return 0;
        }
        return ($this->laba_bersih / $this->total_penjualan) * 100;
    }

    /**
     * Scope untuk filter berdasarkan tahun
     */
    public function scopeTahun($query, int $tahun)
    {
        return $query->where('periode', 'like', $tahun . '-%');
    }

    /**
     * Scope untuk filter berdasarkan status
     */
    public function scopeStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Check apakah periode sudah pernah ditutup
     */
    public static function isPeriodeClosed(string $periode): bool
    {
        return self::where('periode', $periode)->exists();
    }
}
