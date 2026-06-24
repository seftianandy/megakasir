<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class OpnameStok extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'opname_stoks';

    protected $fillable = [
        'nomor_opname',
        'is_auto_generated',
        'deskripsi',
        'tanggal_opname',
        'user_id',
    ];

    protected $casts = [
        'tanggal_opname'     => 'date',
        'is_auto_generated'  => 'boolean',
    ];

    protected static function booted(): void
    {
        // Saat header dihapus, ikut hapus semua detail di bawahnya (cascade soft-delete).
        // Hook FIFO/stok di StokPenyesuaian::deleting() tetap berjalan apa adanya per item.
        static::deleting(function (OpnameStok $opname) {
            foreach ($opname->stokPenyesuaians as $detail) {
                $detail->delete();
            }
        });
    }

    public function stokPenyesuaians()
    {
        return $this->hasMany(StokPenyesuaian::class, 'opname_stok_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeBulanIni($query)
    {
        return $query->whereMonth('tanggal_opname', now()->month)
            ->whereYear('tanggal_opname', now()->year);
    }

    public function getTotalKelebihanAttribute(): int
    {
        return $this->stokPenyesuaians()->where('selisih', '>', 0)->count();
    }

    public function getTotalKekuranganAttribute(): int
    {
        return $this->stokPenyesuaians()->where('selisih', '<', 0)->count();
    }

    public static function generateNomorOpname(): string
    {
        $prefix = 'OPN-' . now()->format('Ym') . '-';

        $last = static::withTrashed()
            ->where('nomor_opname', 'like', $prefix . '%')
            ->orderByDesc('nomor_opname')
            ->value('nomor_opname');

        $seq = $last
            ? (int) substr($last, strlen($prefix)) + 1
            : 1;

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }
}
