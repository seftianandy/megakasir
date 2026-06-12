<?php

namespace App\Services;

use App\Models\BackupLog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use ZipArchive;

class BackupService
{
    protected string $backupPath;
    protected string $tempPath;
    protected string $disk;

    public function __construct()
    {
        $this->disk = config('backup_app.disk', 'local');
        $this->backupPath = config('backup_app.backup_path', 'backups');
        $this->tempPath = config('backup_app.temp_path', 'temp_backups');
    }

    /**
     * Run the full backup process and update the BackupLog.
     */
    public function createBackup(BackupLog $log): string
    {
        $this->updateProgress($log, 5, 'Mempersiapkan backup...');

        $tempDir = $this->getTempDir();
        @mkdir($tempDir, 0755, true);

        try {
            // 1. Dump database
            $this->updateProgress($log, 10, 'Membuat backup database...');
            $this->dumpDatabase($tempDir . '/database_backup.sql');

            // 2. Backup files
            $this->updateProgress($log, 40, 'Membackup files...');
            $this->copyFiles($tempDir . '/files');

            // 3. Write metadata
            $this->updateProgress($log, 75, 'Membuat metadata...');
            $this->writeMetadata($tempDir, $log);

            // 4. Create ZIP
            $this->updateProgress($log, 80, 'Mengkompres backup...');
            $filename = 'backup_' . now()->format('Y_m_d_His') . '.zip';
            $backupDir = storage_path('app/private/' . $this->backupPath);
            @mkdir($backupDir, 0755, true);
            $zipPath = $backupDir . '/' . $filename;
            $this->createZip($tempDir, $zipPath);

            $this->updateProgress($log, 95, 'Membersihkan file sementara...');
            $this->deleteDirectory($tempDir);

            return $zipPath;
        } catch (\Throwable $e) {
            $this->deleteDirectory($tempDir);
            throw $e;
        }
    }

    /**
     * Get list of backup files from storage.
     */
    public function getBackupList(): array
    {
        $backupDir = storage_path('app/private/' . $this->backupPath);
        if (! is_dir($backupDir)) {
            return [];
        }

        $files = glob($backupDir . '/*.zip');
        if (! $files) {
            return [];
        }

        return array_map(function ($file) {
            return [
                'filename' => basename($file),
                'path' => $file,
                'size' => filesize($file),
                'modified_at' => filemtime($file),
            ];
        }, $files);
    }

    /**
     * Validate a backup ZIP file structure.
     */
    public function validateBackupFile(string $zipPath): array
    {
        if (! file_exists($zipPath)) {
            return ['valid' => false, 'message' => 'File tidak ditemukan.'];
        }

        $extension = strtolower(pathinfo($zipPath, PATHINFO_EXTENSION));
        if ($extension !== 'zip') {
            return ['valid' => false, 'message' => 'Format file harus .zip'];
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return ['valid' => false, 'message' => 'File ZIP tidak valid atau rusak.'];
        }

        $hasDatabase = false;
        $hasMetadata = false;
        $metadata = null;

        for ($i = 0; $i < $zip->numFiles; $i++) {
            $name = $zip->getNameIndex($i);
            if ($name === 'database_backup.sql') {
                $hasDatabase = true;
            }
            if ($name === 'metadata.json') {
                $hasMetadata = true;
                $content = $zip->getFromName('metadata.json');
                $metadata = json_decode($content, true);
            }
        }

        $zip->close();

        if (! $hasDatabase) {
            return ['valid' => false, 'message' => 'File backup tidak lengkap: database_backup.sql tidak ditemukan.'];
        }

        if (! $hasMetadata) {
            return ['valid' => false, 'message' => 'File backup tidak lengkap: metadata.json tidak ditemukan.'];
        }

        return ['valid' => true, 'message' => 'File backup valid.', 'metadata' => $metadata];
    }

    /**
     * Delete a backup file and return success status.
     */
    public function deleteBackupFile(string $filename): bool
    {
        $path = storage_path('app/private/' . $this->backupPath . '/' . $filename);
        if (file_exists($path)) {
            return unlink($path);
        }

        return false;
    }

