<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JurnalUmum extends Model
{
    protected $fillable = [
        'tanggal',
        'keterangan',
        'referensi_tipe',
        'referensi_id',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];

    protected static function booted()
    {
        static::saved(function (JurnalUmum $jurnal) {
            if (! $jurnal->isBalance()) {
                throw new \Exception(
                    'Jurnal tidak balance: Debit ≠ Kredit'
                );
            }
        });
    }

    // Relasi ke detail
    public function details(): HasMany
    {
        return $this->hasMany(JurnalDetail::class);
    }

    /**
     * Total debit jurnal
     */
    public function totalDebit(): float
    {
        return (float) $this->details()->sum('debit');
    }

    /**
     * Total kredit jurnal
     */
    public function totalKredit(): float
    {
        return (float) $this->details()->sum('kredit');
    }

    /**
     * Validasi jurnal balance
     */
    public function isBalance(): bool
    {
        return abs($this->totalDebit() - $this->totalKredit()) < 0.01;
    }
}
