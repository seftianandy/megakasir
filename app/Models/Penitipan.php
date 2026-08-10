<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Penitipan extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'penitipans';

    protected $fillable = [
        'penjual_id',
        'kode',
        'tanggal_titip',
        'status',
        'tanggal_selesai',
        'keterangan',
        'user_id',
    ];

    protected $casts = [
        'tanggal_titip' => 'date',
        'tanggal_selesai' => 'date',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function ($penitipan) {
            if (empty($penitipan->tanggal_titip)) {
                $penitipan->tanggal_titip = now();
            }
        });

        static::created(function ($penitipan) {
            if (empty($penitipan->kode)) {
                $penitipan->updateQuietly([
                    'kode' => 'TTP/' . now()->format('Ymd') . '/' . str_pad($penitipan->id, 4, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }

    // ==========================================
    // RELASI
    // ==========================================

    public function penjual()
    {
        return $this->belongsTo(Penjual::class, 'penjual_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function items()
    {
        return $this->hasMany(PenitipanItem::class, 'penitipan_id');
    }

    // ==========================================
    // SCOPES
    // ==========================================

    public function scopeBerjalan($query)
    {
        return $query->where('status', 'berjalan');
    }

    public function scopeSelesai($query)
    {
        return $query->where('status', 'selesai');
    }

    // ==========================================
    // ACCESSORS & RINGKASAN
    // ==========================================

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'Draft',
            'berjalan' => 'Berjalan',
            'selesai' => 'Selesai',
            default => 'Tidak Diketahui',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'draft' => 'gray',
            'berjalan' => 'warning',
            'selesai' => 'success',
            default => 'gray',
        };
    }

    /** Total omzet (harga jual x terjual) seluruh item. */
    public function getTotalOmzetAttribute(): float
    {
        return (float) $this->items->sum(fn ($item) => $item->harga_jual * $item->jumlah_terjual);
    }

    /** Total keuntungan toko (bagi hasil) seluruh item. */
    public function getTotalKeuntunganTokoAttribute(): float
    {
        return (float) $this->items->sum(fn ($item) => $item->keuntungan_toko * $item->jumlah_terjual);
    }

    /** Total hak penjual (yang harus disetorkan) seluruh item. */
    public function getTotalHakPenjualAttribute(): float
    {
        return (float) $this->items->sum(fn ($item) => $item->hak_penjual * $item->jumlah_terjual);
    }
}