    /**
     * Sinkronisasi backup_log dari file ZIP yang ada di disk.
     * Dipanggil setelah restore selesai (dari Backup page, bukan queue worker)
     * agar koneksi DB segar dan hasilnya dapat diandalkan.
     *
     * - Hapus semua record backup_log yang ada (milik mesin/data lama)
     * - Buat ulang record dari ZIP yang benar-benar ada di disk mesin ini
     */
    public function syncLogsFromDisk(): void
    {
        $backupDir = storage_path('app/private/' . $this->backupPath);

        try {
            DB::table('backup_logs')->delete();
            Log::info('BackupService: backup_log lama dihapus untuk sinkronisasi.');
        } catch (\Throwable $e) {
            Log::error('BackupService: Gagal menghapus backup_log: ' . $e->getMessage());
            return;
        }

        if (! is_dir($backupDir)) {
            Log::info('BackupService: Direktori backup tidak ada, backup_log kosong setelah sync.');
            return;
        }

        $files    = glob($backupDir . '/*.zip') ?: [];
        $now      = now()->toDateTimeString();
        $inserted = 0;

        foreach ($files as $file) {
            try {
                $mtime = \Carbon\Carbon::createFromTimestamp(filemtime($file))->toDateTimeString();
                DB::table('backup_logs')->insert([
                    'type'             => 'backup',
                    'status'           => 'completed',
                    'filename'         => basename($file),
                    'file_path'        => $file,
                    'file_size'        => filesize($file),
                    'progress'         => 100,
                    'progress_message' => 'Backup tersedia.',
                    'completed_at'     => $mtime,
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ]);
                $inserted++;
            } catch (\Throwable $e) {
                Log::warning('BackupService: Gagal insert record untuk ' . basename($file) . ': ' . $e->getMessage());
            }
        }

        Log::info("BackupService: Sync selesai — {$inserted}/" . count($files) . ' file diregistrasi dari disk.');
    }

    /**
     * Get storage statistics.
     */
    public function getStorageStats(): array
    {
        $backupDir = storage_path('app/private/' . $this->backupPath);
        $totalSize = 0;
        $count = 0;

        if (is_dir($backupDir)) {
            $files = glob($backupDir . '/*.zip') ?: [];
            $count = count($files);
            foreach ($files as $file) {
                $totalSize += filesize($file);
            }
        }

        $diskFree = disk_free_space(storage_path());
        $diskTotal = disk_total_space(storage_path());

        return [
            'backup_count' => $count,
            'total_backup_size' => $totalSize,
            'total_backup_size_formatted' => $this->formatBytes($totalSize),
            'disk_free' => $diskFree,
            'disk_free_formatted' => $this->formatBytes($diskFree),
            'disk_total' => $diskTotal,
            'disk_used_percent' => $diskTotal > 0 ? round((($diskTotal - $diskFree) / $diskTotal) * 100, 1) : 0,
        ];
    }

    /**
     * Enforce retention policy (keep max N backups).
     */
    public function enforceRetention(): void
    {
        $maxBackups = config('backup_app.max_backups', 10);
        $backupDir = storage_path('app/private/' . $this->backupPath);

        if (! is_dir($backupDir)) {
            return;
        }

        $files = glob($backupDir . '/*.zip') ?: [];
        if (count($files) <= $maxBackups) {
            return;
        }

        // Sort by modification time ascending (oldest first)
        usort($files, fn ($a, $b) => filemtime($a) - filemtime($b));

        $toDelete = array_slice($files, 0, count($files) - $maxBackups);
        foreach ($toDelete as $file) {
            @unlink($file);
            Log::info('BackupService: deleted old backup via retention policy: ' . basename($file));
        }
    }

    // ---------------------------------------------------------------------------
    // Private helpers
    // ---------------------------------------------------------------------------

    private function dumpDatabase(string $outputPath): void
    {
        $connection = config('database.default');
        $config = config('database.connections.' . $connection);

        if ($config['driver'] === 'pgsql') {
            $this->dumpPostgres($config, $outputPath);
        } elseif ($config['driver'] === 'mysql') {
            $this->dumpMysql($config, $outputPath);
        } else {
            throw new \RuntimeException('Database driver tidak didukung: ' . $config['driver'] . '. Hanya pgsql dan mysql yang didukung.');
        }
    }

