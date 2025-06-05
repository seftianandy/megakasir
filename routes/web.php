<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransaksiController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/transaksi/{id}/cetak-struk', [TransaksiController::class, 'cetakStruk'])->name('transaksi.cetak-struk');

Route::get('/cetak-struk', function () {
    return view('transaksi.cetak-struk');
})->name('cetak.struk');
