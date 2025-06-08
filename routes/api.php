<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\KasirApiController;
use App\Http\Controllers\Api\PengaturanTokoApiController;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/user', function (Request $request) {
        return response()->json($request->user());
    });

    // Kasir API routes
    Route::get('/produk', [KasirApiController::class, 'listProduk']);
    Route::get('/metode-pembayaran', [KasirApiController::class, 'listMetodePembayaran']);
    Route::post('/transaksi', [KasirApiController::class, 'simpanTransaksi']);

    // Pengaturan Toko API routes
    Route::get('/pengaturan-toko', [PengaturanTokoApiController::class, 'getPengaturanToko']);
});
