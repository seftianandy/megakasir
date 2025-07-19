<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class StokPenyesuaian extends Model
{
    use HasFactory;

    protected $table = 'stok_penyesuaians';

    protected $fillable = [
        'produk_id',
        'stok_sistem',
        'stok_fisik',
        'selisih',
        'keterangan',
        'tanggal_penyesuaian',
        'user_id',
    ];

    protected $casts = [
        'tanggal_penyesuaian' => 'date',
    ];

    // Relasi ke produk
    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    // Relasi ke user (jika ada pencatat)
    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // Hook saat penyesuaian dibuat
    protected static function booted()
    {
        static::created(function ($penyesuaian) {
            $produk = $penyesuaian->produk;

            // Update stok pada tabel produk
            $produk->update(['stok' => $penyesuaian->stok_fisik]);

            // Buat otomatis mutasi stok masuk/keluar berdasarkan selisih
            if ($penyesuaian->selisih > 0) {
                // Buat stok masuk tambahan
                $produk->stokMasuk()->create([
                    'jumlah' => $penyesuaian->selisih,
                    'sisa_jumlah' => $penyesuaian->selisih,
                    'harga_beli' => $produk->harga_beli, // atau nilai default
                    'tanggal_masuk' => $penyesuaian->tanggal_penyesuaian,
                    'keterangan' => 'Penyesuaian stok opname (kelebihan)',
                ]);
            } elseif ($penyesuaian->selisih < 0) {
                // Buat stok keluar karena kehilangan/kekurangan
                $produk->stokKeluar()->create([
                    'jumlah' => abs($penyesuaian->selisih),
                    'tanggal_keluar' => $penyesuaian->tanggal_penyesuaian,
                    'keterangan' => 'Penyesuaian stok opname (kekurangan)',
                ]);
            }
        });
    }
}
