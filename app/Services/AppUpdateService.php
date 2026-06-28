<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class AppUpdateService
{
    /**
     * GitHub repository info
     */
    protected string $githubOwner;
    protected string $githubRepo;
    protected string $githubBranch;

    public function __construct()
    {
        $this->githubOwner = config('app.github_owner', 'yourusername');
        $this->githubRepo = config('app.github_repo', 'megakasir');
        $this->githubBranch = config('app.github_branch', 'main');
    }

    /**
     * Get current app version — baca dari git tag, fallback ke config.
     * Di-cache 1 jam. Akan di-clear saat checkForUpdates atau executeUpdate.
     */
    public function getCurrentVersion(): string
    {
        return Cache::remember('app_current_version', 3600, function () {
            $gitVersion = $this->getLatestGitTag($this->resolveGit());

            if ($gitVersion) {
                return $gitVersion;
            }

            return (string) config('app.version', '1.0.0');
        });
    }

    /**
     * Get the highest semantic version tag from git.
     * Mengumpulkan SEMUA tag, lalu mencari versi stabil tertinggi.
     * Pre-release (beta, alpha, rc) hanya dipakai jika tidak ada versi stabil.
     */
    protected function getLatestGitTag(string $git): ?string
    {
        $command = $git . ' tag';

        $process = proc_open($command, [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes, base_path());

        if (! is_resource($process)) {
            return null;
        }

        $stable = [];
        $prerelease = [];

        while (! feof($pipes[1])) {
            $line = trim(fgets($pipes[1]));
            if ($line !== '') {
                // Strip v atau v. prefix (tangani v2.5.8 maupun v.2.5.9)
                $version = preg_replace('/^v\.?/', '', $line);

                // Versi stabil: hanya X.Y.Z tanpa suffix
                if (preg_match('/^\d+\.\d+\.\d+$/', $version)) {
                    $stable[] = $version;
                }
                // Pre-release: X.Y.Z-beta, X.Y.Z-rc1, dll.
                elseif (preg_match('/^\d+\.\d+\.\d+-.+$/', $version)) {
                    $prerelease[] = $version;
                }
            }
        }

        fclose($pipes[1]);
        fclose($pipes[2]);
        proc_close($process);

        // Prioritaskan versi stabil tertinggi
        if (! empty($stable)) {
            usort($stable, 'version_compare');
            return end($stable);
        }

        // Fallback ke pre-release tertinggi jika tidak ada stabil
        if (! empty($prerelease)) {
            usort($prerelease, 'version_compare');
            return end($prerelease);
        }

        return null;
    }

    /**
     * Resolve git binary path
     */
    protected function resolveGit(): string
    {
        return PHP_OS_FAMILY === 'Windows'
            ? '"C:\\Program Files\\Git\\cmd\\git.exe"'
            : 'git';
    }

    /**
     * Get latest version from GitHub releases
     * Cache selama 1 jam
     */
    public function getLatestVersion(): ?array
    {
        return Cache::remember('app_latest_version', 3600, function () {
            try {
                // Log untuk debug
                // Log::info('Checking GitHub for updates', [
                //     'owner' => $this->githubOwner,
                //     'repo' => $this->githubRepo,
                // ]);

                // Cek dari GitHub Releases
                /** @var \Illuminate\Http\Client\Response $response */
                $response = Http::withUserAgent('MyLaravelApp') // Tambahkan ini
                            ->timeout(10)
                            ->get("https://api.github.com/repos/{$this->githubOwner}/{$this->githubRepo}/releases/latest");

                if ($response->successful()) {
                    $data = $response->json();

                    // Log::info('GitHub API success', ['version' => $data['tag_name'] ?? 'unknown']);

                    return [
                        'version' => preg_replace('/^v\\.?/', '', $data['tag_name'] ?? 'unknown'),
                        'name' => $data['name'] ?? 'Unknown',
                        'published_at' => $data['published_at'] ?? null,
                        'body' => $data['body'] ?? '',
                        'html_url' => $data['html_url'] ?? null,
                    ];
                }

                // Log::warning('GitHub API returned non-successful response', [
                //     'status' => $response->status(),
                //     'body' => $response->body(),
                // ]);

                // Fallback: Cek commit terakhir jika tidak ada releases
                return $this->getLatestCommit();

            } catch (\Exception $e) {
                // Log::error('Failed to fetch latest version from GitHub', [
                //     'error' => $e->getMessage(),
                //     'trace' => $e->getTraceAsString(),
                // ]);
                return null;
            }
        });
    }

    /**
     * Get latest commit from GitHub
     */
    protected function getLatestCommit(): ?array
    {
        try {
            /** @var \Illuminate\Http\Client\Response $response */
            $response = Http::timeout(10)
                ->get("https://api.github.com/repos/{$this->githubOwner}/{$this->githubRepo}/commits/{$this->githubBranch}");

            if ($response->successful()) {
                $data = $response->json();
                return [
                    'version' => substr($data['sha'] ?? '', 0, 7),
                    'name' => $data['commit']['message'] ?? 'Latest commit',
                    'published_at' => $data['commit']['committer']['date'] ?? null,
                    'body' => $data['commit']['message'] ?? '',
                    'html_url' => $data['html_url'] ?? null,
                ];
            }
        } catch (\Exception $e) {
            Log::warning('Failed to fetch latest commit: ' . $e->getMessage());
        }

        return null;
    }

    /**
     * Check if update is available
     */
    public function hasUpdate(): bool
    {
        $current = $this->getCurrentVersion();
        $latest = $this->getLatestVersion();

        if (!$latest) {
            return false;
        }

        return version_compare($latest['version'], $current, '>');
    }

    /**
     * Ambil versi terbaru dari cache TANPA memicu network call baru ke GitHub.
     * Dipakai oleh badge navigasi & notifikasi yang dievaluasi di setiap request --
     * supaya cek ke GitHub hanya terjadi saat user klik tombol "Cek Update"
     * (atau dari scheduler harian), bukan di setiap page load.
     */
    public function peekLatestVersion(): ?array
    {
        return Cache::get('app_latest_version');
    }

    /**
     * Sama seperti hasUpdate(), tapi hanya berdasarkan data yang sudah ter-cache
     * sebelumnya (dari klik "Cek Update" atau scheduler) -- tidak memicu
     * pengecekan baru ke GitHub.
     */
    public function peekHasUpdate(): bool
    {
        $latest = $this->peekLatestVersion();

        if (!$latest) {
            return false;
        }

        return version_compare($latest['version'], $this->getCurrentVersion(), '>');
    }

    /**
     * Get local git commits
     */
    public function getLocalCommits(int $limit = 10): array
    {
        $isWindows = PHP_OS_FAMILY === 'Windows';
        $git = $isWindows ? '"C:\\Program Files\\Git\\cmd\\git.exe"' : 'git';

        $command = $git . ' log --pretty=format:"%h|%s|%an|%ci" --abbrev-commit -n ' . $limit;

        $process = proc_open($command, [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes, base_path());

        $commits = [];

        if (is_resource($process)) {
            while (!feof($pipes[1])) {
                $line = trim(fgets($pipes[1]));
                if (!empty($line)) {
                    $parts = explode('|', $line);
                    if (count($parts) === 4) {
                        $commits[] = [
                            'hash' => $parts[0],
                            'message' => $parts[1],
                            'author' => $parts[2],
                            'date' => $parts[3],
                        ];
                    }
                }
            }

            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
        }

        return $commits;
    }

    /**
     * Get current git branch
     */
    public function getCurrentBranch(): string
    {
        $isWindows = PHP_OS_FAMILY === 'Windows';
        $git = $isWindows ? '"C:\\Program Files\\Git\\cmd\\git.exe"' : 'git';

        $command = $git . ' branch --show-current';

        $process = proc_open($command, [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes, base_path());

        $branch = 'unknown';

        if (is_resource($process)) {
            $branch = trim(fgets($pipes[1]));
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
        }

        return $branch ?: 'unknown';
    }

    /**
     * Get current commit hash
     */
    public function getCurrentCommit(): string
    {
        $isWindows = PHP_OS_FAMILY === 'Windows';
        $git = $isWindows ? '"C:\\Program Files\\Git\\cmd\\git.exe"' : 'git';

        $command = $git . ' rev-parse --short HEAD';

        $process = proc_open($command, [
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ], $pipes, base_path());

        $commit = 'unknown';

        if (is_resource($process)) {
            $commit = trim(fgets($pipes[1]));
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
        }

        return $commit ?: 'unknown';
    }

    /**
     * Execute update command
     */
    public function executeUpdate(): \Generator
    {
        $isWindows = PHP_OS_FAMILY === 'Windows';
        $git = $isWindows ? '"C:\\Program Files\\Git\\cmd\\git.exe"' : 'git';
        $composer = $isWindows ? '"C:\\ProgramData\\ComposerSetup\\bin\\composer.bat"' : 'composer';

        $npm = $isWindows ? 'npm.cmd' : 'npm';

        // Perintah update
        $commands = [
            'Fetching latest changes' => $git . ' fetch origin ' . $this->githubBranch . ' --tags',
            'Resetting to latest' => $git . ' reset --hard origin/' . $this->githubBranch,
            'Cleaning untracked files' => $git . ' clean -df',
            'Updating dependencies' => $composer . ' install --no-dev --optimize-autoloader',
            'Running migrations' => 'php artisan migrate --force',
            'Building assets' => $npm . ' run build',
            'Generasi permission ulang dari Filament Shield ' => 'php artisan shield:generate --all --panel=admin',
            'Clearing application cache' => 'php artisan optimize:clear',
            'Clearing Filament cache' => 'php artisan filament:optimize-clear',
            'Caching application' => 'php artisan optimize',
            'Caching Filament' => 'php artisan filament:optimize',
        ];

        $success = true;

        foreach ($commands as $step => $command) {
            yield "⏳ {$step}...\n";

            // 2>&1 agar stderr ikut tertangkap di stdout
            $process = proc_open($command . ' 2>&1', [
                1 => ['pipe', 'w'],
            ], $pipes, base_path());

            if (is_resource($process)) {
                while (!feof($pipes[1])) {
                    $line = fgets($pipes[1]);
                    if ($line !== false) {
                        yield $line;
                    }
                }

                fclose($pipes[1]);
                $exitCode = proc_close($process);

                if ($exitCode !== 0) {
                    yield "❌ Failed: {$step} (exit code: {$exitCode})\n";
                    $success = false;
                    break;
                }

                yield "✅ {$step} completed\n\n";
            }
        }

        if ($success) {
            $newVersion = $this->getVersionFromGitTag($git);
            if ($newVersion) {
                $this->updateEnvVersion($newVersion);
                yield "📝 APP_VERSION updated to {$newVersion}\n";
            }
            Cache::forget('app_latest_version');
            Cache::forget('app_current_version');

            yield "✅ Versi terbaru aktif dari git tag\n";
        }

        // Clear cache untuk version check
        Cache::forget('app_latest_version');
        Cache::forget('app_current_version');

        yield "\n🎉 Update completed successfully!\n";
    }

    /**
     * Baca versi terbaru dari git tag
     */
    protected function getVersionFromGitTag(?string $git = null): ?string
    {
        $git = $git ?? $this->resolveGit();

        $process = proc_open($git . ' describe --tags --abbrev=0 2>&1', [
            1 => ['pipe', 'w'],
        ], $pipes, base_path());

        if (is_resource($process)) {
            $tag = trim(fgets($pipes[1]));
            fclose($pipes[1]);
            proc_close($process);

            // Strip v atau v. prefix (tangani v2.5.8 maupun v.2.5.9)
            $version = preg_replace('/^v\\.?/', '', $tag);
            if (preg_match('/^(\d+\.\d+\.\d+)$/', $version)) {
                return $version;
            }
            // Izinkan pre-release (beta, rc) jika itu yang tersedia
            if (preg_match('/^(\d+\.\d+\.\d+-.+)$/', $version)) {
                return $version;
            }
        }

        return null;
    }

    /**
     * Update APP_VERSION di file .env
     */
    protected function updateEnvVersion(string $version): void
    {
        $envPath = base_path('.env');

        if (!file_exists($envPath)) {
            return;
        }

        $content = file_get_contents($envPath);

        if (str_contains($content, 'APP_VERSION=')) {
            $content = preg_replace('/^APP_VERSION=.*/m', 'APP_VERSION=' . $version, $content);
        } else {
            $content .= "\nAPP_VERSION=" . $version;
        }

        file_put_contents($envPath, $content);
    }

    /**
     * Get update changelog from GitHub release notes
     */
    public function getChangelog(): ?string
    {
        $latest = $this->getLatestVersion();
        return $latest['body'] ?? null;
    }
}
