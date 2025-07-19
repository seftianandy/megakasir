<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\PrintTestController;
use App\Models\Pelanggan;

Route::get('/', function () {
    return redirect()->route('filament.admin.auth.login');
});

Route::get('/transaksi/{id}/cetak-struk', [TransaksiController::class, 'cetakStruk'])->name('transaksi.cetak-struk');

Route::get('/cetak-struk', function () {
    return view('transaksi.cetak-struk');
})->name('cetak.struk');
