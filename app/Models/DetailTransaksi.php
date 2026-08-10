<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;

class DetailTransaksi extends Model
{
    use HasFactory;

    protected $table = 'detail_transaksis';

    protected array $fifoRecordsTemp = [];

    protected $fillable = [
        'transaksi_id',
        'produk_id',

        // Barang titipan (konsinyasi)
        'is_titipan',
        'penitipan_item_id',
        'keuntungan_toko',
        'hak_penjual',

        // Snapshot produk
        'nama_produk',
        'kode_produk',
        'barcode',

        // Satuan
        'satuan_id',
        'nama_satuan',
        'tipe_satuan',

        // Qty
        'jumlah',
        'qty_real',
        'qty_terkecil', // BARU

        // Harga & Diskon
        'harga_satuan',
        'nilai_diskon_per_item',
        'diskon_kuantitas_id',

        // Total
        'subtotal',
        'total_diskon',
        'total_akhir',
        'total_harga',

        // HPP & Laba
        'harga_beli_avg',
        'total_hpp',
        'laba_kotor',
        'margin_persen',
    ];

    protected $casts = [
        'is_titipan' => 'boolean',
        'keuntungan_toko' => 'decimal:2',
        'hak_penjual' => 'decimal:2',
        'jumlah' => 'integer',
        'qty_real' => 'integer',
        'qty_terkecil' => 'integer',
        'harga_satuan' => 'decimal:2',
        'nilai_diskon_per_item' => 'decimal:2',
        'subtotal' => 'decimal:2',
        'total_diskon' => 'decimal:2',
        'total_akhir' => 'decimal:2',
        'total_harga' => 'decimal:2',
        'harga_beli_avg' => 'decimal:2',
        'total_hpp' => 'decimal:2',
        'laba_kotor' => 'decimal:2',
        'margin_persen' => 'decimal:2',
    ];

