<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Pelanggan;
use App\Models\PembayaranKasbon;
use App\Models\Transaksi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class KasbonApiController extends Controller
{
    // Ambil daftar pelanggan yang memiliki kasbon berjalan
    public function pelangganKasbon()
    {
        $pelanggans = Pelanggan::where('saldo_kasbon', '>', 0)->get();
        return response()->json($pelanggans);
    }

    // Ambil histori pembayaran kasbon
    public function historiPembayaran(Request $request)
    {
        $query = PembayaranKasbon::with('pelanggan', 'transaksi')
                    ->when($request->pelanggan_id, fn($q) => $q->where('pelanggan_id', $request->pelanggan_id))
                    ->orderByDesc('tanggal_bayar')
                    ->get();

        return response()->json($query);
    }

    // Lakukan pembayaran kasbon
    public function bayarKasbon(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'pelanggan_id' => 'required|exists:pelanggans,id',
            'jumlah_bayar' => 'required|numeric|min:1',
            'metode_pembayaran' => 'nullable|string',
            'catatan' => 'nullable|string',
            'transaksi_id' => 'nullable|exists:transaksis,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        return DB::transaction(function () use ($request) {
            $pelanggan = Pelanggan::findOrFail($request->pelanggan_id);

            $pembayaran = PembayaranKasbon::create([
                'pelanggan_id' => $pelanggan->id,
                'transaksi_id' => $request->transaksi_id,
                'jumlah_bayar' => $request->jumlah_bayar,
                'metode_pembayaran' => $request->metode_pembayaran,
                'catatan' => $request->catatan,
                'tanggal_bayar' => now(),
            ]);

            // Kurangi saldo kasbon
            $pelanggan->decrement('saldo_kasbon', $request->jumlah_bayar);

            // Jika transaksi dipilih, update status jika lunas
            if ($request->transaksi_id) {
                $transaksi = Transaksi::find($request->transaksi_id);
                $totalBayar = PembayaranKasbon::where('transaksi_id', $transaksi->id)->sum('jumlah_bayar');

                if ($totalBayar >= $transaksi->total_bayar) {
                    $transaksi->status_pembayaran = 'lunas';
                } elseif ($totalBayar > 0) {
                    $transaksi->status_pembayaran = 'sebagian';
                }

                $transaksi->save();
            }

            return response()->json(['message' => 'Pembayaran kasbon berhasil', 'data' => $pembayaran]);
        });
    }
}