    private function dumpPostgres(array $config, string $outputPath): void
    {
        $pgDump = $this->findExecutable(config('backup_app.pg_dump_path', 'pg_dump'), [
            '/usr/bin/pg_dump',
            '/usr/local/bin/pg_dump',
            '/opt/homebrew/bin/pg_dump',
            '/opt/homebrew/opt/postgresql@16/bin/pg_dump',
            '/opt/homebrew/opt/postgresql@15/bin/pg_dump',
            '/opt/homebrew/opt/postgresql@14/bin/pg_dump',
        ]);

        if (! $pgDump) {
            Log::warning('BackupService: pg_dump tidak ditemukan, menggunakan PHP PDO dump sebagai fallback.');
            $this->dumpPostgresWithPdo($outputPath);

            return;
        }

        $host = escapeshellarg($config['host'] ?? '127.0.0.1');
        $port = escapeshellarg($config['port'] ?? '5432');
        $database = escapeshellarg($config['database']);
        $username = escapeshellarg($config['username']);
        $password = $config['password'] ?? '';

        $env = '';
        if ($password) {
            $env = 'PGPASSWORD=' . escapeshellarg($password) . ' ';
        }

        // Timeout 120 detik agar tidak hang jika Docker tidak bisa dijangkau
        $hasTimeout = ! empty(trim(shell_exec('which timeout 2>/dev/null') ?? ''));
        $timeoutCmd = $hasTimeout ? 'timeout 120 ' : '';

        $command = "{$env}{$timeoutCmd}{$pgDump} --host={$host} --port={$port} --username={$username} --no-password --format=plain --no-acl --no-owner {$database} > " . escapeshellarg($outputPath) . ' 2>&1';

        Log::info('BackupService: Menjalankan pg_dump...', ['host' => $config['host'] ?? '127.0.0.1', 'port' => $config['port'] ?? '5432']);
        exec($command, $output, $exitCode);
        Log::info('BackupService: pg_dump selesai.', ['exitCode' => $exitCode]);

        if ($exitCode !== 0) {
            $errorOutput = implode("\n", $output);
            Log::error('BackupService: pg_dump failed (exit ' . $exitCode . '): ' . $errorOutput);
            Log::info('BackupService: Trying PDO fallback for PostgreSQL dump.');
            $this->dumpPostgresWithPdo($outputPath);
        }
    }

