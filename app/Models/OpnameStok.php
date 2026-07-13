<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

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

    /**
     * Generate nomor opname otomatis: OPN-YYYYMM-XXXX
     *
     * Menggunakan lockForUpdate() agar pemanggilan bersamaan dari beberapa
     * transaksi DB (mis. 2 device menyimpan opname di saat yang sama)
     * saling menunggu, bukan membaca baris terakhir yang sama.
     * Hanya efektif jika dipanggil di dalam DB::transaction().
     * Sebagai pengaman tambahan untuk kasus nomor pertama di bulan tsb
     * (belum ada baris untuk di-lock), pemanggil tetap perlu retry-on-conflict
     * — lihat OpnameStok::createWithNomorAman().
     */
    public static function generateNomorOpname(): string
    {
        $prefix = 'OPN-' . now()->format('Ym') . '-';

        $last = static::withTrashed()
            ->where('nomor_opname', 'like', $prefix . '%')
            ->orderByDesc('nomor_opname')
            ->lockForUpdate()
            ->value('nomor_opname');

        $seq = $last
            ? (int) substr($last, strlen($prefix)) + 1
            : 1;

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Jalankan $callback (yang membuat OpnameStok + item-itemnya) di dalam
     * DB::transaction, dan retry seluruh transaksi jika terjadi bentrok
     * nomor_opname (mis. 2 device generate nomor otomatis yang sama persis
     * di saat yang sama). Aman karena DB::transaction otomatis rollback
     * penuh sebelum exception dilempar, sehingga percobaan ulang mulai dari
     * kondisi bersih.
     *
     * @param  callable(): mixed  $callback
     */
    public static function createWithNomorAman(callable $callback, int $maxAttempts = 3): mixed
    {
        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                return DB::transaction($callback);
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                $isNomorConflict = str_contains($e->getMessage(), 'opname_stoks_nomor_opname_unique');

                if (!$isNomorConflict || $attempt >= $maxAttempts) {
                    throw $e;
                }
                // ulangi: generateNomorOpname() akan dipanggil ulang oleh
                // $callback dengan data terbaru pada percobaan berikutnya.
            }
        }
    }
}
