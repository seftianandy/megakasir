<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Akun extends Model
{
    protected $fillable = [
        'kode',
        'nama',
        'tipe',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
    ];

    // Relasi ke detail jurnal
    public function jurnalDetails(): HasMany
    {
        return $this->hasMany(JurnalDetail::class);
    }
}
