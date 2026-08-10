<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Penjual extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'penjuals';

    protected $fillable = [
        'nama',
        'no_hp',
        'alamat',
        'keterangan',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    public function penitipans()
    {
        return $this->hasMany(Penitipan::class, 'penjual_id');
    }
}
