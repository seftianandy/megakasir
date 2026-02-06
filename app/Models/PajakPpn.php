<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PajakPpn extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pajak_ppn';

    protected $fillable = [
        'nama',
        'persen',
        'is_active',
        'keterangan',
        'tanggal_berlaku',
    ];

    protected $casts = [
        'persen' => 'decimal:2',
        'is_active' => 'boolean',
        'tanggal_berlaku' => 'date',
    ];

    /**
     * Relasi ke transaksi
     */
    public function transaksi()
    {
        return $this->hasMany(Transaksi::class, 'pajak_ppn_id');
    }

    /**
     * Scope untuk pajak aktif
     */
    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    /**
     * Get pajak aktif saat ini
     */
    public static function getActive()
    {
        return self::active()
            ->orderBy('tanggal_berlaku', 'desc')
            ->first();
    }

    /**
     * Hitung nilai pajak dari nominal
     */
    public function hitungPajak($nominal): float
    {
        return ($nominal * $this->persen) / 100;
    }
}
