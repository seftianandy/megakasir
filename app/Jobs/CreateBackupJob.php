<?php

namespace App\Jobs;

use App\Models\BackupLog;
use App\Services\BackupService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CreateBackupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout;
    public int $tries = 1;

    public function __construct(public BackupLog $backupLog)
    {
        $this->timeout = config('backup_app.job_timeout', 3600);
        $this->onQueue(config('backup_app.queue', 'default'));
    }

    public function handle(BackupService $backupService): void
    {
        Log::info('CreateBackupJob: starting backup #' . $this->backupLog->id);

        try {
            $this->backupLog->update([
                'status' => 'running',
                'started_at' => now(),
            ]);

            $zipPath = $backupService->createBackup($this->backupLog);

            $fileSize = file_exists($zipPath) ? filesize($zipPath) : null;

            $this->backupLog->update([
                'status' => 'completed',
                'file_path' => $zipPath,
                'filename' => basename($zipPath),
                'file_size' => $fileSize,
                'progress' => 100,
                'progress_message' => 'Backup berhasil diselesaikan.',
                'completed_at' => now(),
            ]);

            // Enforce retention after successful backup
            $backupService->enforceRetention();

            Log::info('CreateBackupJob: backup #' . $this->backupLog->id . ' completed. File: ' . basename($zipPath) . ' (' . $this->backupLog->file_size_formatted . ')');

        } catch (\Throwable $e) {
            Log::error('CreateBackupJob: backup #' . $this->backupLog->id . ' failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            $this->backupLog->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'progress_message' => 'Backup gagal: ' . $e->getMessage(),
                'completed_at' => now(),
            ]);
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::critical('CreateBackupJob: job failed for backup #' . $this->backupLog->id . ': ' . $exception->getMessage());

        $this->backupLog->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
            'progress_message' => 'Job gagal: ' . $exception->getMessage(),
            'completed_at' => now(),
        ]);
    }
}
