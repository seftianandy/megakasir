<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PenitipanItem extends Model
{
    use HasFactory;

    protected $table = 'penitipan_items';

    protected $fillable = [
        'penitipan_id',
        'produk_id',
        'nama_produk',
        'harga_jual',
        'keuntungan_toko',
        'hak_penjual',
        'jumlah_titip',
        'jumlah_terjual',
        'jumlah_dikembalikan',
    ];

    protected $casts = [
        'harga_jual' => 'decimal:2',
        'keuntungan_toko' => 'decimal:2',
        'hak_penjual' => 'decimal:2',
        'jumlah_titip' => 'integer',
        'jumlah_terjual' => 'integer',
        'jumlah_dikembalikan' => 'integer',
    ];

    protected static function booted()
    {
        // Hak penjual selalu = harga jual - keuntungan toko
        static::saving(function ($item) {
            $item->hak_penjual = (float) $item->harga_jual - (float) $item->keuntungan_toko;
        });

        // Setelah dibuat: buat Produk toko-facing agar muncul di kasir
        static::created(function ($item) {
            if (! $item->produk_id) {
                $produk = $item->buatProdukTitipan();
                $item->updateQuietly(['produk_id' => $produk->id]);
            }
        });

        // Sinkronkan stok Produk = sisa setiap counter berubah
        static::updated(function ($item) {
            if ($item->wasChanged(['jumlah_titip', 'jumlah_terjual', 'jumlah_dikembalikan', 'harga_jual'])) {
                $item->syncProduk();
            }
        });

        static::deleting(function ($item) {
            // Nonaktifkan/hapus produk titipan terkait agar hilang dari kasir
            if ($item->produk) {
                $item->produk->update(['is_active' => false]);
                $item->produk->delete();
            }
        });
    }

    // ==========================================
    // RELASI
    // ==========================================

    public function penitipan()
    {
        return $this->belongsTo(Penitipan::class, 'penitipan_id');
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }

    // ==========================================
    // ACCESSORS
    // ==========================================

    public function getSisaAttribute(): int
    {
        return (int) $this->jumlah_titip - (int) $this->jumlah_terjual - (int) $this->jumlah_dikembalikan;
    }

    // ==========================================
    // HELPER: PRODUK TITIPAN
    // ==========================================

    /** Buat Produk toko-facing untuk item titipan ini. */
    public function buatProdukTitipan(): Produk
    {
        $penjualNama = $this->penitipan?->penjual?->nama ?? 'Titipan';

        return Produk::create([
            'nama_produk' => $this->generateNamaProdukUnik($penjualNama),
            'kategori_produk_id' => static::kategoriTitipanId(),
            'satuan_produk_id' => static::satuanTitipanId(),
            'supplier_id' => static::supplierTitipanId(),
            'harga_beli' => $this->hak_penjual,
            'harga_jual' => $this->harga_jual,
            'stok' => $this->sisa,
            'stok_minimal' => 0,
            'keterangan' => 'Barang titipan dari ' . $penjualNama,
            'is_active' => true,
            'is_titipan' => true,
            'penitipan_item_id' => $this->id,
        ]);
    }

    /** Sinkronkan atribut Produk terkait (stok = sisa, harga). */
    public function syncProduk(): void
    {
        $produk = $this->produk;

        if (! $produk) {
            return;
        }

        $produk->updateQuietly([
            'stok' => $this->sisa,
            'harga_jual' => $this->harga_jual,
            'harga_beli' => $this->hak_penjual,
        ]);
    }

    protected function generateNamaProdukUnik(string $penjualNama): string
    {
        $base = trim($this->nama_produk . ' (' . $penjualNama . ')');
        $nama = $base;
        $i = 1;

        while (Produk::withTrashed()->where('nama_produk', $nama)->exists()) {
            $nama = $base . ' #' . (++$i);
        }

        return $nama;
    }

    // ==========================================
    // MASTER PLACEHOLDER (kategori/satuan/supplier titipan)
    // ==========================================

    public static function kategoriTitipanId(): int
    {
        return KategoriProduk::firstOrCreate(
            ['nama_kategori' => 'Barang Titipan'],
            ['keterangan' => 'Kategori khusus produk konsinyasi/barang titipan']
        )->id;
    }

    public static function satuanTitipanId(): int
    {
        return SatuanProduk::firstOrCreate(
            ['nama_satuan' => 'Pcs'],
            ['keterangan' => 'Satuan default']
        )->id;
    }

    public static function supplierTitipanId(): int
    {
        return Supplier::firstOrCreate(
            ['name' => 'Barang Titipan'],
            [
                'alamat' => '-',
                'telepon' => '-',
                'keterangan' => 'Supplier placeholder untuk produk barang titipan',
            ]
        )->id;
    }
}
