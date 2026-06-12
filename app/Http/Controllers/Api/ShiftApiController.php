<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ShiftKerja;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ShiftApiController extends Controller
{
    /**
     * Format data shift - gunakan accessor dari model
     */
    private function formatShift(ShiftKerja $shift): array
    {
        return [
            'id'           => $shift->id,
            'nama_shift'   => $shift->nama_shift,
            'jam_mulai'    => $shift->jam_mulai
                ? Carbon::parse($shift->jam_mulai)->format('H:i')
                : '-',
            'jam_selesai'  => $shift->jam_selesai
                ? Carbon::parse($shift->jam_selesai)->format('H:i')
                : '-',
            'is_active'    => (bool) $shift->is_active,
            'keterangan'   => $shift->keterangan ?? '',
            // ✅ Gunakan accessor dari model - sama dengan yang dipakai Kasir.php
            'nama_lengkap' => $shift->nama_lengkap,
        ];
    }

    /**
     * Get ALL shifts (aktif & tidak aktif)
     * Dipakai untuk dropdown pilihan shift di kasir
     */
    public function getActive()
    {
        try {
            // ✅ Ambil SEMUA shift aktif, diurutkan berdasarkan jam_mulai
            // Sama dengan mount() di Kasir.php:
            // ShiftKerja::active()->orderBy('nama_shift')->get()
            $shifts = ShiftKerja::active()
                ->orderBy('jam_mulai')
                ->get();

            if ($shifts->isEmpty()) {
                return response()->json([
                    'success' => true,
                    'data'    => [],
                    'message' => 'Tidak ada shift aktif',
                ]);
            }

            $data = $shifts->map(fn ($s) => $this->formatShift($s));

            return response()->json([
                'success' => true,
                'data'    => $data,
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat shift: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Detect current shift based on time
     * Sama dengan ShiftKerja::detectShift() di mount() Kasir.php
     */
    public function detectCurrent()
    {
        try {
            // ✅ Gunakan static method dari model - sama dengan Kasir.php
            $currentShift = ShiftKerja::detectShift();

            if (!$currentShift) {
                // Jika tidak ada shift yang cocok dengan waktu sekarang,
                // ambil shift pertama yang aktif sebagai fallback
                // (sama dengan logika di Kasir.php)
                $currentShift = ShiftKerja::active()
                    ->orderBy('jam_mulai')
                    ->first();
            }

            if (!$currentShift) {
                return response()->json([
                    'success' => false,
                    'data'    => null,
                    'message' => 'Tidak ada shift aktif',
                ]);
            }

            return response()->json([
                'success' => true,
                'data'    => $this->formatShift($currentShift),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'data'    => null,
                'message' => 'Gagal mendeteksi shift: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function openShift(Request $request)
    {
        $request->validate([
            'shift_id'   => 'required|exists:shift_kerja,id',
            'saldo_awal' => 'required|numeric|min:0',
        ]);

        try {
            $shift = ShiftKerja::openShift(
                $request->shift_id,
                Auth::id(),
                $request->saldo_awal
            );

            return response()->json([
                'success' => true,
                'data'    => $this->formatShift($shift),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuka shift: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function closeShift(Request $request)
    {
        $request->validate([
            'saldo_akhir' => 'required|numeric|min:0',
        ]);

        try {
            $shift = ShiftKerja::closeActiveShift(
                Auth::id(),
                $request->saldo_akhir
            );

            return response()->json([
                'success' => true,
                'data'    => $this->formatShift($shift),
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menutup shift: ' . $e->getMessage(),
            ], 500);
        }
    }
}
