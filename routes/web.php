<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\BukuBesarController;
use App\Http\Controllers\TutupBukuController;
use App\Http\Controllers\PrintTestController;
use App\Http\Controllers\PrintTerminalController;
use App\Models\BackupLog;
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

// ─── Restore status — public, no auth (diakses dari halaman login saat restore berjalan) ───
Route::get('/restore-status', function () {
    $activeFile = storage_path('app/private/active_restore.json');

    if (! file_exists($activeFile)) {
        return response()->json(['active' => false]);
    }

    $data  = json_decode(file_get_contents($activeFile), true);
    $logId = $data['log_id'] ?? null;

    if (! $logId) {
        @unlink($activeFile);
        return response()->json(['active' => false]);
    }

    // Cek signal file yang ditulis oleh RestoreService
    $signalPath = storage_path('app/private/restore_signal_' . $logId . '.json');
    if (file_exists($signalPath)) {
        $signal = json_decode(file_get_contents($signalPath), true);
        @unlink($signalPath);
        @unlink($activeFile);

        $status = $signal['status'] ?? 'failed';
        return response()->json([
            'active'    => true,
            'completed' => $status === 'completed',
            'failed'    => $status === 'failed',
            'message'   => $signal['message'] ?? '',
            'progress'  => 100,
        ]);
    }

    // Baca progress dari database
    try {
        $log = \App\Models\BackupLog::find($logId);
        if (! $log) {
            // Job selesai tapi record tidak ada (database diganti dan ID tidak ada)
            return response()->json([
                'active'    => true,
                'completed' => false,
                'failed'    => false,
                'progress'  => 60,
                'message'   => 'Merestore database...',
            ]);
        }

        if ($log->status === 'completed') {
            @unlink($activeFile);
            return response()->json(['active' => false]);
        }

        if ($log->status === 'failed') {
            @unlink($activeFile);
            return response()->json([
                'active'   => true,
                'failed'   => true,
                'message'  => $log->error_message ?? 'Proses restore gagal.',
                'progress' => $log->progress,
            ]);
        }

        return response()->json([
            'active'    => true,
            'completed' => false,
            'failed'    => false,
            'progress'  => $log->progress,
            'message'   => $log->progress_message ?? 'Memproses...',
        ]);

    } catch (\Throwable $e) {
        // Database sedang direstore atau tidak tersedia — kembalikan status in-progress
        return response()->json([
            'active'    => true,
            'completed' => false,
            'failed'    => false,
            'progress'  => 50,
            'message'   => 'Merestore database...',
        ]);
    }
})->name('restore.status');

Route::get('/backup/download/{id}', function (int $id) {
    $log = BackupLog::findOrFail($id);

    if (! $log->file_path || ! file_exists($log->file_path)) {
        abort(404, 'File backup tidak ditemukan.');
    }

    return response()->download($log->file_path, $log->filename);
})->name('backup.download')->middleware(['auth']);

Route::middleware(['auth'])->prefix('admin/print-terminals')->group(function () {
    Route::get('/current', [PrintTerminalController::class, 'current'])->name('print-terminals.current');
    Route::post('/current', [PrintTerminalController::class, 'save'])->name('print-terminals.save');
});
