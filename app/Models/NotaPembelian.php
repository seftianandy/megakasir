<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

class NotaPembelian extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'nota_pembelians';

    protected $fillable = [
        'no_nota',
        'is_auto_generated',
        'supplier_id',
        'tanggal_nota',
        'total_nilai',
        'keterangan',
        'user_id',
    ];

    protected $casts = [
        'tanggal_nota'    => 'date',
        'total_nilai'     => 'decimal:2',
        'is_auto_generated' => 'boolean',
    ];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function stokMasuks()
    {
        return $this->hasMany(StokMasuk::class, 'nota_pembelian_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // ─── Methods ──────────────────────────────────────────────────────────────

    /**
     * Generate nomor nota otomatis: NP-YYYYMM-XXXX
     */
    public static function generateNoNota(): string
    {
        $prefix = 'NP-' . now()->format('Ym') . '-';

        $last = static::where('no_nota', 'like', $prefix . '%')
            ->orderByDesc('no_nota')
            ->value('no_nota');

        $seq = $last
            ? (int) substr($last, strlen($prefix)) + 1
            : 1;

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Hitung ulang total nilai dari semua stok masuk terkait
     */
    public function recalculateTotal(): void
    {
        $total = $this->stokMasuks()
            ->get()
            ->sum(fn ($s) => ($s->harga_beli ?? 0) * ($s->jumlah ?? 0));

        $this->update(['total_nilai' => $total]);
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    public function getJumlahItemAttribute(): int
    {
        return $this->stokMasuks()->count();
    }
}
