<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class StokMasuk extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'stok_masuks';

    protected $fillable = [
        'produk_id',
        'jumlah',
        'sisa_jumlah',
        'tanggal_masuk',
        'keterangan',
        'harga_beli',
    ];

    protected $casts = [
        'tanggal_masuk' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'deleted_at' => 'datetime',
    ];

    protected static function booted()
    {
        static::created(function ($stokMasuk) {
            // Tambahkan jumlah ke stok produk
            $stokMasuk->produk->increment('stok', $stokMasuk->jumlah);

            // Ambil harga beli dari produk
            $hargaBeli = $stokMasuk->produk->harga_beli;
            $hargaBeliFormat = number_format($hargaBeli, 0, ',', '.');

            // Simpan catatan pengeluaran
            Pengeluaran::create([
                'nama_pengeluaran' => 'Pembelian Stok: ' . $stokMasuk->produk->nama_produk,
                'jumlah_pengeluaran' => $stokMasuk->jumlah * $hargaBeli,
                'tanggal_pengeluaran' => $stokMasuk->tanggal_masuk,
                'deskripsi' => 'Stok masuk ' .$stokMasuk->jumlah. ' item @' .$hargaBeliFormat. ' . Stok masuk otomatis, ID StokMasuk #' . $stokMasuk->id,
                'stok_masuk_id' => $stokMasuk->id,
            ]);

            // Set sisa_jumlah tanpa memicu event updated()
            $stokMasuk->forceFill([
                'sisa_jumlah' => $stokMasuk->jumlah,
                'harga_beli' => $hargaBeli
            ])->saveQuietly();
        });

        // static::updated(function ($stokMasuk) {
        //     // Ambil stok sebelumnya (harus enable "dirty" tracking)
        //     $originalJumlah = $stokMasuk->getOriginal('jumlah');
        //     $selisihStok = $stokMasuk->jumlah - $originalJumlah;

        //     $hargaBeli = $stokMasuk->produk->harga_beli;
        //     $hargaBeliFormat = number_format($hargaBeli, 0, ',', '.');

        //     if ($selisihStok !== 0) {
        //         $stokMasuk->produk->increment('stok', $selisihStok);
        //     }

        //     // Update sisa_jumlah disamakan dengan jumlah terbaru
        //     $stokMasuk->updateQuietly([
        //         'sisa_jumlah' => $stokMasuk->jumlah,
        //     ]);

        //     // Update juga pengeluaran jika ada
        //     $pengeluaran = $stokMasuk->pengeluaran;
        //     if ($pengeluaran) {
        //         $pengeluaran->update([
        //             'jumlah_pengeluaran' => $stokMasuk->jumlah * $stokMasuk->produk->harga_beli,
        //             'tanggal_pengeluaran' => $stokMasuk->tanggal_masuk,
        //             'deskripsi' => 'Stok masuk ' .$stokMasuk->jumlah. ' item @' .$hargaBeliFormat. '. Diperbarui otomatis dari StokMasuk #' . $stokMasuk->id,
        //         ]);
        //     }
        // });

        // // Jika kamu ingin juga mengurangi stok saat record dihapus
        // static::deleted(function ($stokMasuk) {
        //     $stokMasuk->produk->decrement('stok', $stokMasuk->jumlah);
        // });
    }

    public function produk()
    {
        return $this->belongsTo(Produk::class, 'produk_id');
    }
    public function pengeluaran()
    {
        return $this->hasOne(Pengeluaran::class, 'stok_masuk_id');
    }

    public function transaksiFifoDetails()
    {
        return $this->hasMany(DetailTransaksiFifo::class, 'stok_masuk_id');
    }
}