    /**
     * Boot method untuk FIFO
     */
    protected static function booted()
    {
        static::creating(function ($detail) {
            // === BARANG TITIPAN (KONSINYASI) ===
            // Tidak melewati FIFO / stok_masuks. HPP dianggap = hak penjual
            // (uang yang menjadi hak penitip) sehingga laba_kotor = keuntungan toko.
            if ($detail->is_titipan) {
                $item = $detail->penitipanItem;

                if (!$item) {
                    throw new \Exception("Item titipan tidak ditemukan untuk detail transaksi");
                }

                if ($item->sisa < $detail->jumlah) {
                    throw new \Exception(
                        "Stok titipan tidak cukup untuk {$detail->nama_produk}. " .
                        "Dibutuhkan: {$detail->jumlah}, Tersedia: {$item->sisa}"
                    );
                }

                $detail->qty_terkecil = $detail->qty_terkecil ?: $detail->jumlah;
                $detail->qty_real = $detail->qty_real ?: $detail->jumlah;

                $totalAkhir = (float) ($detail->total_akhir ?? $detail->total_harga ?? 0);
                $hakPenjual = (float) $detail->hak_penjual; // sudah total (x qty) dari kasir

                $detail->harga_beli_avg = $detail->jumlah > 0 ? $hakPenjual / $detail->jumlah : 0;
                $detail->total_hpp = $hakPenjual;
                $detail->laba_kotor = $totalAkhir - $hakPenjual;
                $detail->margin_persen = $totalAkhir > 0
                    ? (($totalAkhir - $hakPenjual) / $totalAkhir) * 100
                    : 0;

                // Kurangi stok titipan: increment terjual (memicu sync produk.stok = sisa)
                $item->increment('jumlah_terjual', $detail->jumlah);

                return; // lewati seluruh proses FIFO produk toko
            }

            $produk = $detail->produk;

            if (!$produk) {
                throw new \Exception("Produk tidak ditemukan untuk detail transaksi");
            }

            // 1. KONVERSI QTY KE SATUAN TERKECIL
            $satuanId = $detail->satuan_id ?? $produk->satuan_produk_id;
            $qtyTerkecil = $produk->konversiKeSatuanTerkecil($detail->jumlah, $satuanId);
            $detail->qty_terkecil = $qtyTerkecil;

            // Set qty_real jika belum ada (untuk backward compatibility)
            if (!$detail->qty_real) {
                $detail->qty_real = $qtyTerkecil;
            }

            Log::info('DetailTransaksi CREATING', [
                'produk' => $produk->nama_produk,
                'qty_input' => $detail->jumlah,
                'satuan_id' => $satuanId,
                'qty_terkecil' => $qtyTerkecil,
                'stok_sebelum' => $produk->stok,
            ]);

            // 2. CEK STOK TERSEDIA
            $stokTersedia = StokMasuk::where('produk_id', $detail->produk_id)
                ->hasStock()
                ->sum('sisa_terkecil');

            if ($stokTersedia < $qtyTerkecil) {
                throw new \Exception(
                    "Stok tidak cukup untuk produk: {$produk->nama_produk}. " .
                    "Dibutuhkan: {$qtyTerkecil}, Tersedia: {$stokTersedia}"
                );
            }

            // 3. PROSES FIFO
            $sisaQtyTerkecil = $qtyTerkecil;
            $totalHPP = 0;
            $fifoRecords = [];

            $batches = StokMasuk::where('produk_id', $detail->produk_id)
                ->hasStock()
                ->fifo()
                ->get();

            foreach ($batches as $batch) {
                if ($sisaQtyTerkecil <= 0) break;

                $qtyDariBatch = min($sisaQtyTerkecil, $batch->sisa_terkecil);

                // Gunakan helper untuk dapat harga beli per unit terkecil
                $hargaPerUnit = $detail->getHargaBeliPerUnit($batch);

                $hppBatch = $qtyDariBatch * $hargaPerUnit;
                $totalHPP += $hppBatch;

                // Kurangi sisa_terkecil di batch
                $batch->kurangiStokTerkecil($qtyDariBatch);

                // Simpan untuk insert nanti (setelah detail_transaksi punya ID)
                $fifoRecords[] = [
                    'stok_masuk_id' => $batch->id,
                    'jumlah' => $qtyDariBatch, // Untuk backward compatibility
                    'qty_terkecil' => $qtyDariBatch,
                    'harga_beli' => $hargaPerUnit,
                    'total_hpp' => $hppBatch,
                ];

                $sisaQtyTerkecil -= $qtyDariBatch;

                Log::info('FIFO Batch Used', [
                    'batch_id' => $batch->id,
                    'qty_used_terkecil' => $qtyDariBatch,
                    'harga_beli_raw' => $batch->harga_beli,
                    'harga_beli_per_unit' => $hargaPerUnit,
                    'hpp_batch' => $hppBatch,
                    'sisa_batch_terkecil' => $batch->sisa_terkecil,
                ]);
            }

            if ($sisaQtyTerkecil > 0) {
                throw new \Exception(
                    "Stok FIFO tidak cukup untuk produk: {$produk->nama_produk}. " .
                    "Sisa tidak terpenuhi: {$sisaQtyTerkecil}"
                );
            }

            // 4. HITUNG HPP, LABA, MARGIN
            $hargaBeliAvg = $qtyTerkecil > 0 ? $totalHPP / $qtyTerkecil : 0;
            $totalAkhir = $detail->total_akhir ?? $detail->total_harga ?? 0;
            $labaKotor = $totalAkhir - $totalHPP;
            $marginPersen = $totalAkhir > 0 ? ($labaKotor / $totalAkhir) * 100 : 0;

            $detail->harga_beli_avg = $hargaBeliAvg;
            $detail->total_hpp = $totalHPP;
            $detail->laba_kotor = $labaKotor;
            $detail->margin_persen = $marginPersen;

            // 5. KURANGI STOK PRODUK (dalam satuan terkecil)
            $produk->decrement('stok', $qtyTerkecil);

            Log::info('DetailTransaksi HPP Calculated', [
                'detail_id' => $detail->id ?? 'pending',
                'qty_terkecil' => $qtyTerkecil,
                'total_hpp' => $totalHPP,
                'harga_beli_avg' => $hargaBeliAvg,
                'total_akhir' => $totalAkhir,
                'laba_kotor' => $labaKotor,
                'margin_persen' => round($marginPersen, 2),
                'stok_produk_sekarang' => $produk->fresh()->stok,
            ]);

            // Simpan FIFO records untuk insert setelah created
            // $detail->_fifoRecords = $fifoRecords;
            $detail->fifoRecordsTemp = $fifoRecords;
        });

        static::created(function ($detail) {
            // Insert FIFO records
            if (!empty($detail->fifoRecordsTemp)) {
                foreach ($detail->fifoRecordsTemp as $fifoData) {
                    DetailTransaksiFifo::create([
                        'detail_transaksi_id' => $detail->id,
                        'stok_masuk_id' => $fifoData['stok_masuk_id'],
                        'jumlah' => $fifoData['jumlah'],
                        'qty_terkecil' => $fifoData['qty_terkecil'],
                        'harga_beli' => $fifoData['harga_beli'],
                        'total_hpp' => $fifoData['total_hpp'],
                    ]);
                }

                // bersihkan
                $detail->fifoRecordsTemp = [];
            }
        });

        static::deleted(function ($detail) {
            // === BARANG TITIPAN: kembalikan counter terjual, tanpa FIFO ===
            if ($detail->is_titipan) {
                $item = $detail->penitipanItem;
                if ($item) {
                    $item->decrement('jumlah_terjual', $detail->jumlah);
                }

                Log::info('DetailTransaksi TITIPAN DELETED - terjual dikembalikan', [
                    'detail_id' => $detail->id,
                    'penitipan_item_id' => $detail->penitipan_item_id,
                    'jumlah' => $detail->jumlah,
                ]);

                return;
            }

            // Saat detail dihapus (transaksi dibatalkan), kembalikan stok FIFO
            Log::info('DetailTransaksi DELETED - Mengembalikan stok FIFO', [
                'detail_id' => $detail->id,
                'produk' => $detail->nama_produk,
                'qty_terkecil' => $detail->qty_terkecil,
            ]);

            // Kembalikan stok ke batch FIFO (reverse order)
            $fifoDetails = $detail->fifoDetails()->orderBy('id', 'desc')->get();

            foreach ($fifoDetails as $fifoDetail) {
                $batch = $fifoDetail->stokMasuk;
                if ($batch) {
                    $batch->sisa_terkecil += $fifoDetail->qty_terkecil;

                    // Update sisa_jumlah juga
                    if ($batch->produk && $batch->produk->has_harga_eceran) {
                        $converted = $batch->produk->konversiDariSatuanTerkecil(
                            $batch->sisa_terkecil,
                            $batch->satuan_id
                        );
                        $batch->sisa_jumlah = $converted['qty_paket'] ?? $converted['qty'];
                    } else {
                        $batch->sisa_jumlah = $batch->sisa_terkecil;
                    }

                    $batch->save();

                    Log::info('FIFO Batch Restored', [
                        'batch_id' => $batch->id,
                        'qty_restored_terkecil' => $fifoDetail->qty_terkecil,
                        'sisa_batch_sekarang_terkecil' => $batch->sisa_terkecil,
                    ]);
                }
            }

            // Kembalikan stok produk
            if ($detail->produk) {
                $detail->produk->increment('stok', $detail->qty_terkecil);

                Log::info('Stok Produk Restored', [
                    'produk_id' => $detail->produk_id,
                    'qty_restored_terkecil' => $detail->qty_terkecil,
                    'stok_sekarang' => $detail->produk->fresh()->stok,
                ]);
            }
        });
    }

