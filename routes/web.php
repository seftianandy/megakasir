<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\BukuBesarController;
use App\Http\Controllers\TutupBukuController;
use App\Http\Controllers\PrintTestController;
use App\Models\Pelanggan;

Route::get('/', function () {
    return redirect()->route('filament.admin.auth.login');
});

Route::get('/transaksi/{id}/cetak-struk', [TransaksiController::class, 'cetakStruk'])->name('transaksi.cetak-struk');

// Route untuk data struk JSON (Bluetooth printing)
Route::get('/transaksi/{id}/struk-data', [TransaksiController::class, 'getStrukData'])->name('transaksi.struk-data');

// Route baru untuk cetak invoice
Route::get('/transaksi/cetak-invoice/{id}', [TransaksiController::class, 'cetakInvoice'])->name('transaksi.cetak-invoice');

Route::get('/cetak-struk', function () {
    return view('transaksi.cetak-struk');
})->name('cetak.struk');

Route::get('/export/buku-besar/pdf', [BukuBesarController::class, 'pdf'])
    ->name('export.buku-besar.pdf')
    ->middleware(['auth']); // optional

Route::get('/export/tutup-buku/{id}/pdf', [TutupBukuController::class, 'pdf'])
    ->name('export.tutup-buku.pdf')
    ->middleware(['auth']);
