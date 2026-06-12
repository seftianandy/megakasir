<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Models\KodeDiskon;
use Carbon\Carbon;

class KodeDiskonApiController extends Controller
{
    // ============================================
    // GET KODE DISKON AKTIF
    // ============================================
    public function getAktif()
    {
        try {
            $kodeDiskon = KodeDiskon::where('is_active', true)
                ->where(function ($q) {
                    $q->whereNull('tanggal_berakhir')
                      ->orWhere('tanggal_berakhir', '>=', now()->toDateString());
                })
                ->orderBy('nama_diskon')
                ->get();

            return response()->json([
                'success' => true,
                'data'    => $kodeDiskon,
            ]);

        } catch (\Exception $e) {
            Log::error('getAktif kode diskon error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 500);
        }
    }

    // ============================================
    // VALIDATE KODE DISKON
    // Sesuaikan response dengan yang diharapkan client:
    // $response['data']['valid'] = true/false
    // $response['data']['kode_diskon'] = object kode diskon
    // ============================================
    public function validate(Request $request)
    {
        $request->validate([
            'kode'     => 'required|string',
            'subtotal' => 'required|numeric|min:0',
        ]);

        try {
            $kode     = strtoupper(trim($request->kode));
            $subtotal = (float) $request->subtotal;

            // Cari kode diskon - sama persis dengan Kasir.php:
            // KodeDiskon::where('kode', strtoupper($this->kodeDiskon))->first()
            $kodeDiskon = KodeDiskon::where('kode', $kode)->first();

            // ---- Kode tidak ditemukan ----
            if (!$kodeDiskon) {
                return response()->json([
                    'success' => false,
                    'data'    => [
                        'valid'       => false,
                        'kode_diskon' => null,
                    ],
                    'message' => 'Kode diskon tidak ditemukan!',
                ]);
            }

            // ---- Validasi menggunakan isValid() - sama dengan Kasir.php ----
            // $kode->isValid($subtotalProduk)
            if (!$kodeDiskon->isValid($subtotal)) {

                // Tentukan pesan error - sama persis dengan Kasir.php
                $reason = $this->getInvalidReason($kodeDiskon, $subtotal);

                return response()->json([
                    'success' => false,
                    'data'    => [
                        'valid'       => false,
                        'kode_diskon' => null,
                    ],
                    'message' => 'Kode diskon tidak valid! ' . $reason,
                ]);
            }

            // ---- Kode valid ----
            return response()->json([
                'success' => true,
                'data'    => [
                    // ✅ Key 'valid' yang dicek oleh client
                    'valid'       => true,
                    // ✅ Key 'kode_diskon' yang disimpan ke $this->kodeDiskonValid
                    'kode_diskon' => $kodeDiskon,
                ],
                'message' => 'Kode diskon valid',
            ]);

        } catch (\Exception $e) {
            Log::error('validate kode diskon error: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'data'    => [
                    'valid'       => false,
                    'kode_diskon' => null,
                ],
                'message' => 'Gagal validasi kode diskon: ' . $e->getMessage(),
            ], 500);
        }
    }

    // ============================================
    // HELPER: Tentukan alasan kode tidak valid
    // Persis seperti logika di validateKodeDiskon() Kasir.php
    // ============================================
    private function getInvalidReason(KodeDiskon $kode, float $subtotal): string
    {
        if (!$kode->is_active) {
            return 'Kode tidak aktif.';
        }

        if ($kode->minimal_pembelian && $subtotal < $kode->minimal_pembelian) {
            return 'Minimal belanja Rp ' . number_format($kode->minimal_pembelian, 0, ',', '.');
        }

        if ($kode->maksimal_penggunaan && $kode->jumlah_terpakai >= $kode->maksimal_penggunaan) {
            return 'Kode sudah mencapai batas penggunaan.';
        }

        if ($kode->tanggal_mulai && now()->lt($kode->tanggal_mulai)) {
            return 'Kode belum berlaku.';
        }

        if ($kode->tanggal_berakhir && now()->gt($kode->tanggal_berakhir)) {
            return 'Kode sudah kadaluarsa.';
        }

        return 'Kode tidak memenuhi syarat.';
    }
}
