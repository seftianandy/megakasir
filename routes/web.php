<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransaksiController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/transaksi/{id}/cetak-struk', [TransaksiController::class, 'cetakStruk'])->name('transaksi.cetak-struk');

