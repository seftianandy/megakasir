<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Produk extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'produks';

    protected $fillable = [
        'nama_produk',
        'kategori_produk_id',
        'satuan_produk_id',
        'supplier_id',
        'harga_beli',
        'harga_jual',
        'stok',
        'stok_minimal',
        'keterangan',
        'gambar',
        'is_active',
        'kode_produk',
        'barcode',
        'allow_kode_diskon',
        'has_diskon_kuantitas',
        'has_harga_eceran',
        'is_titipan',
        'penitipan_item_id',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
        'harga_beli' => 'decimal:2',
        'harga_jual' => 'decimal:2',
        'is_active' => 'boolean',
        'allow_kode_diskon' => 'boolean',
        'has_diskon_kuantitas' => 'boolean',
        'has_harga_eceran' => 'boolean',
        'is_titipan' => 'boolean',
    ];

    protected static function booted()
    {
        // Saat produk di-soft-delete: nullify field unique agar tidak memblokir entri baru
        static::deleting(function ($produk) {
            if (!$produk->isForceDeleting()) {
                $produk->withoutEvents(function () use ($produk) {
                    $produk->updateQuietly([
                        'nama_produk' => '__deleted__' . $produk->id . '__' . $produk->nama_produk,
                        'kode_produk'  => $produk->kode_produk
                            ? '__deleted__' . $produk->id . '__' . $produk->kode_produk
                            : null,
                        'barcode'      => null,
                    ]);
                });
            }
        });

        // Saat produk di-restore: kembalikan nama dan kode produk semula
        static::restoring(function ($produk) {
            $id = $produk->id;
            $prefix = '__deleted__' . $id . '__';

            $nama = str_starts_with($produk->nama_produk, $prefix)
                ? substr($produk->nama_produk, strlen($prefix))
                : $produk->nama_produk;

            $kode = $produk->kode_produk && str_starts_with($produk->kode_produk, $prefix)
                ? substr($produk->kode_produk, strlen($prefix))
                : $produk->kode_produk;

            $produk->nama_produk = $nama;
            $produk->kode_produk = $kode;
        });

        static::updating(function ($produk) {
            // Track perubahan harga beli
            if ($produk->isDirty('harga_beli')) {
                $satuan = $produk->satuanProduk;

                ProdukHargaHistory::create([
                    'produk_id' => $produk->id,
                    'harga_eceran_id' => null,
                    'tipe' => 'beli',
                    'jenis_penjualan' => 'reguler',
                    'nama_satuan' => $satuan ? $satuan->nama_satuan : null,
                    'harga' => $produk->harga_beli,
                    'mulai_berlaku' => now(),
                ]);
            }

            // Track perubahan harga jual
            if ($produk->isDirty('harga_jual')) {
                $satuan = $produk->satuanProduk;

                ProdukHargaHistory::create([
                    'produk_id' => $produk->id,
                    'harga_eceran_id' => null,
                    'tipe' => 'jual',
                    'jenis_penjualan' => 'reguler',
                    'nama_satuan' => $satuan ? $satuan->nama_satuan : null,
                    'harga' => $produk->harga_jual,
                    'mulai_berlaku' => now(),
                ]);
            }
        });
    }

    // ==========================================
    // RELASI
    // ==========================================

    public function kategoriProduk()
    {
        return $this->belongsTo(KategoriProduk::class, 'kategori_produk_id');
    }

    public function satuanProduk()
    {
        return $this->belongsTo(SatuanProduk::class, 'satuan_produk_id');
    }

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'supplier_id');
    }

    public function penitipanItem()
    {
        return $this->belongsTo(PenitipanItem::class, 'penitipan_item_id');
    }

    /** Hanya produk toko (bukan barang titipan). */
    public function scopeBukanTitipan($query)
    {
        return $query->where('is_titipan', false);
    }

    public function detailTransaksi()
    {
        return $this->hasMany(DetailTransaksi::class, 'produk_id');
    }

    public function stokPenyesuaians()
    {
        return $this->hasMany(StokPenyesuaian::class, 'produk_id');
    }

    public function stokMasuk()
    {
        return $this->hasMany(StokMasuk::class, 'produk_id');
    }

    public function stokKeluar()
    {
        return $this->hasMany(StokKeluar::class, 'produk_id');
    }

    public function hargaHistories()
    {
        return $this->hasMany(ProdukHargaHistory::class, 'produk_id');
    }

    public function diskonKuantitas()
    {
        return $this->hasMany(DiskonKuantitas::class);
    }

    public function hargaEceran()
    {
        return $this->hasMany(HargaEceran::class);
    }

    public function diskonKuantitasAktif()
    {
        return $this->hasMany(DiskonKuantitas::class)->where('is_active', true);
    }

    public function hargaEceranAktif()
    {
        return $this->hasOne(HargaEceran::class)
            ->where('is_active', true)
            ->latest();
    }

    // ==========================================
    // METHOD KONVERSI SATUAN (BARU)
    // ==========================================

    /**
     * Konversi qty dari satuan apapun ke satuan terkecil (eceran)
     *
     * @param int $qty
     * @param int|null $satuanId ID satuan input (null = gunakan satuan produk)
     * @return int Qty dalam satuan terkecil
     */
    public function konversiKeSatuanTerkecil(int $qty, ?int $satuanId = null): int
    {
        // Jika tidak ada harga eceran, return qty langsung
        if (!$this->has_harga_eceran) {
            return $qty;
        }

        $hargaEceran = $this->hargaEceranAktif;

        if (!$hargaEceran) {
            return $qty;
        }

        // Jika satuanId tidak diberikan, gunakan satuan produk default
        $satuanId = $satuanId ?? $this->satuan_produk_id;

        // Jika satuan input = satuan eceran, return langsung
        if ($satuanId == $hargaEceran->satuan_eceran_id) {
            return $qty;
        }

        // Jika satuan input = satuan paket, kalikan dengan jumlah_per_paket
        if ($satuanId == $hargaEceran->satuan_paket_id) {
            return $qty * $hargaEceran->jumlah_per_paket;
        }

        // Default: return qty (jika satuan tidak dikenali)
        return $qty;
    }

    /**
     * Konversi qty dari satuan terkecil ke satuan lain
     *
     * @param int $qtyTerkecil
     * @param int|null $satuanTargetId
     * @return array ['qty' => int, 'satuan_id' => int, 'nama_satuan' => string]
     */
    public function konversiDariSatuanTerkecil(int $qtyTerkecil, ?int $satuanTargetId = null): array
    {
        // Jika tidak ada harga eceran, return qty langsung
        if (!$this->has_harga_eceran) {
            return [
                'qty' => $qtyTerkecil,
                'satuan_id' => $this->satuan_produk_id,
                'nama_satuan' => $this->satuanProduk->nama_satuan,
            ];
        }

        $hargaEceran = $this->hargaEceranAktif;

        if (!$hargaEceran) {
            return [
                'qty' => $qtyTerkecil,
                'satuan_id' => $this->satuan_produk_id,
                'nama_satuan' => $this->satuanProduk->nama_satuan,
            ];
        }

        // Jika target = satuan paket
        if ($satuanTargetId == $hargaEceran->satuan_paket_id) {
            $qtyPaket = floor($qtyTerkecil / $hargaEceran->jumlah_per_paket);
            $sisaEceran = $qtyTerkecil % $hargaEceran->jumlah_per_paket;

            return [
                'qty_paket' => $qtyPaket,
                'sisa_eceran' => $sisaEceran,
                'satuan_paket' => $hargaEceran->satuanPaket->nama_satuan,
                'satuan_eceran' => $hargaEceran->satuanEceran->nama_satuan,
                'display' => $qtyPaket > 0
                    ? "{$qtyPaket} {$hargaEceran->satuanPaket->nama_satuan}" . ($sisaEceran > 0 ? " + {$sisaEceran} {$hargaEceran->satuanEceran->nama_satuan}" : "")
                    : "{$sisaEceran} {$hargaEceran->satuanEceran->nama_satuan}",
            ];
        }

        // Default: return dalam satuan eceran
        return [
            'qty' => $qtyTerkecil,
            'satuan_id' => $hargaEceran->satuan_eceran_id,
            'nama_satuan' => $hargaEceran->satuanEceran->nama_satuan,
        ];
    }

    /**
     * Get ID satuan terkecil (eceran)
     */
    public function getSatuanTerkecilIdAttribute(): ?int
    {
        if (!$this->has_harga_eceran) {
            return $this->satuan_produk_id;
        }

        $hargaEceran = $this->hargaEceranAktif;

        return $hargaEceran ? $hargaEceran->satuan_eceran_id : $this->satuan_produk_id;
    }

    /**
     * Accessor: Display stok dalam format yang mudah dibaca
     */
    public function getStokDisplayAttribute(): string
    {
        return $this->formatJumlahTerkecil((int) $this->stok);
    }

    /**
     * Format jumlah (dalam satuan terkecil) jadi string mudah dibaca, mis.
     * "1 Bungkus + 2 Pcs" untuk produk multi-satuan, atau "7 Pcs" untuk produk biasa.
     */
    public function formatJumlahTerkecil(int $jumlah): string
    {
        if (!$this->has_harga_eceran) {
            return number_format($jumlah, 0, ',', '.') . ' ' . ($this->satuanProduk->nama_satuan ?? 'unit');
        }

        $hargaEceran = $this->hargaEceranAktif;

        if (!$hargaEceran || (int) $hargaEceran->jumlah_per_paket <= 0) {
            return number_format($jumlah, 0, ',', '.') . ' ' . ($hargaEceran?->satuanEceran?->nama_satuan ?? $this->satuanProduk->nama_satuan ?? 'unit');
        }

        $converted = $this->konversiDariSatuanTerkecil($jumlah, $hargaEceran->satuan_paket_id);

        return $converted['display'] ?? (number_format($jumlah, 0, ',', '.') . ' ' . $hargaEceran->satuanEceran->nama_satuan);
    }

    /** Apakah produk punya multi-satuan jual (pack & eceran) dengan konversi valid. */
    public function hasKonversiAktif(): bool
    {
        return (bool) ($this->has_harga_eceran
            && $this->hargaEceranAktif
            && (int) $this->hargaEceranAktif->jumlah_per_paket > 0);
    }

    public function satuanPaketLabel(): ?string
    {
        return $this->hargaEceranAktif?->satuanPaket?->nama_satuan;
    }

    public function satuanEceranLabel(): ?string
    {
        return $this->hargaEceranAktif?->satuanEceran?->nama_satuan ?? $this->satuanProduk?->nama_satuan;
    }

    /** Pecah jumlah (satuan terkecil) jadi [paket, eceran] untuk input/tampilan ganda. */
    public function decomposeJumlahTerkecil(int $jumlah): array
    {
        if (!$this->hasKonversiAktif()) {
            return ['paket' => 0, 'eceran' => $jumlah];
        }

        $jumlahPerPaket = (int) $this->hargaEceranAktif->jumlah_per_paket;

        return [
            'paket'  => intdiv($jumlah, $jumlahPerPaket),
            'eceran' => $jumlah % $jumlahPerPaket,
        ];
    }

    /** Gabungkan input paket+eceran jadi total jumlah dalam satuan terkecil. */
    public function gabungJumlahTerkecil(int $paket, int $eceran): int
    {
        if (!$this->hasKonversiAktif()) {
            return $eceran;
        }

        return ($paket * (int) $this->hargaEceranAktif->jumlah_per_paket) + $eceran;
    }

    // ==========================================
    // METHOD EXISTING (Tidak diubah)
    // ==========================================

    public function hitungHargaDenganDiskonKuantitas($qty): array
    {
        $hargaTotal = $this->harga_jual * $qty;
        $diskon = 0;
        $diskonKuantitas = null;

        if ($this->has_diskon_kuantitas) {
            $diskonKuantitas = DiskonKuantitas::forQty($this->id, $qty);

            if ($diskonKuantitas) {
                $diskon = $diskonKuantitas->hitungDiskon($this->harga_jual, $qty);
            }
        }

        return [
            'harga_satuan' => $this->harga_jual,
            'qty' => $qty,
            'subtotal' => $hargaTotal,
            'diskon' => $diskon,
            'total' => $hargaTotal - $diskon,
            'diskon_kuantitas' => $diskonKuantitas,
        ];
    }

    public function hitungHargaEceran($qty, $tipeSatuan = 'paket'): array
    {
        $hargaEceran = $this->hargaEceranAktif;

        if (!$hargaEceran) {
            return [
                'error' => 'Produk tidak memiliki pengaturan harga eceran',
            ];
        }

        $harga = $hargaEceran->hitungHarga($qty, $tipeSatuan);

        return [
            'harga_satuan' => $tipeSatuan === 'paket' ? $hargaEceran->harga_paket : $hargaEceran->harga_per_eceran,
            'qty' => $qty,
            'satuan' => $tipeSatuan,
            'total' => $harga,
            'harga_eceran' => $hargaEceran,
        ];
    }

    public function hitungHargaLengkap($qty, $tipeSatuan = 'standar'): array
    {
        $hargaSatuan = 0;
        $satuanId = null;
        $namaSatuan = '';
        $qtyReal = $qty;

        // 1. Tentukan harga dasar dan satuan
        if ($this->has_harga_eceran) {
            $hargaEceran = $this->hargaEceranAktif;

            if ($hargaEceran) {
                if ($tipeSatuan === 'eceran') {
                    $hargaSatuan = $hargaEceran->harga_per_eceran;
                    $satuanId = $hargaEceran->satuan_eceran_id;
                    $namaSatuan = $hargaEceran->satuanEceran->nama_satuan;
                    $qtyReal = $qty;
                } elseif ($tipeSatuan === 'paket') {
                    $hargaSatuan = $hargaEceran->harga_paket;
                    $satuanId = $hargaEceran->satuan_paket_id;
                    $namaSatuan = $hargaEceran->satuanPaket->nama_satuan;
                    $qtyReal = $qty * $hargaEceran->jumlah_per_paket;
                }
            }
        }

        if ($hargaSatuan == 0) {
            $hargaSatuan = $this->harga_jual;
            $satuanId = $this->satuan_produk_id;
            $namaSatuan = $this->satuanProduk->nama_satuan;
            $qtyReal = $qty;
        }

        $subtotal = $hargaSatuan * $qty;

        // 3. Cek diskon kuantitas berdasarkan satuan
        $diskon = 0;
        $diskonKuantitas = null;

        if ($this->has_diskon_kuantitas) {
            $diskonKuantitas = DiskonKuantitas::forQty($this->id, $qty, $satuanId)->first();

            if ($diskonKuantitas) {
                $diskon = $diskonKuantitas->hitungDiskon($hargaSatuan, $qty);
            }
        }

        $totalAkhir = $subtotal - $diskon;

        // 5. Hitung laba kotor
        $hpp = $this->harga_beli * $qtyReal;
        $labaKotor = $totalAkhir - $hpp;
        $marginPersen = $totalAkhir > 0 ? ($labaKotor / $totalAkhir) * 100 : 0;

        return [
            'produk_id' => $this->id,
            'nama_produk' => $this->nama_produk,
            'harga_satuan' => $hargaSatuan,
            'satuan_id' => $satuanId,
            'nama_satuan' => $namaSatuan,
            'tipe_satuan' => $tipeSatuan,
            'qty' => $qty,
            'qty_real' => $qtyReal,
            'subtotal' => $subtotal,
            'diskon' => $diskon,
            'total_akhir' => $totalAkhir,
            'harga_beli' => $this->harga_beli,
            'hpp' => $hpp,
            'laba_kotor' => $labaKotor,
            'margin_persen' => round($marginPersen, 2),
            'diskon_kuantitas' => $diskonKuantitas,
        ];
    }

    public function getOpsiSatuanAttribute(): array
    {
        $opsi = [];

        $hasHargaEceran = $this->has_harga_eceran && $this->hargaEceranAktif;

        if (!$hasHargaEceran) {
            $opsi[] = [
                'value' => 'standar',
                'label' => $this->satuanProduk->nama_satuan,
                'harga' => $this->harga_jual,
                'satuan_id' => $this->satuan_produk_id,
            ];

            return $opsi;
        }

        $hargaEceran = $this->hargaEceranAktif;

        $opsi[] = [
            'value' => 'paket',
            'label' => $hargaEceran->satuanPaket->nama_satuan,
            'harga' => (float) $hargaEceran->harga_paket,
            'isi' => $hargaEceran->jumlah_per_paket . ' ' . $hargaEceran->satuanEceran->nama_satuan,
            'satuan_id' => $hargaEceran->satuan_paket_id,
        ];

        $opsi[] = [
            'value' => 'eceran',
            'label' => $hargaEceran->satuanEceran->nama_satuan . ' (Eceran)',
            'harga' => (float) $hargaEceran->harga_per_eceran,
            'satuan_id' => $hargaEceran->satuan_eceran_id,
        ];

        return $opsi;
    }

    public function getGambarUrlAttribute()
    {
        return $this->gambar ? asset('storage/' . $this->gambar) : asset('images/default-product.png');
    }

    public function scopeSearchByBarcode($query, $searchTerm)
    {
        if (is_numeric($searchTerm) && strlen($searchTerm) >= 8) {
            return $query->where('barcode', $searchTerm);
        }

        return $query->where('nama_produk', 'like', '%' . $searchTerm . '%')
                    ->orWhere('kode_produk', 'like', '%' . $searchTerm . '%');
    }
}
