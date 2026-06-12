<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PengaturanToko extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'pengaturan_tokos';

    protected $fillable = [
        'nama_toko',
        'alamat',
        'telepon',
        'email',
        'logo',
        'keterangan',
        'modal_awal'
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];
}