    // ==========================================
    // RELASI
    // ==========================================

    public function transaksi()
    {
        return $this->belongsTo(Transaksi::class);
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class);
    }

    public function penitipanItem()
    {
        return $this->belongsTo(PenitipanItem::class, 'penitipan_item_id');
    }

    public function satuan()
    {
        return $this->belongsTo(SatuanProduk::class, 'satuan_id');
    }

    public function diskonKuantitas()
    {
        return $this->belongsTo(DiskonKuantitas::class);
    }

    public function fifoDetails()
    {
        return $this->hasMany(DetailTransaksiFifo::class, 'detail_transaksi_id');
    }

    // ==========================================
    // HELPER METHODS
    // ==========================================

    public function isNewStructure(): bool
    {
        return !is_null($this->subtotal);
    }

    public function getSubtotalValue(): float
    {
        if ($this->isNewStructure()) {
            return $this->subtotal;
        }
        return $this->total_harga;
    }

    public function getTotalAkhirValue(): float
    {
        if ($this->isNewStructure()) {
            return $this->total_akhir;
        }
        return $this->total_harga;
    }

    public function calculateTotalHpp(): float
    {
        return $this->fifoDetails->sum('total_hpp');
    }

    public function calculateLabaKotor(): float
    {
        return $this->getTotalAkhirValue() - $this->calculateTotalHpp();
    }

    public function calculateMarginPersen(): float
    {
        $totalAkhir = $this->getTotalAkhirValue();
        if ($totalAkhir == 0) return 0;

        return ($this->calculateLabaKotor() / $totalAkhir) * 100;
    }

    public function updateHppDanLaba(): void
    {
        $totalHpp = $this->calculateTotalHpp();
        $labaKotor = $this->calculateLabaKotor();
        $marginPersen = $this->calculateMarginPersen();

        $totalQty = $this->fifoDetails->sum('qty_terkecil');
        $hargaBeliAvg = $totalQty > 0 ? $totalHpp / $totalQty : 0;

        $this->update([
            'harga_beli_avg' => $hargaBeliAvg,
            'total_hpp' => $totalHpp,
            'laba_kotor' => $labaKotor,
            'margin_persen' => $marginPersen,
        ]);
    }

    public function getNamaProdukDisplayAttribute(): string
    {
        return $this->nama_produk ?? $this->produk->nama_produk ?? 'Produk Tidak Diketahui';
    }

    /**
     * Accessor: Display qty dengan satuan
     */
    public function getQtyDisplayAttribute(): string
    {
        if (!$this->produk || !$this->produk->has_harga_eceran) {
            return $this->jumlah . ' ' . ($this->nama_satuan ?? 'unit');
        }

        $converted = $this->produk->konversiDariSatuanTerkecil(
            $this->qty_terkecil,
            $this->satuan_id
        );

        return $converted['display'] ?? ($this->qty_terkecil . ' unit');
    }

    /**
     * Hitung harga beli per unit terkecil (pcs) dari batch stok masuk
     */
    public function getHargaBeliPerUnit($batch): float
    {
        $produk = $this->produk;

        // Default: harga beli langsung dari batch
        $hargaPerUnit = $batch->harga_beli;

        // Cek apakah produk punya data harga eceran
        $hargaEceran = $produk->hargaEceran()->first();

        if ($hargaEceran && $batch->satuan_id == $hargaEceran->satuan_paket_id) {
            $isiPerPack = $hargaEceran->jumlah_per_paket ?? 1;
            if ($isiPerPack > 0) {
                $hargaPerUnit = $batch->harga_beli / $isiPerPack;
            }
        }

        return $hargaPerUnit;
    }
}
