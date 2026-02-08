<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\KodeDiskon;
use Illuminate\Http\Request;

class KodeDiskonApiController extends Controller
{
    /**
     * Get all active discount codes
     */
    public function getAktif()
    {
        try {
            $kodeDiskon = KodeDiskon::where('is_active', true)
                ->where(function ($q) {
                    $q->whereNull('tanggal_berakhir')
                        ->orWhere('tanggal_berakhir', '>=', now());
                })
                ->orderBy('nama_diskon')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $kodeDiskon
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat kode diskon'
            ], 500);
        }
    }

    /**
     * Validate discount code
     */
    public function validate(Request $request)
    {
        $request->validate([
            'kode' => 'required|string',
            'subtotal' => 'required|numeric|min:0'
        ]);

        try {
            $kode = KodeDiskon::where('kode', strtoupper($request->kode))->first();

            if (!$kode) {
                return response()->json([
                    'success' => false,
                    'message' => 'Kode diskon tidak ditemukan'
                ], 404);
            }

            $subtotal = $request->subtotal;

            // Validate
            if (!$kode->isValid($subtotal)) {
                $reason = '';

                if (!$kode->is_active) {
                    $reason = 'Kode tidak aktif';
                } elseif ($kode->minimal_pembelian && $subtotal < $kode->minimal_pembelian) {
                    $reason = 'Minimal belanja Rp ' . number_format($kode->minimal_pembelian, 0, ',', '.');
                } elseif ($kode->maksimal_penggunaan && $kode->jumlah_terpakai >= $kode->maksimal_penggunaan) {
                    $reason = 'Kode sudah mencapai batas penggunaan';
                } elseif ($kode->tanggal_mulai && now()->lt($kode->tanggal_mulai)) {
                    $reason = 'Kode belum berlaku';
                } elseif ($kode->tanggal_berakhir && now()->gt($kode->tanggal_berakhir)) {
                    $reason = 'Kode sudah kadaluarsa';
                }

                return response()->json([
                    'success' => false,
                    'message' => $reason
                ], 400);
            }

            return response()->json([
                'success' => true,
                'data' => $kode,
                'message' => 'Kode diskon valid'
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memvalidasi kode diskon'
            ], 500);
        }
    }
}