    private function dumpMysql(array $config, string $outputPath): void
    {
        $mysqldump = $this->findExecutable(config('backup_app.pg_dump_path', 'mysqldump'), [
            '/usr/bin/mysqldump',
            '/usr/local/bin/mysqldump',
            '/opt/homebrew/bin/mysqldump',
        ]);

        if (! $mysqldump) {
            throw new \RuntimeException('mysqldump tidak ditemukan. Set path di config/backup_app.php atau env PG_DUMP_PATH.');
        }

        $host = escapeshellarg($config['host'] ?? '127.0.0.1');
        $port = escapeshellarg($config['port'] ?? '3306');
        $database = escapeshellarg($config['database']);
        $username = escapeshellarg($config['username']);
        $password = $config['password'] ?? '';

        $passwordOption = $password ? '--password=' . escapeshellarg($password) : '';

        $command = "{$mysqldump} --host={$host} --port={$port} --user={$username} {$passwordOption} --single-transaction --routines --triggers {$database} > " . escapeshellarg($outputPath) . ' 2>&1';

        exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new \RuntimeException('mysqldump gagal (exit ' . $exitCode . '): ' . implode("\n", $output));
        }
    }

    /**
     * Fallback: dump PostgreSQL using PHP PDO (INSERT statements).
     */
    private function dumpPostgresWithPdo(string $outputPath): void
    {
        $pdo = DB::connection()->getPdo();
        $dbName = config('database.connections.' . config('database.default') . '.database');

        $sql = "-- MegaKasir PostgreSQL Backup (PHP PDO Fallback)\n";
        $sql .= "-- Database: {$dbName}\n";
        $sql .= "-- Generated: " . now()->toIso8601String() . "\n";
        $sql .= "-- WARNING: This is a data-only backup. Schema must exist before restoring.\n\n";
        $sql .= "SET session_replication_role = replica;\n\n";

        // Get all user tables
        $tables = $pdo->query("SELECT tablename FROM pg_tables WHERE schemaname = 'public' ORDER BY tablename")
            ->fetchAll(\PDO::FETCH_COLUMN);

        // Write all TRUNCATE statements first to prevent CASCADE from clearing newly inserted rows
        $sql .= "-- -----------------------------------------------------\n";
        $sql .= "-- TRUNCATE ALL TABLES FIRST\n";
        $sql .= "-- -----------------------------------------------------\n";
        foreach ($tables as $table) {
            $sql .= "TRUNCATE TABLE \"public\".\"{$table}\" CASCADE;\n";
        }
        $sql .= "\n";

        // Write all INSERT statements
        foreach ($tables as $table) {
            $rows = $pdo->query("SELECT * FROM \"public\".\"{$table}\"")->fetchAll(\PDO::FETCH_ASSOC);
            if (empty($rows)) {
                continue;
            }

            $sql .= "-- Table: {$table}\n";
            $columns = array_keys($rows[0]);
            $columnList = implode(', ', array_map(fn ($c) => '"' . $c . '"', $columns));

            foreach ($rows as $row) {
                $values = array_map(function ($val) use ($pdo) {
                    if ($val === null) return 'NULL';
                    if (is_bool($val)) return $val ? 'TRUE' : 'FALSE';
                    if (is_numeric($val)) return $val;
                    return $pdo->quote((string) $val);
                }, array_values($row));

                $sql .= "INSERT INTO \"public\".\"{$table}\" ({$columnList}) VALUES (" . implode(', ', $values) . ");\n";
            }

            $sql .= "\n";
        }

        $sql .= "SET session_replication_role = DEFAULT;\n";

        file_put_contents($outputPath, $sql);
    }

    private function copyFiles(string $destDir): void
    {
        $includePaths = config('backup_app.include_files', [storage_path('app/public')]);

        @mkdir($destDir, 0755, true);

        foreach ($includePaths as $sourcePath) {
            if (! is_dir($sourcePath)) {
                continue;
            }

            $dirName = basename($sourcePath);
            $targetDir = $destDir . '/' . $dirName;
            $this->copyDirectory($sourcePath, $targetDir);
        }
    }

    private function copyDirectory(string $source, string $dest): void
    {
        @mkdir($dest, 0755, true);
        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($source, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $target = $dest . DIRECTORY_SEPARATOR . $iterator->getSubPathname();
            if ($item->isDir()) {
                @mkdir($target, 0755, true);
            } else {
                // Skip common cache/temp patterns
                $name = $item->getFilename();
                if (in_array($name, ['.gitignore', '.gitkeep']) || str_starts_with($name, '.')) {
                    continue;
                }
                copy($item->getRealPath(), $target);
            }
        }
    }

    private function writeMetadata(string $tempDir, BackupLog $log): void
    {
        $metadata = [
            'app_name' => config('app.name'),
            'app_version' => config('app.version', '1.0.0'),
            'app_url' => config('app.url'),
            'backup_created_at' => now()->toIso8601String(),
            'backup_created_by' => $log->createdBy?->name ?? 'system',
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'database_driver' => config('database.default'),
            'database_name' => config('database.connections.' . config('database.default') . '.database'),
            'backup_log_id' => $log->id,
            'checksum_algorithm' => 'sha256',
        ];

        file_put_contents($tempDir . '/metadata.json', json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    }

    private function createZip(string $sourceDir, string $zipPath): void
    {
        $zip = new ZipArchive();

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Tidak dapat membuat file ZIP: ' . $zipPath);
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($sourceDir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::SELF_FIRST
        );

        foreach ($iterator as $item) {
            $relativePath = substr($item->getRealPath(), strlen($sourceDir) + 1);

            if ($item->isDir()) {
                $zip->addEmptyDir($relativePath);
            } else {
                $zip->addFile($item->getRealPath(), $relativePath);
            }
        }

        $zip->close();
    }

    public function getTempDir(): string
    {
        return storage_path('app/private/' . $this->tempPath . '/backup_' . uniqid());
    }

    private function findExecutable(string $name, array $commonPaths = []): ?string
    {
        // Check if the configured name is a full path
        if (str_starts_with($name, '/') && file_exists($name) && is_executable($name)) {
            return $name;
        }

        // Try common paths
        foreach ($commonPaths as $path) {
            if (file_exists($path) && is_executable($path)) {
                return $path;
            }
        }

        // Try which
        $which = trim(shell_exec('which ' . escapeshellarg($name) . ' 2>/dev/null') ?? '');
        if ($which && file_exists($which)) {
            return $which;
        }

        return null;
    }

    private function deleteDirectory(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            if ($item->isDir()) {
                rmdir($item->getRealPath());
            } else {
                unlink($item->getRealPath());
            }
        }

        rmdir($dir);
    }

    private function updateProgress(BackupLog $log, int $progress, string $message): void
    {
        $log->update([
            'progress' => $progress,
            'progress_message' => $message,
        ]);
    }

    public function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }
}
