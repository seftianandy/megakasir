<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotaPembelianLog extends Model
{
    public $timestamps = false;

    protected $table = 'nota_pembelian_logs';

    protected $fillable = [
        'nota_pembelian_id',
        'status_dari',
        'status_ke',
        'catatan',
        'user_id',
    ];

    protected $casts = [
        'created_at' => 'datetime',
    ];

    // ─── Relations ────────────────────────────────────────────────────────────

    public function notaPembelian()
    {
        return $this->belongsTo(NotaPembelian::class, 'nota_pembelian_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    public static function labelStatus(?string $status): string
    {
        return match ($status) {
            'order'   => 'Order',
            'proses'  => 'Proses',
            'selesai' => 'Selesai',
            default   => $status ?? '—',
        };
    }
}
