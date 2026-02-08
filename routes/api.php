<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Http\Request;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\KasirApiController;
use App\Http\Controllers\Api\PengaturanTokoApiController;
use App\Http\Controllers\Api\KasbonApiController;
use App\Http\Controllers\Api\PelangganApiController;
use App\Http\Controllers\Api\ShiftApiController;
use App\Http\Controllers\Api\KodeDiskonApiController;
use App\Http\Controllers\Api\PajakApiController;

// Public routes
Route::post('/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', function (Request $request) {
        return response()->json($request->user());
    });

    // Pelanggan
    Route::get('/pelanggan', [PelangganApiController::class, 'index']);
    Route::get('/pelanggan/{id}', [PelangganApiController::class, 'show']);
    Route::post('/pelanggan', [PelangganApiController::class, 'store']);
    Route::put('/pelanggan/{id}', [PelangganApiController::class, 'update']);
    Route::delete('/pelanggan/{id}', [PelangganApiController::class, 'destroy']);

    // Kasir
    Route::get('/produk', [KasirApiController::class, 'listProduk']);
    Route::get('/metode-pembayaran', [KasirApiController::class, 'listMetodePembayaran']);
    Route::post('/transaksi', [KasirApiController::class, 'simpanTransaksi']);
    Route::post('/kasir/hitung-harga', [KasirApiController::class, 'hitungHarga']);
    Route::post('/kasir/cek-stok', [KasirApiController::class, 'cekStok']);

    // Transaksi
    Route::get('/transaksi', [KasirApiController::class, 'index']);
    Route::get('/transaksi/{id}', [KasirApiController::class, 'show']);
    Route::get('/transaksi/{id}/struk', [KasirApiController::class, 'dataStruk']);

    // Shift Kerja
    Route::get('/shift/active', [ShiftApiController::class, 'getActive']);
    Route::get('/shift/detect', [ShiftApiController::class, 'detectCurrent']);
    Route::post('/shift/open', [ShiftApiController::class, 'openShift']);
    Route::post('/shift/close', [ShiftApiController::class, 'closeShift']);

    // Kode Diskon
    Route::get('/kode-diskon/aktif', [KodeDiskonApiController::class, 'getAktif']);
    Route::post('/kode-diskon/validate', [KodeDiskonApiController::class, 'validate']);

    // Pajak PPN
    Route::get('/pajak-ppn/aktif', [PajakApiController::class, 'getAktif']);
    Route::get('/pajak-ppn', [PajakApiController::class, 'getAll']);

    // Kasbon
    Route::get('/pelanggan-kasbon', [KasbonApiController::class, 'pelangganKasbon']);
    Route::get('/pembayaran-kasbon', [KasbonApiController::class, 'historiPembayaran']);
    Route::post('/bayar-kasbon', [KasbonApiController::class, 'bayarKasbon']);

    // Pengaturan Toko
    Route::get('/pengaturan-toko', [PengaturanTokoApiController::class, 'getPengaturanToko']);
});
