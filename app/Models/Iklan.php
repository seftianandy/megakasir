<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Iklan extends Model
{
    protected $table = 'iklans';

    protected $fillable = [
        'tipe',
        'file',
        'urutan',
        'aktif',
    ];

    protected $casts = [
        'urutan' => 'integer',
        'aktif' => 'boolean',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function scopeGambar($query)
    {
        return $query->where('tipe', 'gambar');
    }

    public function scopeVideo($query)
    {
        return $query->where('tipe', 'video');
    }

    public function scopeAktif($query)
    {
        return $query->where('aktif', true);
    }

    public function getUrlAttribute(): ?string
    {
        if (blank($this->file)) {
            return null;
        }

        return Storage::disk('public')->url($this->file);
    }
}
