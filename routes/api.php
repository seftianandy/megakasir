<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\KasirApiController;
use App\Http\Controllers\Api\PengaturanTokoApiController;
use App\Http\Controllers\Api\KasbonApiController;
use App\Http\Controllers\Api\PelangganApiController;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/user', function (Request $request) {
        return response()->json($request->user());
    });

    // Pelanggan API routes
    Route::get('/pelanggan', [PelangganApiController::class, 'index']);
    Route::get('/pelanggan/{id}', [PelangganApiController::class, 'show']);
    Route::post('/pelanggan', [PelangganApiController::class, 'store']);
    Route::put('/pelanggan/{id}', [PelangganApiController::class, 'update']);
    Route::delete('/pelanggan/{id}', [PelangganApiController::class, 'destroy']);

    // Kasir API routes
    Route::get('/produk', [KasirApiController::class, 'listProduk']);
    Route::get('/metode-pembayaran', [KasirApiController::class, 'listMetodePembayaran']);
    Route::post('/transaksi', [KasirApiController::class, 'simpanTransaksi']);

    // Kasbon API routes
    Route::get('/pelanggan-kasbon', [KasbonApiController::class, 'pelangganKasbon']);
    Route::get('/pembayaran-kasbon', [KasbonApiController::class, 'historiPembayaran']);
    Route::post('/bayar-kasbon', [KasbonApiController::class, 'bayarKasbon']);

    // Pengaturan Toko API routes
    Route::get('/pengaturan-toko', [PengaturanTokoApiController::class, 'getPengaturanToko']);
});
