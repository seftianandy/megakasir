<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Carbon\Carbon;

class ShiftKerja extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'shift_kerja';

    protected $fillable = [
        'nama_shift',
        'jam_mulai',
        'jam_selesai',
        'is_active',
        'keterangan',
    ];

    protected $casts = [
        'jam_mulai' => 'datetime',
        'jam_selesai' => 'datetime',
        'is_active' => 'boolean',
    ];

    /**
     * Relasi ke transaksi
     */
    public function transaksi()
    {
        return $this->hasMany(Transaksi::class, 'shift_id');
    }

    /**
     * Relasi ke pembayaran kasbon
     */
    public function pembayaranKasbon()
    {
        return $this->hasMany(PembayaranKasbon::class, 'shift_id');
    }

    /**
     * Scope untuk shift aktif
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Deteksi shift berdasarkan waktu sekarang
     */
    public static function detectShift()
    {
        $now = Carbon::now()->format('H:i:s');

        return self::active()
            ->where(function($query) use ($now) {
                // Normal shift (mulai < selesai)
                $query->where(function($q) use ($now) {
                    $q->whereRaw("jam_mulai <= ?", [$now])
                      ->whereRaw("jam_selesai > ?", [$now]);
                })
                // Shift melewati tengah malam (mulai > selesai)
                ->orWhere(function($q) use ($now) {
                    $q->whereRaw("jam_mulai <= ?", [$now])
                      ->whereRaw("jam_selesai < jam_mulai");
                })
                ->orWhere(function($q) use ($now) {
                    $q->whereRaw("jam_selesai > ?", [$now])
                      ->whereRaw("jam_selesai < jam_mulai");
                });
            })
            ->first();
    }

    /**
     * Get nama lengkap dengan jam
     */
    public function getNamaLengkapAttribute(): string
    {
        $jamMulai = $this->jam_mulai ? Carbon::parse($this->jam_mulai)->format('H:i') : '-';
        $jamSelesai = $this->jam_selesai ? Carbon::parse($this->jam_selesai)->format('H:i') : '-';

        return "{$this->nama_shift} ({$jamMulai} - {$jamSelesai})";
    }
}
