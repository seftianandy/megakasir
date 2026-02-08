<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ShiftKerja;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class ShiftApiController extends Controller
{
    /**
     * Get all active shifts
     */
    public function getActive()
    {
        try {
            $shifts = ShiftKerja::active()
                ->orderBy('nama_shift')
                ->get();

            return response()->json([
                'success' => true,
                'data' => $shifts
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat shift'
            ], 500);
        }
    }

    /**
     * Detect current shift based on time
     */
    public function detectCurrent()
    {
        try {
            $currentShift = ShiftKerja::detectShift();

            return response()->json([
                'success' => true,
                'data' => $currentShift
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mendeteksi shift'
            ], 500);
        }
    }

    public function openShift(Request $request)
    {
        $request->validate([
            'shift_id' => 'required|exists:shift_kerjas,id',
            'saldo_awal' => 'required|numeric|min:0'
        ]);

        $shift = ShiftKerja::openShift(
            $request->shift_id,
            Auth::id(),
            $request->saldo_awal
        );

        return response()->json([
            'success' => true,
            'data' => $shift
        ]);
    }

    public function closeShift(Request $request)
    {
        $request->validate([
            'saldo_akhir' => 'required|numeric|min:0'
        ]);

        $shift = ShiftKerja::closeActiveShift(
            Auth::id(),
            $request->saldo_akhir
        );

        return response()->json([
            'success' => true,
            'data' => $shift
        ]);
    }

}
