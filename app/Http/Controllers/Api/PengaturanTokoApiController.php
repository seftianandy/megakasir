<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\PengaturanToko;

class PengaturanTokoApiController extends Controller
{
    public function getPengaturanToko()
    {
        $pengaturan = PengaturanToko::first();

        if (!$pengaturan) {
            return response()->json([
                'success' => false,
                'message' => 'Pengaturan toko tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $pengaturan
        ]);
    }
}
