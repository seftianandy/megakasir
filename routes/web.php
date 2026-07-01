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

    // ── Hitung berapa lama restore sudah berjalan ─────────────────────────
    $startedAt    = isset($data['started_at']) ? strtotime($data['started_at']) : time();
    $elapsedSec   = time() - $startedAt;
    $timeoutSec   = config('backup_app.job_timeout', 3600);

    // Cek signal file yang ditulis oleh RestoreService (setelah selesai / gagal)
    $signalPath = storage_path('app/private/restore_signal_' . $logId . '.json');
    if (file_exists($signalPath)) {
        $signal  = json_decode(file_get_contents($signalPath), true);
        $status  = $signal['status'] ?? 'failed';

        // Hapus signal; tunda penghapusan active_restore agar satu polling berikutnya
        // juga dapat mengetahui status (race-condition guard)
        @unlink($signalPath);

        if ($status === 'completed') {
            // Tandai selesai di active_restore.json agar polling berikutnya bisa bersih
            file_put_contents($activeFile, json_encode(array_merge($data, ['done' => true])));
            return response()->json([
                'active'    => true,
                'completed' => true,
                'failed'    => false,
                'message'   => 'Restore selesai!',
                'progress'  => 100,
            ]);
        }

        // Gagal — bersihkan file
        @unlink($activeFile);
        return response()->json([
            'active'    => true,
            'completed' => false,
            'failed'    => true,
            'message'   => $signal['message'] ?? 'Restore gagal.',
            'progress'  => 0,
        ]);
    }

    // Jika active_restore sudah ditandai 'done' (dari polling sebelumnya)
    if (! empty($data['done'])) {
        @unlink($activeFile);
        return response()->json(['active' => false]);
    }

    // ── Baca progress dari database ───────────────────────────────────────
    try {
        $log = \App\Models\BackupLog::find($logId);

        if (! $log) {
            // Record tidak ditemukan — kemungkinan database sedang atau baru saja direstore
            // Estimasi progress berdasarkan waktu yang berlalu
            $estimatedProgress = min(85, 30 + (int)(($elapsedSec / max($timeoutSec, 1)) * 60));
            return response()->json([
                'active'    => true,
                'completed' => false,
                'failed'    => false,
                'progress'  => $estimatedProgress,
                'message'   => 'Merestore database...',
            ]);
        }

        if ($log->status === 'completed') {
            // Selesai tapi belum ada signal file (edge case) — bersihkan langsung
            @unlink($activeFile);
            return response()->json([
                'active'    => true,
                'completed' => true,
                'failed'    => false,
                'message'   => 'Restore selesai!',
                'progress'  => 100,
            ]);
        }

        if ($log->status === 'failed') {
            @unlink($activeFile);
            return response()->json([
                'active'    => true,
                'completed' => false,
                'failed'    => true,
                'message'   => $log->error_message ?? 'Proses restore gagal.',
                'progress'  => $log->progress ?? 0,
            ]);
        }

        // ── Deteksi job macet (timeout) ───────────────────────────────────
        if ($elapsedSec > $timeoutSec + 120) {
            // Tandai sebagai gagal karena sudah melewati batas waktu
            $log->update([
                'status'           => 'failed',
                'error_message'    => 'Job timeout: melebihi batas waktu ' . round($timeoutSec / 60) . ' menit.',
                'progress_message' => 'Proses timeout.',
                'completed_at'     => now(),
            ]);
            @unlink($activeFile);
            return response()->json([
                'active'  => true,
                'failed'  => true,
                'message' => 'Proses restore timeout. Silakan coba lagi.',
                'progress'=> $log->progress ?? 0,
            ]);
        }

        // ── Status berjalan normal (pending / running) ─────────────────────
        $progress = $log->progress ?? 0;
        $message  = $log->progress_message ?? 'Memproses...';

        // Jika masih pending > 30 detik, kemungkinan queue worker tidak berjalan
        if ($log->status === 'pending' && $elapsedSec > 30) {
            $message = 'Menunggu antrian... (pastikan queue worker berjalan)';
        }

        return response()->json([
            'active'    => true,
            'completed' => false,
            'failed'    => false,
            'progress'  => $progress,
            'message'   => $message,
            'elapsed'   => $elapsedSec,
        ]);

    } catch (\Throwable $e) {
        // Database sedang direstore atau tidak tersedia — estimasi berdasarkan waktu
        $estimatedProgress = min(85, 40 + (int)(($elapsedSec / max($timeoutSec, 1)) * 50));
        return response()->json([
            'active'    => true,
            'completed' => false,
            'failed'    => false,
            'progress'  => $estimatedProgress,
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

Route::middleware(['auth'])->get('/admin/kasir/display', function () {
    $iklanService = app(\App\Services\IklanService::class);

    return view('filament.pages.kasir.display-pelanggan', [
        'iklanVideo' => $iklanService->activeVideo(),
        'iklanImages' => $iklanService->activeImages(),
    ]);
})->name('kasir.display-pelanggan');

// Endpoint JSON untuk polling iklan aktif dari display-pelanggan
Route::middleware(['auth'])->get('/admin/kasir/display/iklan', function () {
    $iklanService = app(\App\Services\IklanService::class);
    $video = $iklanService->activeVideo();
    $images = $iklanService->activeImages();

    return response()->json([
        'video' => $video ? ['url' => $video->url] : null,
        'images' => $images->map(fn ($img) => ['url' => $img->url])->values(),
    ]);
})->name('kasir.display-iklan');
