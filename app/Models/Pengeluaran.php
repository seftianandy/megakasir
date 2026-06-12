<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use App\Services\JurnalService;

class Pengeluaran extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        // Format baru
        'kategori_pengeluaran_id',
        'user_id',
        'tanggal',
        'jumlah',
        'keterangan',
        'bukti_pengeluaran',

        // Format lama (BACKWARD COMPATIBLE)
        'nama_pengeluaran',
        'jumlah_pengeluaran',
        'tanggal_pengeluaran',
        'deskripsi',
        'stok_masuk_id',
        'stok_keluar_id', // ✅ WAJIB
        'kategori_pengeluaran_id',
        'bukti_pengeluaran',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'tanggal_pengeluaran' => 'date',
        'jumlah' => 'decimal:2',
        'jumlah_pengeluaran' => 'decimal:2',
    ];

    /*
    |--------------------------------------------------------------------------
    | RELASI FORMAT BARU
    |--------------------------------------------------------------------------
    */

    public function kategori()
    {
        return $this->belongsTo(KategoriPengeluaran::class, 'kategori_pengeluaran_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function jurnal()
    {
        return $this->hasOne(JurnalUmum::class, 'referensi_id')
            ->where('referensi_tipe', 'pengeluaran');
    }

    /*
    |--------------------------------------------------------------------------
    | RELASI FORMAT LAMA
    |--------------------------------------------------------------------------
    */

    public function stokMasuk()
    {
        return $this->belongsTo(StokMasuk::class, 'stok_masuk_id');
    }

    public function stokKeluar()
    {
        return $this->belongsTo(StokKeluar::class, 'stok_keluar_id');
    }

    /*
    |--------------------------------------------------------------------------
    | ACCESSOR (SUPPORT OLD & NEW)
    |--------------------------------------------------------------------------
    */

    public function getTanggalAttribute($value)
    {
        return $value
            ? Carbon::parse($value)
            : (isset($this->attributes['tanggal_pengeluaran'])
                ? Carbon::parse($this->attributes['tanggal_pengeluaran'])
                : null);
    }

    public function getJumlahAttribute($value)
    {
        return $value ?? $this->attributes['jumlah_pengeluaran'] ?? 0;
    }

    public function getKeteranganAttribute($value)
    {
        if ($value) {
            return $value;
        }

        $nama = $this->attributes['nama_pengeluaran'] ?? '';
        $desc = $this->attributes['deskripsi'] ?? '';

        if ($nama && $desc) {
            return $nama . ' - ' . $desc;
        }

        return $nama ?: $desc;
    }

    /*
    |--------------------------------------------------------------------------
    | SCOPE
    |--------------------------------------------------------------------------
    */

    // Pengeluaran operasional (manual)
    public function scopeOperasional($query)
    {
        return $query->whereNull('stok_masuk_id')
                     ->whereNull('stok_keluar_id');
    }

    // Pengeluaran pembelian (stok masuk)
    public function scopePembelian($query)
    {
        return $query->whereNotNull('stok_masuk_id');
    }

    // Pengeluaran akibat stok keluar (rusak / hilang)
    public function scopeStokKeluar($query)
    {
        return $query->whereNotNull('stok_keluar_id');
    }

    /*
    |--------------------------------------------------------------------------
    | SYNC LEGACY → FORMAT BARU (AMAN)
    |--------------------------------------------------------------------------
    */

    protected static function booted()
    {
        static::saving(function ($model) {
            // Sync tanggal & jumlah
            $model->tanggal ??= $model->tanggal_pengeluaran;
            $model->jumlah ??= $model->jumlah_pengeluaran;

            // Sync keterangan
            if (!$model->keterangan && $model->nama_pengeluaran) {
                $model->keterangan = trim(
                    $model->nama_pengeluaran . ' ' . ($model->deskripsi ?? '')
                );
            }
        });

        static::created(function ($pengeluaran) {

            // ❌ Jangan catat jurnal kalau pengeluaran ini pembelian stok
            if ($pengeluaran->stok_masuk_id) {
                return;
            }

            // ❌ Jangan catat jurnal stok keluar (rusak/hilang)
            if ($pengeluaran->stok_keluar_id) {
                return;
            }

            // ✅ MURNI OPERASIONAL
            app(JurnalService::class)->pengeluaranOperasional($pengeluaran);
        });
    }
}
