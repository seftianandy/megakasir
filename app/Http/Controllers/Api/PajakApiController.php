<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PajakPpn;

class PajakApiController extends Controller
{
    /**
     * Get active tax
     */
    public function getAktif()
    {
        try {
            $pajak = PajakPpn::getActive();

            return response()->json([
                'success' => true,
                'data' => $pajak
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat pajak'
            ], 500);
        }
    }

    /**
     * Get all taxes
     */
    public function getAll()
    {
        try {
            $pajak = PajakPpn::all();

            return response()->json([
                'success' => true,
                'data' => $pajak
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memuat pajak'
            ], 500);
        }
    }
}
