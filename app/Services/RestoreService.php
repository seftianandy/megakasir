<?php

namespace App\Services;

use App\Models\BackupLog;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use ZipArchive;

class RestoreService
{
    public function __construct(
        protected BackupService $backupService
    ) {}

    /**
     * Run the full restore process.
     */
    public function restoreBackup(BackupLog $log, string $zipPath): void
    {
        Log::info('RestoreService: [STEP 1/5] Memvalidasi file backup...', ['log_id' => $log->id, 'zip' => basename($zipPath)]);
        $this->updateProgress($log, 5, 'Memvalidasi file backup...');

        $validation = $this->backupService->validateBackupFile($zipPath);
        if (! $validation['valid']) {
            throw new \RuntimeException($validation['message']);
        }

        $tempDir = $this->backupService->getTempDir() . '_restore';
        @mkdir($tempDir, 0755, true);

        try {
            // Extract backup
            Log::info('RestoreService: [STEP 2/5] Mengekstrak file backup...', ['log_id' => $log->id]);
            $this->updateProgress($log, 15, 'Mengekstrak file backup...');
            $this->extractZip($zipPath, $tempDir);
            Log::info('RestoreService: [STEP 2/5] Ekstrak selesai.', ['log_id' => $log->id]);

            // Restore database
            Log::info('RestoreService: [STEP 3/5] Merestore database...', ['log_id' => $log->id]);
            $this->updateProgress($log, 30, 'Merestore database...');
            $this->restoreDatabase($tempDir . '/database_backup.sql', $log);
            Log::info('RestoreService: [STEP 3/5] Database restore selesai.', ['log_id' => $log->id]);

            // Restore files
            Log::info('RestoreService: [STEP 4/5] Merestore files...', ['log_id' => $log->id]);
            $this->updateProgress($log, 75, 'Merestore file gambar & media...');
            $this->restoreFiles($tempDir . '/files');
            Log::info('RestoreService: [STEP 4/5] File restore selesai.', ['log_id' => $log->id]);

            // Clear cache
            Log::info('RestoreService: [STEP 5/5] Membersihkan cache...', ['log_id' => $log->id]);
            $this->updateProgress($log, 90, 'Membersihkan cache aplikasi...');
            $this->clearCaches();

            $this->updateProgress($log, 95, 'Membersihkan file sementara...');
            $this->deleteDirectory($tempDir);

            // Tandai bahwa backup_log perlu disinkronisasi dari disk.
            // Sync dilakukan saat halaman Backup dibuka (koneksi DB segar di HTTP request baru),
            // bukan di sini, karena koneksi PDO queue worker tidak reliable setelah restore.
            $this->writeNeedsSync();

            // Tulis signal file agar frontend mendeteksi selesai (bebas dari database restore)
            $this->writeSignal($log->id, 'completed');

        } catch (\Throwable $e) {
            Log::error('RestoreService: Restore GAGAL.', [
                'log_id' => $log->id,
                'error'  => $e->getMessage(),
                'file'   => $e->getFile() . ':' . $e->getLine(),
            ]);
            $this->deleteDirectory($tempDir);
            $this->writeSignal($log->id, 'failed', $e->getMessage());
            throw $e;
        }
    }

    /**
     * Tulis signal file ke disk (tidak terpengaruh oleh restore database).
     */
    private function writeSignal(int $logId, string $status, string $message = ''): void
    {
        $dir = storage_path('app/private');
        @mkdir($dir, 0755, true);

        file_put_contents(
            $dir . '/restore_signal_' . $logId . '.json',
            json_encode(['status' => $status, 'message' => $message, 'log_id' => $logId])
        );
    }

    /**
     * Validate an uploaded backup file before dispatch.
     */
    public function validateUploadedFile(string $tmpPath, string $originalName): array
    {
        $maxMb = config('backup_app.max_upload_size_mb', 512);
        $maxBytes = $maxMb * 1024 * 1024;

        if (! file_exists($tmpPath)) {
            return ['valid' => false, 'message' => 'File tidak ditemukan.'];
        }

        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($extension !== 'zip') {
            return ['valid' => false, 'message' => 'Hanya file .zip yang diterima.'];
        }

        if (filesize($tmpPath) > $maxBytes) {
            return ['valid' => false, 'message' => "Ukuran file melebihi batas maksimal {$maxMb} MB."];
        }

        return $this->backupService->validateBackupFile($tmpPath);
    }

