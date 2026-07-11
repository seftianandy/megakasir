<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Log;
use App\Services\JurnalService;

class StokMasuk extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'stok_masuks';

    protected $fillable = [
        'nota_pembelian_id',
        'produk_id',
        'jumlah',
        'jumlah_order',
        'jumlah_diterima',
        'selisih',
        'catatan_selisih',
        'sisa_jumlah',
        'satuan_id',
        'jumlah_terkecil',
        'sisa_terkecil',
        'tanggal_masuk',
        'tanggal_kadaluarsa',
        'keterangan',
        'harga_beli',
        'user_id',
    ];

    protected $casts = [
        'tanggal_masuk'      => 'datetime',
        'tanggal_kadaluarsa' => 'date',
        'jumlah'          => 'integer',
        'jumlah_order'    => 'integer',
        'jumlah_diterima' => 'integer',
        'selisih'         => 'integer',
        'sisa_jumlah'     => 'integer',
        'jumlah_terkecil' => 'integer',
        'sisa_terkecil'   => 'integer',
        'harga_beli'      => 'decimal:2',
    ];

    protected static function booted()
    {
        static::creating(function ($stokMasuk) {
            Log::info('StokMasuk CREATING', [
                'produk_id' => $stokMasuk->produk_id,
                'jumlah'    => $stokMasuk->jumlah,
                'satuan_id' => $stokMasuk->satuan_id,
            ]);
        });

        static::created(function ($stokMasuk) {
            // Cek status nota — jika masih order/proses, jangan proses stok dulu
            $notaStatus = $stokMasuk->notaPembelian?->status ?? NotaPembelian::STATUS_SELESAI;

            if (in_array($notaStatus, [NotaPembelian::STATUS_ORDER, NotaPembelian::STATUS_PROSES])) {
                // Hanya simpan jumlah_order, belum update stok
                $satuanId = $stokMasuk->satuan_id ?? $stokMasuk->produk?->satuan_produk_id;
                $stokMasuk->forceFill([
                    'jumlah_order'    => $stokMasuk->jumlah,
                    'jumlah_diterima' => null,
                    'satuan_id'       => $satuanId,
                ])->saveQuietly();

                Log::info('StokMasuk CREATING (order mode — stok pending)', [
                    'stok_masuk_id' => $stokMasuk->id,
                    'nota_status'   => $notaStatus,
                ]);
                return; // Stok, pengeluaran, jurnal ditunda sampai nota selesai
            }

            // Status selesai / flash / tanpa nota — langsung proses
            $stokMasuk->prosesSelesai();
        });

        static::deleting(function ($stokMasuk) {
            // Jika sudah trashed (soft-deleted) sebelumnya, berarti stok produk
            // sudah dikurangi saat soft delete tadi — jangan kurangi dua kali
            // saat baris ini kemudian di-force delete.
            if ($stokMasuk->isForceDeleting() && $stokMasuk->trashed()) {
                return;
            }

            if ($stokMasuk->sisa_terkecil > 0 && $stokMasuk->produk) {
                $stokMasuk->produk->decrement('stok', $stokMasuk->sisa_terkecil);

                Log::info('StokMasuk DELETING - Stok produk dikurangi', [
                    'stok_masuk_id' => $stokMasuk->id,
                    'produk_id'     => $stokMasuk->produk_id,
                    'sisa_terkecil' => $stokMasuk->sisa_terkecil,
                ]);
            }
        });
    }

    /**
     * Proses stok + pengeluaran + jurnal saat item dikonfirmasi selesai diterima.
     * Dipanggil saat:
     * - Nota berstatus 'selesai' (dari NotaPembelian::selesaikan())
     * - Atau saat created dengan nota langsung selesai / flash / tanpa nota
     */
    public function prosesSelesai(): void
    {
        $produk = $this->produk;

        if (!$produk) {
            Log::warning('StokMasuk prosesSelesai: produk tidak ditemukan', ['id' => $this->id]);
            return;
        }

        // 1️⃣ Pastikan harga beli ada
        if (!$this->harga_beli || $this->harga_beli <= 0) {
            $this->harga_beli = $produk->harga_beli;
        }

        // 2️⃣ Konversi ke satuan terkecil
        $satuanId = $this->satuan_id ?? $produk->satuan_produk_id;
        $jumlahTerkecil = $produk->konversiKeSatuanTerkecil($this->jumlah, $satuanId);

        // 3️⃣ Update stok produk
        $produk->increment('stok', $jumlahTerkecil);

        // 4️⃣ Catat pengeluaran pembelian
        $nilaiPembelian = $this->jumlah * $this->harga_beli;

        // Cek jika pengeluaran sudah ada (hindari duplikat jika dipanggil ulang)
        if (!$this->pengeluaran()->exists()) {
            Pengeluaran::create([
                'nama_pengeluaran'    => 'Pembelian Stok: ' . $produk->nama_produk,
                'jumlah_pengeluaran'  => $nilaiPembelian,
                'tanggal_pengeluaran' => $this->tanggal_masuk,
                'stok_masuk_id'       => $this->id,
                'deskripsi'           => "Pembelian {$this->jumlah} unit",
            ]);
        }

        // 5️⃣ Set field final
        $this->forceFill([
            'jumlah_diterima' => $this->jumlah,
            'jumlah_order'    => $this->jumlah_order ?? $this->jumlah,
            'sisa_jumlah'     => $this->jumlah,
            'satuan_id'       => $satuanId,
            'jumlah_terkecil' => $jumlahTerkecil,
            'sisa_terkecil'   => $jumlahTerkecil,
            'harga_beli'      => $this->harga_beli,
        ])->saveQuietly();

        // 6️⃣ Buat jurnal
        if ($this->harga_beli > 0) {
            app(JurnalService::class)->pembelianStok($this);
        }

        Log::info('StokMasuk prosesSelesai OK', [
            'stok_masuk_id' => $this->id,
            'jumlah'        => $this->jumlah,
            'nilai'         => $nilaiPembelian,
        ]);
    }

    // ==========================================
    // RELASI
    // ==========================================

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    public function notaPembelian()
    {
        return $this->belongsTo(NotaPembelian::class, 'nota_pembelian_id');
    }

    public function satuan()
    {
        return $this->belongsTo(SatuanProduk::class, 'satuan_id');
    }

    public function pengeluaran()
    {
        return $this->hasOne(Pengeluaran::class, 'stok_masuk_id');
    }

    public function transaksiFifoDetails()
    {
        return $this->hasMany(DetailTransaksiFifo::class, 'stok_masuk_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    // ==========================================
    // METHOD FIFO (BARU)
    // ==========================================

    /**
     * Kurangi stok tersisa dalam satuan terkecil (untuk FIFO)
     */
    public function kurangiStokTerkecil(int $qtyTerkecil): bool
    {
        if ($this->sisa_terkecil < $qtyTerkecil) {
            return false; // Stok tidak cukup
        }

        $this->sisa_terkecil -= $qtyTerkecil;

        // Update juga sisa_jumlah dalam satuan input (untuk display)
        if ($this->produk && $this->produk->has_harga_eceran) {
            $converted = $this->produk->konversiDariSatuanTerkecil($this->sisa_terkecil, $this->satuan_id);
            $this->sisa_jumlah = $converted['qty_paket'] ?? $converted['qty'];
        } else {
            $this->sisa_jumlah = $this->sisa_terkecil;
        }

        $this->save();

        return true;
    }

    /**
     * Scope untuk batch yang masih ada stoknya (dalam satuan terkecil)
     */
    public function scopeHasStock($query)
    {
        return $query->where('sisa_terkecil', '>', 0);
    }

    /**
     * Scope FIFO (oldest first)
     */
    public function scopeFifo($query)
    {
        return $query->orderBy('tanggal_masuk', 'asc')
                     ->orderBy('id', 'asc');
    }

    /**
     * Accessor: Display stok tersisa
     */
    public function getSisaStokDisplayAttribute(): string
    {
        if (!$this->produk || !$this->produk->has_harga_eceran) {
            return $this->sisa_terkecil . ' ' . ($this->satuan->nama_satuan ?? 'unit');
        }

        $converted = $this->produk->konversiDariSatuanTerkecil($this->sisa_terkecil, $this->satuan_id);

        return $converted['display'] ?? ($this->sisa_terkecil . ' unit');
    }

    // ==========================================
    // SCOPE & ACCESSOR KADALUARSA
    // ==========================================

    /** Batch dengan stok kadaluarsa dalam <=30 hari ke depan (masih ada sisa stok). */
    public function scopeMendekatiKadaluarsa($query, int $hari = 30)
    {
        return $query->whereNotNull('tanggal_kadaluarsa')
            ->whereDate('tanggal_kadaluarsa', '>=', now()->startOfDay())
            ->whereDate('tanggal_kadaluarsa', '<=', now()->addDays($hari)->endOfDay())
            ->where('sisa_terkecil', '>', 0);
    }

    /** Batch yang tanggal kadaluarsanya sudah lewat (masih ada sisa stok). */
    public function scopeSudahKadaluarsa($query)
    {
        return $query->whereNotNull('tanggal_kadaluarsa')
            ->whereDate('tanggal_kadaluarsa', '<', now()->startOfDay())
            ->where('sisa_terkecil', '>', 0);
    }

    /**
     * Selisih hari ke tanggal_kadaluarsa. Positif = masih sisa sekian hari,
     * negatif = sudah lewat sekian hari, null jika tanggal_kadaluarsa kosong.
     */
    public function getSisaHariKadaluarsaAttribute(): ?int
    {
        if (!$this->tanggal_kadaluarsa) {
            return null;
        }

        return (int) now()->startOfDay()->diffInDays($this->tanggal_kadaluarsa, false);
    }
}
