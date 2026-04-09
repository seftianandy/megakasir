<?php

namespace App\Jobs;

use App\Models\BackupLog;
use App\Services\RestoreService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class RestoreBackupJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout;
    public int $tries = 1;

    public function __construct(
        public BackupLog $backupLog,
        public string $zipPath,
    ) {
        $this->timeout = config('backup_app.job_timeout', 3600);
        $this->onQueue(config('backup_app.queue', 'default'));
    }

    public function handle(RestoreService $restoreService): void
    {
        Log::info('RestoreBackupJob: starting restore #' . $this->backupLog->id . ' from ' . basename($this->zipPath));

        try {
            $this->backupLog->update([
                'status' => 'running',
                'started_at' => now(),
            ]);

            $restoreService->restoreBackup($this->backupLog, $this->zipPath);

            $this->backupLog->update([
                'status' => 'completed',
                'progress' => 100,
                'progress_message' => 'Restore berhasil diselesaikan.',
                'completed_at' => now(),
            ]);

            Log::info('RestoreBackupJob: restore #' . $this->backupLog->id . ' completed successfully.');

        } catch (\Throwable $e) {
            Log::error('RestoreBackupJob: restore #' . $this->backupLog->id . ' failed: ' . $e->getMessage(), [
                'trace' => $e->getTraceAsString(),
            ]);

            $this->backupLog->update([
                'status' => 'failed',
                'error_message' => $e->getMessage(),
                'progress_message' => 'Restore gagal: ' . $e->getMessage(),
                'completed_at' => now(),
            ]);
        }
    }

    public function failed(\Throwable $exception): void
    {
        Log::critical('RestoreBackupJob: job failed for restore #' . $this->backupLog->id . ': ' . $exception->getMessage());

        $this->backupLog->update([
            'status' => 'failed',
            'error_message' => $exception->getMessage(),
            'progress_message' => 'Job gagal: ' . $exception->getMessage(),
            'completed_at' => now(),
        ]);
    }
}
