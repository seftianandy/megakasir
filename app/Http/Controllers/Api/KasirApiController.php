<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Produk;
use App\Models\Transaksi;
use App\Models\MetodePembayaran;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Requests\StoreTransaksiRequest;

class KasirApiController extends Controller
{
    // public function listProduk()
    // {
    //     return response()->json(Produk::orderBy('id')->get());
    // }

    public function listProduk()
    {
        try {
            $produks = Produk::with([
                'kategoriProduk',
                'satuanProduk',
                'hargaEceranAktif.satuanPaket',
                'hargaEceranAktif.satuanEceran'
            ])
            ->where('is_active', true)
            ->orderBy('nama_produk')
            ->get()
            ->map(function($produk) {
                return [
                    'id' => $produk->id,
                    'nama_produk' => $produk->nama_produk,
                    'kode_produk' => $produk->kode_produk,
                    'barcode' => $produk->barcode,
                    'harga_jual' => $produk->harga_jual,
                    'hpp' => $produk->hpp,
                    'stok' => $produk->stok,
                    'gambar' => $produk->gambar,
                    'satuan_id' => $produk->satuan_id,
                    'satuan' => $produk->satuanProduk,
                    'kategori' => $produk->kategoriProduk,
                    'has_harga_eceran' => $produk->has_harga_eceran,
                    'harga_eceran_aktif' => $produk->hargaEceranAktif,
                    'opsi_satuan' => $produk->opsi_satuan, // Accessor dari Model Produk
                ];
            });

            return response()->json([
                'success' => true,
                'data' => $produks
            ]);
        } catch (\Exception $e) {
            Log::error('Error listProduk API: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat data produk'
            ], 500);
        }
    }

    public function listMetodePembayaran()
    {
        return response()->json(MetodePembayaran::orderBy('id')->get());
    }

    public function simpanTransaksi(StoreTransaksiRequest $request)
    {
        $validated = $request->validated();

        DB::beginTransaction();
        try {
            $kodeTransaksi = 'TRX-' . strtoupper(Str::random(8));

            $total = 0;
            foreach ($validated['items'] as $item) {
                $produk = Produk::find($item['produk_id']);
                if ($item['jumlah'] > $produk->stok) {
                    return response()->json(['message' => 'Stok tidak mencukupi untuk produk: ' . $produk->nama_produk], 400);
                }
                $total += $produk->harga_jual * $item['jumlah'];
            }

            $diskon = $validated['diskon'] ?? 0;
            $totalSetelahDiskon = $total - ($total * $diskon / 100);

            if ($validated['total_bayar'] < $totalSetelahDiskon) {
                return response()->json(['message' => 'Uang dibayar tidak mencukupi'], 400);
            }

            $transaksi = Transaksi::create([
                'user_id' => Auth::id(),
                'diskon' => $diskon,
                'total_setelah_diskon' => $totalSetelahDiskon,
                'total_bayar' => $validated['total_bayar'],
                'nota_transaksi' => $kodeTransaksi,
                'keterangan' => 'Transaksi dari API',
                'metode_pembayaran_id' => $validated['metode_pembayaran_id'],
            ]);

            foreach ($validated['items'] as $item) {
                $produk = Produk::find($item['produk_id']);
                $subtotal = $produk->harga_jual * $item['jumlah'];

                $transaksi->detailTransaksi()->create([
                    'produk_id' => $produk->id,
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $produk->harga_jual,
                    'total_harga' => $subtotal,
                ]);

                // Update stok
                $produk->stok -= $item['jumlah'];
                $produk->save();
            }

            DB::commit();

            return response()->json([
                'message' => 'Transaksi berhasil',
                'transaksi' => $transaksi->load(['user', 'detailTransaksi.produk', 'metodePembayaran']),
                'nota' => $kodeTransaksi,
                'kembalian' => $validated['total_bayar'] - $totalSetelahDiskon,
            ]);
        } catch (\Throwable $e) {
            DB::rollBack();
            return response()->json(['message' => 'Gagal menyimpan transaksi', 'error' => $e->getMessage()], 500);
        }
    }

    public function hitungHarga(Request $request)
    {
        $request->validate([
            'produk_id' => 'required|exists:produks,id',
            'jumlah' => 'required|numeric|min:1',
            'satuan_id' => 'required'
        ]);

        $produk = Produk::with('hargaEceranAktif')->findOrFail($request->produk_id);

        $result = $produk->hitungHargaLengkap(
            $request->jumlah,
            $request->satuan_id
        );

        return response()->json([
            'success' => true,
            'data' => $result
        ]);
    }

}
