<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\DB;

class NotaPembelian extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'nota_pembelians';

    // Status constants
    const STATUS_ORDER   = 'order';
    const STATUS_PROSES  = 'proses';
    const STATUS_SELESAI = 'selesai';

    protected $fillable = [
        'no_nota',
        'is_auto_generated',
        'supplier_id',
        'tanggal_nota',
        'total_nilai',
        'keterangan',
        'user_id',
        // Workflow
        'status',
        'is_flash',
        'tanggal_order',
        'tanggal_proses',
        'tanggal_selesai',
    ];

    protected $casts = [
        'tanggal_nota'    => 'date',
        'total_nilai'     => 'decimal:2',
        'is_auto_generated' => 'boolean',
        'is_flash'          => 'boolean',
        'tanggal_order'     => 'datetime',
        'tanggal_proses'    => 'datetime',
        'tanggal_selesai'   => 'datetime',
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

    public function logs()
    {
        return $this->hasMany(NotaPembelianLog::class, 'nota_pembelian_id')
            ->orderBy('created_at', 'asc');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // ─── Methods ──────────────────────────────────────────────────────────────

    /**
     * Generate nomor nota otomatis: NP-YYYYMM-XXXX
     *
     * Menggunakan lockForUpdate() agar pemanggilan bersamaan dari beberapa
     * transaksi DB (mis. 2 device menyimpan stok masuk di saat yang sama)
     * saling menunggu, bukan membaca baris terakhir yang sama.
     * Hanya efektif jika dipanggil di dalam DB::transaction().
     * Sebagai pengaman tambahan untuk kasus nomor pertama di bulan tsb
     * (belum ada baris untuk di-lock), pemanggil tetap perlu retry-on-conflict
     * — lihat NotaPembelian::createWithNomorAman().
     */
    public static function generateNoNota(): string
    {
        $prefix = 'NP-' . now()->format('Ym') . '-';

        $last = static::withTrashed()
            ->where('no_nota', 'like', $prefix . '%')
            ->orderByDesc('no_nota')
            ->lockForUpdate()
            ->value('no_nota');

        $seq = $last
            ? (int) substr($last, strlen($prefix)) + 1
            : 1;

        return $prefix . str_pad($seq, 4, '0', STR_PAD_LEFT);
    }

    /**
     * Jalankan $callback (yang membuat NotaPembelian + item-itemnya) di dalam
     * DB::transaction, dan retry seluruh transaksi jika terjadi bentrok
     * no_nota (mis. 2 device generate nomor otomatis yang sama persis di
     * saat yang sama). Aman karena DB::transaction otomatis rollback penuh
     * sebelum exception dilempar, sehingga percobaan ulang mulai dari kondisi
     * bersih.
     *
     * @param  callable(): mixed  $callback
     */
    public static function createWithNomorAman(callable $callback, int $maxAttempts = 5): mixed
    {
        $attempt = 0;

        while (true) {
            $attempt++;

            try {
                return DB::transaction($callback);
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                $isNoNotaConflict = str_contains($e->getMessage(), 'nota_pembelians_no_nota_unique');

                if (!$isNoNotaConflict || $attempt >= $maxAttempts) {
                    throw $e;
                }
                // ulangi: generateNoNota() akan dipanggil ulang oleh $callback
                // dengan data terbaru pada percobaan berikutnya.
            }
        }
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

    /**
     * Transisi status ke 'proses'
     * Boleh dari status 'order'
     */
    public function mulaiProses(?string $catatan = null): void
    {
        if ($this->status !== self::STATUS_ORDER) {
            throw new \Exception("Nota tidak dalam status 'order', tidak bisa dipindah ke 'proses'.");
        }

        $statusDari = $this->status;

        $this->update([
            'status'         => self::STATUS_PROSES,
            'tanggal_proses' => now(),
        ]);

        $this->catatLog($statusDari, self::STATUS_PROSES, $catatan ?? 'Pengiriman sedang diproses.');
    }

    /**
     * Transisi status ke 'selesai'
     * Boleh dari 'order' atau 'proses'
     * Akan memproses seluruh item: update stok, pengeluaran, jurnal
     */
    public function selesaikan(array $itemUpdates = [], ?string $catatan = null): void
    {
        if ($this->status === self::STATUS_SELESAI) {
            throw new \Exception("Nota sudah dalam status selesai.");
        }

        DB::transaction(function () use ($itemUpdates, $catatan) {
            $statusDari = $this->status;

            // Update jumlah_diterima per item jika diberikan
            foreach ($itemUpdates as $stokMasukId => $data) {
                $item = $this->stokMasuks()->find($stokMasukId);
                if (!$item) continue;

                $jumlahDiterima = (int) ($data['jumlah_diterima'] ?? $item->jumlah_order ?? $item->jumlah);
                $selisih = $jumlahDiterima - ($item->jumlah_order ?? $item->jumlah);

                $keterangan = $item->keterangan;
                if ($keterangan) {
                    $oldQty = $item->jumlah_order ?? $item->jumlah;
                    // Hapus suffix order jika ada: " (order X item)" atau "(order X item)"
                    $keterangan = preg_replace('/\s*\(order\s+' . $oldQty . '\s+item\)\s*/i', '', $keterangan);
                    // Ganti "[oldQty] item" dengan "[jumlahDiterima] item"
                    $keterangan = str_replace($oldQty . ' item', $jumlahDiterima . ' item', $keterangan);
                }

                $item->forceFill([
                    'jumlah'          => $jumlahDiterima, // jumlah aktual yang masuk stok
                    'jumlah_diterima' => $jumlahDiterima,
                    'selisih'         => $selisih,
                    'catatan_selisih' => $data['catatan_selisih'] ?? null,
                    'keterangan'      => $keterangan,
                ])->saveQuietly();

                // Trigger proses stok+pengeluaran+jurnal untuk item ini
                $item->prosesSelesai();
            }

            // Update nota
            $this->update([
                'status'           => self::STATUS_SELESAI,
                'tanggal_selesai'  => now(),
            ]);

            $this->recalculateTotal();

            $this->catatLog($statusDari, self::STATUS_SELESAI, $catatan ?? 'Barang diterima dan stok diperbarui.');
        });
    }

    /**
     * Catat log transisi status
     */
    public function catatLog(?string $statusDari, string $statusKe, ?string $catatan = null): NotaPembelianLog
    {
        return $this->logs()->create([
            'status_dari' => $statusDari,
            'status_ke'   => $statusKe,
            'catatan'     => $catatan,
            'user_id'     => auth()->id(),
        ]);
    }

    /**
     * Label status untuk tampilan
     */
    public static function labelStatus(string $status): string
    {
        return match ($status) {
            'order'   => 'Order',
            'proses'  => 'Proses',
            'selesai' => 'Selesai',
            default   => ucfirst($status),
        };
    }

    /**
     * Warna badge untuk status
     */
    public static function warnaBadgeStatus(string $status): string
    {
        return match ($status) {
            'order'   => 'warning',
            'proses'  => 'info',
            'selesai' => 'success',
            default   => 'gray',
        };
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    public function getJumlahItemAttribute(): int
    {
        return $this->stokMasuks()->count();
    }
}
