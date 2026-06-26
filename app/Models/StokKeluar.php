<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class StokKeluar extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'stok_keluars';

    /** Predefined kategori_keluar options */
    public const KATEGORI_OPTIONS = [
        'Rusak'           => 'Rusak',
        'Hilang'          => 'Hilang',
        'Kedaluwarsa'     => 'Kedaluwarsa',
        'Retur Supplier'  => 'Retur Supplier',
        'Mutasi'          => 'Mutasi',
        'Penyesuaian'     => 'Penyesuaian',
        'Lainnya'         => 'Lainnya',
    ];

    /** Color mapping for kategori badges */
    public const KATEGORI_COLORS = [
        'Rusak'           => ['#fee2e2', '#dc2626'],
        'Hilang'          => ['#fef3c7', '#d97706'],
        'Kedaluwarsa'     => ['#ffedd5', '#ea580c'],
        'Retur Supplier'  => ['#dbeafe', '#2563eb'],
        'Mutasi'          => ['#e0e7ff', '#4f46e5'],
        'Penyesuaian'     => ['#f3e8ff', '#9333ea'],
        'Lainnya'         => ['#f3f4f6', '#374151'],
    ];

    protected $fillable = [
        'produk_id',
        'kategori_keluar',
        'jumlah',
        'keterangan',
        'tanggal_keluar',
        'stok_masuk_id',
        'harga_beli',
    ];

    protected $casts = [
        'tanggal_keluar' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::created(function ($stokKeluar) {
            if ($stokKeluar->fifoDetails()->exists()) {
                // Log::info("Stok keluar #{$stokKeluar->id} sudah pernah diproses, lewati.");
                return;
            }

            $produk = $stokKeluar->produk;
            $jumlahKeluar = $stokKeluar->jumlah;
            $stokMasukId = $stokKeluar->stok_masuk_id;

            DB::transaction(function () use ($stokKeluar, $produk, $jumlahKeluar, $stokMasukId) {
                // Semua qty di sini dalam satuan terkecil (konsisten dengan DetailTransaksi & UI stok keluar)
                $stokMasuks = $produk->stokMasuk()
                    ->where('sisa_terkecil', '>', 0)
                    ->when($stokMasukId, fn ($q) => $q->where('id', $stokMasukId))
                    ->when(!$stokMasukId, fn ($q) => $q->orderBy('tanggal_masuk'))
                    ->lockForUpdate()
                    ->get();

                foreach ($stokMasuks as $stok) {
                    if ($jumlahKeluar <= 0) break;

                    $pakai = min($stok->sisa_terkecil, $jumlahKeluar);

                    // Hindari nilai negatif atau nol
                    if ($pakai <= 0) continue;

                    $stok->kurangiStokTerkecil($pakai);

                    $jumlahKeluar -= $pakai;

                    $stokKeluar->fifoDetails()->create([
                        'stok_masuk_id' => $stok->id,
                        'jumlah' => $pakai,
                        'harga_beli' => $stok->harga_beli,
                    ]);

                    $hargaBeli = $stok->harga_beli;
                    $stokKeluar->forceFill([
                        'harga_beli' => $hargaBeli
                    ])->saveQuietly();
                }

                if ($jumlahKeluar > 0) {
                    throw new \Exception("Stok tidak cukup untuk produk {$produk->nama_produk}");
                }

                $produk->decrement('stok', $stokKeluar->jumlah);

                // Hitung total kerugian
                $totalKerugian = method_exists($stokKeluar, 'fifoDetails')
                    ? $stokKeluar->fifoDetails()->sum(DB::raw('jumlah * harga_beli'))
                    : $stokKeluar->jumlah * $produk->harga_beli;

                Pengeluaran::create([
                    'nama_pengeluaran' => 'Kerugian karena ' . $stokKeluar->keterangan,
                    'jumlah_pengeluaran' => $totalKerugian,
                    'tanggal_pengeluaran' => $stokKeluar->tanggal_keluar,
                    'deskripsi' => 'Stok keluar karena ' . $stokKeluar->keterangan . ', ID #' . $stokKeluar->id,
                    'stok_keluar_id' => $stokKeluar->id,
                ]);
            });
        });

        static::updated(function ($stokKeluar) {
            DB::transaction(function () use ($stokKeluar) {
                $produk = $stokKeluar->produk;
                $stokMasukId = $stokKeluar->stok_masuk_id;
                $jumlahBaru = $stokKeluar->jumlah;

                // 1. Revert stok_masuk dan produk
                foreach ($stokKeluar->fifoDetails as $detail) {
                    static::restoreFifoBatch($detail);
                }

                $produk->increment('stok', $stokKeluar->getOriginal('jumlah'));

                // 2. Hapus fifoDetails lama
                $stokKeluar->fifoDetails()->delete();

                // 3. Ulangi proses seperti `created` untuk input ulang FIFO
                $jumlahKeluar = $jumlahBaru;

                $stokMasuks = $produk->stokMasuk()
                    ->where('sisa_terkecil', '>', 0)
                    ->when($stokMasukId, fn ($q) => $q->where('id', $stokMasukId))
                    ->when(!$stokMasukId, fn ($q) => $q->orderBy('tanggal_masuk'))
                    ->lockForUpdate()
                    ->get();

                foreach ($stokMasuks as $stok) {
                    if ($jumlahKeluar <= 0) break;

                    $pakai = min($stok->sisa_terkecil, $jumlahKeluar);
                    if ($pakai <= 0) continue;

                    $stok->kurangiStokTerkecil($pakai);

                    $stokKeluar->fifoDetails()->create([
                        'stok_masuk_id' => $stok->id,
                        'jumlah' => $pakai,
                        'harga_beli' => $stok->harga_beli,
                    ]);

                    $jumlahKeluar -= $pakai;
                }

                if ($jumlahKeluar > 0) {
                    throw new \Exception("Stok tidak cukup saat update StokKeluar #{$stokKeluar->id}");
                }

                $produk->decrement('stok', $stokKeluar->jumlah);

                // Update pengeluaran
                $totalKerugian = $stokKeluar->fifoDetails()->sum(DB::raw('jumlah * harga_beli'));
                if ($pengeluaran = $stokKeluar->pengeluaran) {
                    $pengeluaran->update([
                        'jumlah_pengeluaran' => $totalKerugian,
                        'tanggal_pengeluaran' => $stokKeluar->tanggal_keluar,
                        'deskripsi' => 'Diperbarui otomatis dari StokKeluar #' . $stokKeluar->id,
                    ]);
                }
            });
        });


        // Jika kamu ingin juga manambah stok saat record dihapus
        static::deleted(function ($stokKeluar) {
            DB::transaction(function () use ($stokKeluar) {
                $produk = $stokKeluar->produk;

                // 1. Kembalikan jumlah ke stok_masuks
                foreach ($stokKeluar->fifoDetails as $detail) {
                    static::restoreFifoBatch($detail);
                }

                // 2. Kembalikan stok total produk
                $produk->increment('stok', $stokKeluar->jumlah);

                // 3. Hapus detail FIFO
                $stokKeluar->fifoDetails()->delete();

                // 4. Hapus pengeluaran (jika ada)
                if ($pengeluaran = $stokKeluar->pengeluaran) {
                    $pengeluaran->delete();
                }
            });
        });

    }

    /**
     * Kembalikan qty FIFO detail (satuan terkecil) ke batch stok_masuk asalnya.
     */
    protected static function restoreFifoBatch(StokKeluarDetail $detail): void
    {
        $batch = $detail->stokMasuk;
        if (!$batch) return;

        $batch->sisa_terkecil += $detail->jumlah;

        if ($batch->produk && $batch->produk->has_harga_eceran) {
            $converted = $batch->produk->konversiDariSatuanTerkecil($batch->sisa_terkecil, $batch->satuan_id);
            $batch->sisa_jumlah = $converted['qty_paket'] ?? $converted['qty'];
        } else {
            $batch->sisa_jumlah = $batch->sisa_terkecil;
        }

        $batch->save();
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
    public function pengeluaran()
    {
        return $this->hasOne(Pengeluaran::class, 'stok_keluar_id');
    }

    public function fifoDetails()
    {
        return $this->hasMany(StokKeluarDetail::class, 'stok_keluar_id');
    }

    public function stokMasuk()
    {
        return $this->belongsTo(StokMasuk::class, 'stok_masuk_id');
    }

}