    // ---------------------------------------------------------------------------
    // Private helpers
    // ---------------------------------------------------------------------------

    /**
     * Tulis flag file agar Backup page melakukan sinkronisasi backup_log dari disk
     * saat pertama kali dibuka setelah restore.
     * Sync dilakukan di HTTP request (koneksi DB segar), bukan di queue worker.
     */
    private function writeNeedsSync(): void
    {
        $dir = storage_path('app/private');
        @mkdir($dir, 0755, true);
        file_put_contents($dir . '/needs_backup_sync.json', json_encode(['restored_at' => now()->toISOString()]));
        Log::info('RestoreService: Flag needs_backup_sync.json ditulis.');
    }

    private function dumpMysql(array $config, string $outputPath): void
    {
        $mysqldump = $this->findExecutable('mysqldump', ['/usr/bin/mysqldump', '/usr/local/bin/mysqldump']);
        if (! $mysqldump) {
            throw new \RuntimeException('mysqldump tidak ditemukan.');
        }

        $host = escapeshellarg($config['host'] ?? '127.0.0.1');
        $port = escapeshellarg($config['port'] ?? '3306');
        $database = escapeshellarg($config['database']);
        $username = escapeshellarg($config['username']);
        $password = $config['password'] ?? '';
        $passwordOption = $password ? '--password=' . escapeshellarg($password) : '';

        $command = "{$mysqldump} --host={$host} --port={$port} --user={$username} {$passwordOption} --single-transaction {$database} > " . escapeshellarg($outputPath) . ' 2>&1';
        exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new \RuntimeException('mysqldump gagal: ' . implode("\n", $output));
        }
    }

    private function extractZip(string $zipPath, string $destDir): void
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new \RuntimeException('Tidak dapat membuka file ZIP: ' . $zipPath);
        }

        $zip->extractTo($destDir);
        $zip->close();
    }

    private function restoreDatabase(string $sqlPath, ?BackupLog $log = null): void
    {
        if (! file_exists($sqlPath)) {
            throw new \RuntimeException('File database_backup.sql tidak ditemukan di backup.');
        }

        $fileSizeMb = round(filesize($sqlPath) / 1024 / 1024, 2);
        Log::info('RestoreService: Merestore database...', ['sqlPath' => $sqlPath, 'size_mb' => $fileSizeMb]);

        if ($log) {
            $this->updateProgress($log, 40, "Merestore database ({$fileSizeMb} MB)...");
        }

        $connection = config('database.default');
        $config = config('database.connections.' . $connection);

        if ($config['driver'] === 'pgsql') {
            $this->rearrangePdoSqlFile($sqlPath);
            $this->restorePostgres($config, $sqlPath, $log);
        } elseif ($config['driver'] === 'mysql') {
            $this->restoreMysql($config, $sqlPath);
        } else {
            throw new \RuntimeException('Driver database tidak didukung: ' . $config['driver']);
        }
    }

    private function restorePostgres(array $config, string $sqlPath, ?BackupLog $log = null): void
    {
        // Deteksi format SQL sebelum memilih metode restore
        $sqlContent = file_get_contents($sqlPath);
        if ($sqlContent === false) {
            throw new \RuntimeException('Tidak dapat membaca file SQL.');
        }
        $format = $this->detectSqlFormat($sqlContent);
        Log::info('RestoreService: Format SQL terdeteksi: ' . $format);

        $psql = $this->findExecutable(config('backup_app.psql_path', 'psql'), [
            '/usr/bin/psql',
            '/usr/local/bin/psql',
            '/opt/homebrew/bin/psql',
            '/opt/homebrew/opt/postgresql@16/bin/psql',
            '/opt/homebrew/opt/postgresql@15/bin/psql',
        ]);

        if (! $psql) {
            Log::warning('RestoreService: psql tidak ditemukan, menggunakan PDO untuk execute SQL.');
            if ($log) {
                $this->updateProgress($log, 45, 'Merestore database via PDO (psql tidak ditemukan)...');
            }
            $this->restorePostgresWithPdo($sqlPath);

            return;
        }

        // Jika pg_dump format, hapus semua tabel dulu agar CREATE TABLE tidak konflik
        if ($format === 'pgdump') {
            Log::info('RestoreService: Format pg_dump + psql tersedia. Menghapus semua tabel dulu...');
            if ($log) {
                $this->updateProgress($log, 42, 'Menghapus tabel lama sebelum restore...');
            }
            $this->dropAllPostgresTables();
        }

        $host     = escapeshellarg($config['host'] ?? '127.0.0.1');
        $port     = escapeshellarg($config['port'] ?? '5432');
        $database = escapeshellarg($config['database']);
        $username = escapeshellarg($config['username']);
        $password = $config['password'] ?? '';
        $env      = $password ? 'PGPASSWORD=' . escapeshellarg($password) . ' ' : '';

        // Tambahkan timeout agar tidak hang jika Docker tidak dapat dijangkau
        $timeout = $this->hasTimeoutCommand() ? 'timeout 300 ' : '';
        $command = "{$env}{$timeout}{$psql} --host={$host} --port={$port} --username={$username} --dbname={$database} --file=" . escapeshellarg($sqlPath) . ' 2>&1';

        Log::info('RestoreService: Menjalankan psql restore...', ['psql' => $psql, 'host' => $config['host'] ?? '127.0.0.1', 'port' => $config['port'] ?? '5432']);
        exec($command, $output, $exitCode);
        Log::info('RestoreService: psql restore selesai.', ['exitCode' => $exitCode, 'output_preview' => substr(implode("\n", $output), 0, 500)]);

        if ($exitCode !== 0) {
            Log::warning('RestoreService: psql gagal (exit ' . $exitCode . '), fallback ke PDO. Output: ' . implode("\n", $output));
            if ($log) {
                $this->updateProgress($log, 45, 'psql gagal, merestore via PDO...');
            }
            $this->restorePostgresWithPdo($sqlPath);
        } else {
            $this->resetPostgresSequences();
        }
    }

    private function restorePostgresWithPdo(string $sqlPath): void
    {
        $sql = file_get_contents($sqlPath);
        if ($sql === false) {
            throw new \RuntimeException('Tidak dapat membaca file SQL.');
        }

        $format  = $this->detectSqlFormat($sql);
        $sizeMb  = round(strlen($sql) / 1024 / 1024, 2);

        Log::info('RestoreService: Menjalankan restore via PDO.', [
            'format'     => $format,
            'size_mb'    => $sizeMb,
        ]);

        if ($format === 'pgdump') {
            // ── pg_dump format: HAPUS SEMUA TABEL lalu jalankan SQL ──────────
            Log::info('RestoreService: Format pg_dump terdeteksi. Menghapus semua tabel...');
            $this->dropAllPostgresTables();
            Log::info('RestoreService: Semua tabel dihapus. Menjalankan SQL restore...');
            $this->executeSqlStatements($sql);
        } else {
            // ── PDO/MegaKasir format: TRUNCATE + INSERT (data-only) ──────────
            // Format ini sudah pakai session_replication_role = replica
            // sehingga FK constraint tidak menghalangi.
            Log::info('RestoreService: Format PDO (data-only) terdeteksi.');
            $this->executeSqlStatements($sql);
        }

        // Refresh koneksi setelah restore besar
        try {
            DB::reconnect();
        } catch (\Throwable) {
            // Tidak kritis, abaikan
        }

        $this->resetPostgresSequences();

        Log::info('RestoreService: PDO restore selesai.');
    }

    /**
     * Hapus semua tabel, view, sequence di schema public PostgreSQL.
     * Digunakan sebelum merestore backup pg_dump yang sudah mengandung CREATE TABLE.
     */
    private function dropAllPostgresTables(): void
    {
        // Matikan FK sementara agar drop tidak urut
        DB::statement("SET session_replication_role = replica");

        // Drop semua view dulu
        $views = DB::select("SELECT viewname FROM pg_views WHERE schemaname = 'public'");
        foreach ($views as $v) {
            DB::statement('DROP VIEW IF EXISTS "public"."' . $v->viewname . '" CASCADE');
        }

        // Drop semua tabel
        $tables = DB::select("SELECT tablename FROM pg_tables WHERE schemaname = 'public'");
        foreach ($tables as $t) {
            DB::statement('DROP TABLE IF EXISTS "public"."' . $t->tablename . '" CASCADE');
        }

        // Drop semua sequence
        $seqs = DB::select("SELECT sequence_name FROM information_schema.sequences WHERE sequence_schema = 'public'");
        foreach ($seqs as $s) {
            DB::statement('DROP SEQUENCE IF EXISTS "public"."' . $s->sequence_name . '" CASCADE');
        }

        DB::statement("SET session_replication_role = DEFAULT");

        Log::info('RestoreService: Semua objek schema public dihapus.', [
            'tables'    => count($tables),
            'views'     => count($views),
            'sequences' => count($seqs),
        ]);
    }

    /**
     * Sinkronisasikan semua sequence auto-increment PostgreSQL ke nilai ID maksimum di tabel masing-masing.
     * Mencegah error duplicate key / unique violation pada insert berikutnya.
     */
    private function resetPostgresSequences(): void
    {
        Log::info('RestoreService: Menyelaraskan sequence PostgreSQL...');
        try {
            $sequences = DB::select("
                SELECT 
                    s.relname AS sequence_name,
                    t.relname AS table_name,
                    a.attname AS column_name
                FROM pg_class s
                JOIN pg_depend d ON d.objid = s.oid AND d.classid = 'pg_class'::regclass AND d.refclassid = 'pg_class'::regclass
                JOIN pg_class t ON t.oid = d.refobjid
                JOIN pg_attribute a ON a.attrelid = t.oid AND a.attnum = d.refobjsubid
                WHERE s.relkind = 'S' AND t.relnamespace = 'public'::regnamespace
            ");

            $resetCount = 0;
            foreach ($sequences as $seq) {
                $maxId = DB::table($seq->table_name)->max($seq->column_name) ?? 1;
                DB::statement("SELECT setval(?, ?)", [$seq->sequence_name, $maxId]);
                $resetCount++;
            }
            Log::info("RestoreService: Berhasil menyelaraskan {$resetCount} sequence PostgreSQL.");
        } catch (\Throwable $e) {
            Log::error('RestoreService: Gagal menyelaraskan sequence PostgreSQL: ' . $e->getMessage());
        }
    }

    /**
     * Jalankan SQL dari string dengan cara yang aman:
     * - Lewati komentar dan baris kosong
     * - Kumpulkan statement hingga `;` lalu eksekusi satu per satu
     * - Lebih andal daripada DB::unprepared($entireSql) untuk SQL besar
     */
    private function executeSqlStatements(string $sql): void
    {
        $lines     = explode("\n", $sql);
        $buffer    = '';
        $executed  = 0;
        $inDollar  = false; // tangani dollar-quoting PostgreSQL ($$...$$)

        foreach ($lines as $line) {
            $trimmed = rtrim($line);

            // Hitung apakah masuk/keluar dollar-quote block ($$)
            $dollarCount = substr_count($trimmed, '$$');
            if ($dollarCount % 2 !== 0) {
                $inDollar = ! $inDollar;
            }

            $buffer .= $line . "\n";

            // Eksekusi saat menemukan ; di akhir baris dan tidak di dalam dollar-quote
            if (! $inDollar && str_ends_with(rtrim($trimmed), ';')) {
                $stmt = trim($buffer);
                if (! empty($stmt) && ! str_starts_with($stmt, '--')) {
                    try {
                        DB::unprepared($stmt);
                        $executed++;
                    } catch (\Throwable $e) {
                        // Log tapi lanjut — beberapa statement mungkin gagal (CREATE IF NOT EXISTS, dll)
                        Log::warning('RestoreService: Statement gagal (dilanjutkan).', [
                            'stmt_preview' => substr($stmt, 0, 200),
                            'error'        => $e->getMessage(),
                        ]);
                    }
                }
                $buffer = '';
            }
        }

        // Eksekusi sisa jika ada (statement tanpa ; di akhir)
        $stmt = trim($buffer);
        if (! empty($stmt) && ! str_starts_with($stmt, '--')) {
            try {
                DB::unprepared($stmt);
                $executed++;
            } catch (\Throwable $e) {
                Log::warning('RestoreService: Statement terakhir gagal.', ['error' => $e->getMessage()]);
            }
        }

        Log::info('RestoreService: SQL selesai dieksekusi.', ['statements_executed' => $executed]);
    }

    /**
     * Deteksi format SQL: 'pgdump' atau 'pdo' (MegaKasir PDO format).
     */
    private function detectSqlFormat(string $sql): string
    {
        $header = substr($sql, 0, 400);

        if (str_contains($header, 'MegaKasir')) {
            return 'pdo';
        }

        return 'pgdump';
    }

    /**
     * Rearrange a PDO fallback SQL file so that all TRUNCATE statements
     * are executed at the beginning, preventing CASCADE from wiping out
     * previously inserted data due to alphabetical table order.
     */
    private function rearrangePdoSqlFile(string $sqlPath): void
    {
        $sqlContent = file_get_contents($sqlPath);
        if ($sqlContent === false) {
            return;
        }

        if (str_contains($sqlContent, 'Rearranged by RestoreService')) {
            return;
        }

        if ($this->detectSqlFormat($sqlContent) !== 'pdo') {
            return;
        }

        Log::info('RestoreService: Menata ulang berkas SQL format PDO...');

        $lines = explode("\n", $sqlContent);
        $truncates = [];
        $others = [];
        $hasReplicaSet = false;

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if (stripos($trimmed, 'TRUNCATE TABLE') === 0) {
                $truncates[] = $line;
            } else {
                if (str_contains($trimmed, 'session_replication_role = replica')) {
                    $hasReplicaSet = true;
                    continue;
                }
                $others[] = $line;
            }
        }

        // We include the word "MegaKasir" at the very beginning so subsequent calls to detectSqlFormat
        // will still correctly identify this as a 'pdo' format file.
        $newSql = "-- MegaKasir PostgreSQL Backup (Rearranged by RestoreService to prevent cascade truncation bugs)\n";
        if ($hasReplicaSet) {
            $newSql .= "SET session_replication_role = replica;\n\n";
        }

        if (! empty($truncates)) {
            $newSql .= "-- -----------------------------------------------------\n";
            $newSql .= "-- TRUNCATE ALL TABLES FIRST\n";
            $newSql .= "-- -----------------------------------------------------\n";
            $newSql .= implode("\n", $truncates) . "\n\n";
        }

        $newSql .= implode("\n", $others);

        file_put_contents($sqlPath, $newSql);
        Log::info('RestoreService: Berkas SQL format PDO berhasil ditata ulang.');
    }

    /**
     * Cek apakah perintah 'timeout' tersedia di sistem (Linux/macOS).
     */
    private function hasTimeoutCommand(): bool
    {
        $out = shell_exec('which timeout 2>/dev/null');

        return ! empty(trim($out ?? ''));
    }

    private function restoreMysql(array $config, string $sqlPath): void
    {
        $mysql = $this->findExecutable('mysql', ['/usr/bin/mysql', '/usr/local/bin/mysql']);
        if (! $mysql) {
            throw new \RuntimeException('mysql client tidak ditemukan.');
        }

        $host = escapeshellarg($config['host'] ?? '127.0.0.1');
        $port = escapeshellarg($config['port'] ?? '3306');
        $database = escapeshellarg($config['database']);
        $username = escapeshellarg($config['username']);
        $password = $config['password'] ?? '';
        $passwordOption = $password ? '--password=' . escapeshellarg($password) : '';

        $command = "{$mysql} --host={$host} --port={$port} --user={$username} {$passwordOption} {$database} < " . escapeshellarg($sqlPath) . ' 2>&1';
        exec($command, $output, $exitCode);

        if ($exitCode !== 0) {
            throw new \RuntimeException('mysql restore gagal: ' . implode("\n", $output));
        }
    }

    private function restoreFiles(string $filesDir): void
    {
        if (! is_dir($filesDir)) {
            Log::info('RestoreService: No files directory in backup, skipping file restore.');

            return;
        }

        $includePaths = config('backup_app.include_files', [storage_path('app/public')]);

        $iterator = new \DirectoryIterator($filesDir);
        foreach ($iterator as $dirInfo) {
            if ($dirInfo->isDot()) continue;

            $dirName = $dirInfo->getFilename();

            // Find matching destination
            $dest = null;
            foreach ($includePaths as $includePath) {
                if (basename($includePath) === $dirName) {
                    $dest = $includePath;
                    break;
                }
            }

            if (! $dest) {
                // Default: restore to storage/app/public/
                $dest = storage_path('app/public/' . $dirName);
            }

            @mkdir($dest, 0755, true);
            $this->copyDirectory($dirInfo->getRealPath(), $dest);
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
                copy($item->getRealPath(), $target);
            }
        }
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

    private function clearCaches(): void
    {
        try {
            Artisan::call('cache:clear');
            Artisan::call('config:clear');
            Artisan::call('view:clear');
            Artisan::call('route:clear');
        } catch (\Throwable $e) {
            Log::warning('RestoreService: Failed to clear some caches: ' . $e->getMessage());
        }
    }

    private function findExecutable(string $name, array $commonPaths = []): ?string
    {
        if (str_starts_with($name, '/') && file_exists($name) && is_executable($name)) {
            return $name;
        }

        foreach ($commonPaths as $path) {
            if (file_exists($path) && is_executable($path)) {
                return $path;
            }
        }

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
}
