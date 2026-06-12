<x-filament-panels::page>

{{-- Poll aktif hanya saat ada proses backup berjalan --}}
@if ($this->isProcessing)
<div wire:poll.3000ms="refreshProgress"></div>
@endif

<div style="display:flex;flex-direction:column;gap:20px;">

    {{-- ══════════════════════════════════════
         STATS CARDS
    ══════════════════════════════════════ --}}
    <div style="display:grid;grid-template-columns:repeat(3,1fr);gap:16px;">

        <div style="display:flex;align-items:center;gap:16px;padding:20px;border-radius:16px;background:#ffffff;border:1px solid #e5e7eb;box-shadow:0 1px 4px rgba(0,0,0,0.06);">
            <div style="display:flex;align-items:center;justify-content:center;width:48px;height:48px;border-radius:12px;background:#eff6ff;flex-shrink:0;">
                <x-filament::icon icon="carbon-ibm-cloud-databases" class="h-6 w-6" style="color:#2563eb;" />
            </div>
            <div>
                <p style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.05em;color:#9ca3af;margin:0;">Total Backup</p>
                <p style="font-size:28px;font-weight:900;color:#111827;margin:2px 0 0;line-height:1;">{{ $this->storageStats['backup_count'] }}</p>
            </div>
        </div>

        <div style="display:flex;align-items:center;gap:16px;padding:20px;border-radius:16px;background:#ffffff;border:1px solid #e5e7eb;box-shadow:0 1px 4px rgba(0,0,0,0.06);">
            <div style="display:flex;align-items:center;justify-content:center;width:48px;height:48px;border-radius:12px;background:#fffbeb;flex-shrink:0;">
                <x-filament::icon icon="heroicon-o-archive-box" class="h-6 w-6" style="color:#d97706;" />
            </div>
            <div>
                <p style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.05em;color:#9ca3af;margin:0;">Ukuran Backup</p>
                <p style="font-size:28px;font-weight:900;color:#111827;margin:2px 0 0;line-height:1;">{{ $this->storageStats['total_backup_size_formatted'] }}</p>
            </div>
        </div>

        <div style="display:flex;align-items:center;gap:16px;padding:20px;border-radius:16px;background:#ffffff;border:1px solid #e5e7eb;box-shadow:0 1px 4px rgba(0,0,0,0.06);">
            <div style="display:flex;align-items:center;justify-content:center;width:48px;height:48px;border-radius:12px;background:#f0fdf4;flex-shrink:0;">
                <x-filament::icon icon="heroicon-o-circle-stack" class="h-6 w-6" style="color:#16a34a;" />
            </div>
            <div>
                <p style="font-size:11px;font-weight:600;text-transform:uppercase;letter-spacing:0.05em;color:#9ca3af;margin:0;">Storage Tersedia</p>
                <p style="font-size:28px;font-weight:900;color:#111827;margin:2px 0 0;line-height:1;">{{ $this->storageStats['disk_free_formatted'] }}</p>
            </div>
        </div>

    </div>

    {{-- ══════════════════════════════════════
         PROGRESS: BACKUP
    ══════════════════════════════════════ --}}
    @if ($this->activeBackupJob)
    @php $job = $this->activeBackupJob; $backupRunningMinutes = $job->started_at ? $job->started_at->diffInMinutes(now()) : 0; @endphp
    <div style="padding:20px;border-radius:16px;background:#eff6ff;border:1px solid #bfdbfe;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
            <div style="display:flex;align-items:center;gap:12px;">
                <svg class="h-5 w-5 animate-spin" style="color:#2563eb;" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <div>
                    <p style="font-weight:700;font-size:14px;color:#1e40af;margin:0;">Backup Sedang Berjalan</p>
                    <p style="font-size:12px;color:#3b82f6;margin:2px 0 0;">{{ $job->progress_message ?? 'Memproses...' }}</p>
                </div>
            </div>
            <span style="font-size:24px;font-weight:900;color:#1d4ed8;">{{ $job->progress }}%</span>
        </div>
        <div style="height:8px;width:100%;border-radius:999px;background:#bfdbfe;">
            <div style="height:8px;border-radius:999px;background:#2563eb;transition:width 0.5s;width:{{ $job->progress }}%;"></div>
        </div>
        <div style="margin-top:12px;display:flex;align-items:center;justify-content:space-between;gap:12px;">
            <p style="font-size:11px;color:#3b82f6;margin:0;display:flex;align-items:center;gap:5px;">
                <x-filament::icon icon="heroicon-m-clock" class="h-3.5 w-3.5" />
                Berjalan sejak {{ $job->started_at ? $job->started_at->format('H:i:s') : '-' }}
                @if($backupRunningMinutes >= 3)
                    <span style="color:#dc2626;font-weight:600;">({{ $backupRunningMinutes }} menit — kemungkinan macet)</span>
                @endif
            </p>
            <x-filament::button
                wire:click="forceStopAll"
                wire:confirm="Yakin ingin menghentikan proses backup yang sedang berjalan? Proses akan ditandai sebagai gagal."
                color="danger"
                size="xs"
                icon="heroicon-m-stop-circle"
            >
                Hentikan Paksa
            </x-filament::button>
        </div>
    </div>
    @endif

    {{-- ══════════════════════════════════════
         PROGRESS: RESTORE
    ══════════════════════════════════════ --}}
    @if ($this->activeRestoreJob)
    @php $rjob = $this->activeRestoreJob; $restoreRunningMinutes = $rjob->started_at ? $rjob->started_at->diffInMinutes(now()) : 0; @endphp
    <div style="padding:20px;border-radius:16px;background:#fffbeb;border:1px solid #fde68a;">
        <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;">
            <div style="display:flex;align-items:center;gap:12px;">
                <svg class="h-5 w-5 animate-spin" style="color:#d97706;" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
                <div>
                    <p style="font-weight:700;font-size:14px;color:#92400e;margin:0;">Restore Sedang Berjalan</p>
                    <p style="font-size:12px;color:#d97706;margin:2px 0 0;">{{ $rjob->progress_message ?? 'Memproses...' }}</p>
                </div>
            </div>
            <span style="font-size:24px;font-weight:900;color:#b45309;">{{ $rjob->progress }}%</span>
        </div>
        <div style="height:8px;width:100%;border-radius:999px;background:#fde68a;">
            <div style="height:8px;border-radius:999px;background:#d97706;transition:width 0.5s;width:{{ $rjob->progress }}%;"></div>
        </div>
        <div style="margin-top:10px;display:flex;align-items:center;justify-content:space-between;gap:12px;">
            <p style="font-size:11px;color:#b45309;margin:0;display:flex;align-items:center;gap:6px;">
                <x-filament::icon icon="heroicon-m-exclamation-triangle" class="h-3.5 w-3.5" />
                Jangan tutup halaman ini selama restore berlangsung.
                @if($restoreRunningMinutes >= 5)
                    <span style="color:#dc2626;font-weight:600;">({{ $restoreRunningMinutes }} menit — kemungkinan macet)</span>
                @endif
            </p>
            <x-filament::button
                wire:click="forceStopAll"
                wire:confirm="Yakin ingin menghentikan proses restore? Proses ditandai gagal dan data mungkin tidak sepenuhnya terestore."
                color="danger"
                size="xs"
                icon="heroicon-m-stop-circle"
            >
                Hentikan Paksa
            </x-filament::button>
        </div>
    </div>
    @endif

    {{-- ══════════════════════════════════════
         TABS CONTAINER
    ══════════════════════════════════════ --}}
    <div style="border-radius:16px;border:1px solid #e5e7eb;background:#ffffff;box-shadow:0 1px 4px rgba(0,0,0,0.06);overflow:hidden;">

        {{-- Tab Nav --}}
        <div style="display:flex;border-bottom:1px solid #e5e7eb;background:#f9fafb;">
            <button
                wire:click="$set('activeTab', 'backup')"
                style="display:flex;align-items:center;gap:8px;padding:14px 24px;font-size:14px;font-weight:600;border:none;background:none;cursor:pointer;border-bottom:2px solid {{ $activeTab === 'backup' ? '#018390' : 'transparent' }};color:{{ $activeTab === 'backup' ? '#018390' : '#6b7280' }};transition:color 0.15s;margin-bottom:-1px;"
            >
                <x-filament::icon icon="heroicon-o-archive-box-arrow-down" class="h-4 w-4" />
                Daftar Backup
                @if ($this->backupLogs->where('status', 'completed')->count() > 0)
                <span style="padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:#e0f2fe;color:#0369a1;">
                    {{ $this->backupLogs->where('status', 'completed')->count() }}
                </span>
                @endif
            </button>
            <button
                wire:click="$set('activeTab', 'restore')"
                style="display:flex;align-items:center;gap:8px;padding:14px 24px;font-size:14px;font-weight:600;border:none;background:none;cursor:pointer;border-bottom:2px solid {{ $activeTab === 'restore' ? '#018390' : 'transparent' }};color:{{ $activeTab === 'restore' ? '#018390' : '#6b7280' }};transition:color 0.15s;margin-bottom:-1px;"
            >
                <x-filament::icon icon="heroicon-o-arrow-up-tray" class="h-4 w-4" />
                Restore Data
            </button>
            <button
                wire:click="$set('activeTab', 'history')"
                style="display:flex;align-items:center;gap:8px;padding:14px 24px;font-size:14px;font-weight:600;border:none;background:none;cursor:pointer;border-bottom:2px solid {{ $activeTab === 'history' ? '#018390' : 'transparent' }};color:{{ $activeTab === 'history' ? '#018390' : '#6b7280' }};transition:color 0.15s;margin-bottom:-1px;"
            >
                <x-filament::icon icon="heroicon-o-clock" class="h-4 w-4" />
                Riwayat
            </button>
        </div>

        {{-- ── TAB: DAFTAR BACKUP ── --}}
        @if ($activeTab === 'backup')
        <div style="padding:24px;">

            <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:16px;margin-bottom:20px;flex-wrap:wrap;">
                <div>
                    <h2 style="font-size:15px;font-weight:700;color:#111827;margin:0;">Backup Database & Files</h2>
                    <p style="font-size:13px;color:#6b7280;margin:4px 0 0;">
                        Maksimal <strong>{{ config('backup_app.max_backups', 10) }}</strong> backup disimpan secara bergilir.
                    </p>
                </div>
                <x-filament::button
                    wire:click="startBackup"
                    wire:loading.attr="disabled"
                    icon="heroicon-o-plus"
                    :disabled="$this->isProcessing"
                    color="primary"
                >
                    <span wire:loading.remove wire:target="startBackup">Buat Backup Baru</span>
                    <span wire:loading wire:target="startBackup">Memproses...</span>
                </x-filament::button>
            </div>

            {{-- Table --}}
            <div style="border-radius:12px;border:1px solid #e5e7eb;overflow:hidden;">
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr style="background:#f9fafb;border-bottom:1px solid #e5e7eb;">
                            <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">File Backup</th>
                            <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Tanggal</th>
                            <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Ukuran</th>
                            <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Status</th>
                            <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Durasi</th>
                            <th style="padding:10px 16px;text-align:right;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->backupLogs as $log)
                        <tr style="border-bottom:1px solid #f3f4f6;transition:background 0.1s;" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
                            <td style="padding:14px 16px;">
                                <div style="display:flex;align-items:center;gap:10px;">
                                    <div style="display:flex;align-items:center;justify-content:center;width:32px;height:32px;border-radius:8px;background:#f3f4f6;flex-shrink:0;">
                                        <x-filament::icon icon="heroicon-o-document-arrow-down" class="h-4 w-4" style="color:#9ca3af;" />
                                    </div>
                                    <span style="font-size:13px;font-weight:500;color:#111827;">
                                        {{ $log->filename ?? 'Sedang diproses...' }}
                                    </span>
                                </div>
                            </td>
                            <td style="padding:14px 16px;font-size:13px;color:#4b5563;white-space:nowrap;">
                                {{ $log->created_at->translatedFormat('d M Y, H:i') }}
                            </td>
                            <td style="padding:14px 16px;font-size:13px;font-weight:600;color:#374151;white-space:nowrap;">
                                {{ $log->file_size_formatted }}
                            </td>
                            <td style="padding:14px 16px;">
                                @if ($log->status === 'running' || $log->status === 'pending')
                                <div style="display:flex;align-items:center;gap:8px;">
                                    <div style="height:6px;width:80px;border-radius:999px;background:#e0f2fe;">
                                        <div style="height:6px;border-radius:999px;background:#0284c7;width:{{ $log->progress }}%;"></div>
                                    </div>
                                    <span style="font-size:11px;font-weight:700;color:#0284c7;">{{ $log->progress }}%</span>
                                </div>
                                @else
                                <x-filament::badge :color="$log->status_color">{{ $log->status_label }}</x-filament::badge>
                                @endif
                            </td>
                            <td style="padding:14px 16px;font-size:13px;color:#9ca3af;white-space:nowrap;">
                                {{ $log->duration ?? '—' }}
                            </td>
                            <td style="padding:14px 16px;text-align:right;">
                                <div style="display:flex;align-items:center;justify-content:flex-end;gap:8px;">
                                    @if ($log->status === 'completed' && $log->file_path && file_exists($log->file_path))
                                    <x-filament::button wire:click="downloadBackup({{ $log->id }})" size="sm" color="gray" icon="heroicon-o-arrow-down-tray">
                                        Download
                                    </x-filament::button>
                                    @endif
                                    @if (!$log->is_running)
                                    <x-filament::button wire:click="confirmDelete({{ $log->id }})" size="sm" color="danger" icon="heroicon-o-trash">
                                        Hapus
                                    </x-filament::button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @if ($log->error_message)
                        <tr>
                            <td colspan="6" style="padding:8px 16px;background:#fff1f2;border-bottom:1px solid #fecdd3;">
                                <p style="font-size:11px;color:#b91c1c;margin:0;">
                                    <span style="font-weight:700;">Error:</span> {{ $log->error_message }}
                                </p>
                            </td>
                        </tr>
                        @endif
                        @empty
                        <tr>
                            <td colspan="6" style="padding:56px 16px;text-align:center;">
                                <x-filament::icon icon="heroicon-o-archive-box-x-mark" class="mx-auto h-10 w-10" style="color:#d1d5db;margin-bottom:12px;display:block;" />
                                <p style="font-size:14px;font-weight:500;color:#6b7280;margin:0;">Belum ada backup tersimpan.</p>
                                <p style="font-size:12px;color:#9ca3af;margin:4px 0 0;">Klik "Buat Backup Baru" untuk memulai.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

        {{-- ── TAB: RESTORE ── --}}
        @if ($activeTab === 'restore')
        <div style="padding:24px;">

            <h2 style="font-size:15px;font-weight:700;color:#111827;margin:0 0 4px;">Restore dari File Backup</h2>
            <p style="font-size:13px;color:#6b7280;margin:0 0 20px;">
                Upload file backup (.zip) untuk merestore database dan files ke kondisi saat backup dibuat.
            </p>

            {{-- Warning --}}
            <div style="display:flex;gap:16px;padding:16px;border-radius:12px;background:#fffbeb;border:1px solid #fde68a;margin-bottom:20px;">
                <div style="display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:10px;background:#fef3c7;flex-shrink:0;margin-top:2px;">
                    <x-filament::icon icon="heroicon-o-exclamation-triangle" class="h-5 w-5" style="color:#d97706;" />
                </div>
                <div>
                    <p style="font-weight:700;font-size:13px;color:#92400e;margin:0 0 6px;">Perhatian — Baca sebelum melanjutkan</p>
                    <ul style="margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:4px;">
                        <li style="font-size:13px;color:#78350f;display:flex;gap:8px;"><span style="color:#d97706;">•</span> Restore akan <strong>menimpa semua data saat ini</strong> secara permanen.</li>
                        <li style="font-size:13px;color:#78350f;display:flex;gap:8px;"><span style="color:#d97706;">•</span> <strong>Lakukan backup manual terlebih dahulu</strong> sebelum proses restore untuk berjaga-jaga.</li>
                        <li style="font-size:13px;color:#78350f;display:flex;gap:8px;"><span style="color:#d97706;">•</span> Pastikan file backup berasal dari aplikasi dan versi yang sama.</li>
                        <li style="font-size:13px;color:#78350f;display:flex;gap:8px;"><span style="color:#d97706;">•</span> <strong>Jangan tutup, refresh, atau pindah halaman</strong> selama proses berlangsung.</li>
                    </ul>
                </div>
            </div>

            {{-- Upload Zone --}}
            <div style="border-radius:16px;border:2px dashed #d1d5db;padding:40px 24px;text-align:center;background:#f9fafb;">
                <div style="display:flex;align-items:center;justify-content:center;width:64px;height:64px;border-radius:16px;background:#e0f2fe;margin:0 auto 16px;">
                    <x-filament::icon icon="heroicon-o-cloud-arrow-up" class="h-9 w-9" style="color:#0284c7;" />
                </div>
                <p style="font-size:14px;font-weight:600;color:#374151;margin:0 0 4px;">Upload File Backup</p>
                <p style="font-size:12px;color:#9ca3af;margin:0 0 20px;">Format: .zip &nbsp;·&nbsp; Maksimal {{ config('backup_app.max_upload_size_mb', 512) }} MB</p>

                <input
                    type="file"
                    wire:model="restoreFile"
                    accept=".zip"
                    class="block mx-auto text-sm text-gray-600 dark:text-gray-300
                        file:mr-4 file:rounded-lg file:border-0 file:px-4 file:py-2
                        file:text-sm file:font-semibold file:cursor-pointer
                        file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100"
                />

                <div wire:loading wire:target="restoreFile" style="margin-top:10px;font-size:12px;color:#0284c7;">
                    Memvalidasi file...
                </div>
            </div>

            @if ($restoreFileName)
            <div style="display:flex;align-items:center;gap:16px;padding:16px;border-radius:12px;background:#f0fdf4;border:1px solid #bbf7d0;margin-top:16px;">
                <div style="display:flex;align-items:center;justify-content:center;width:36px;height:36px;border-radius:10px;background:#dcfce7;flex-shrink:0;">
                    <x-filament::icon icon="heroicon-o-check-circle" class="h-5 w-5" style="color:#16a34a;" />
                </div>
                <div style="flex:1;min-width:0;">
                    <p style="font-size:13px;font-weight:600;color:#15803d;margin:0;">File siap untuk direstore</p>
                    <p style="font-size:12px;color:#166534;margin:2px 0 0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $restoreFileName }}</p>
                </div>
                <x-filament::button wire:click="confirmRestore" color="warning" icon="heroicon-o-arrow-path" :disabled="$this->isProcessing">
                    Mulai Restore
                </x-filament::button>
            </div>
            @endif
        </div>
        @endif

        {{-- ── TAB: RIWAYAT ── --}}
        @if ($activeTab === 'history')
        <div style="padding:24px;">

            <h2 style="font-size:15px;font-weight:700;color:#111827;margin:0 0 20px;">Riwayat Backup & Restore</h2>

            <div style="border-radius:12px;border:1px solid #e5e7eb;overflow:hidden;">
                <table style="width:100%;border-collapse:collapse;">
                    <thead>
                        <tr style="background:#f9fafb;border-bottom:1px solid #e5e7eb;">
                            <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Tipe</th>
                            <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Filename / Keterangan</th>
                            <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Tanggal</th>
                            <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Oleh</th>
                            <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Status</th>
                            <th style="padding:10px 16px;text-align:left;font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:0.05em;color:#6b7280;">Durasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $allLogs = \App\Models\BackupLog::latest()->limit(50)->get(); @endphp
                        @forelse ($allLogs as $log)
                        <tr style="border-bottom:1px solid #f3f4f6;transition:background 0.1s;" onmouseover="this.style.background='#f9fafb'" onmouseout="this.style.background=''">
                            <td style="padding:12px 16px;">
                                @if ($log->type === 'backup')
                                <x-filament::badge color="primary">Backup</x-filament::badge>
                                @else
                                <x-filament::badge color="warning">Restore</x-filament::badge>
                                @endif
                            </td>
                            <td style="padding:12px 16px;font-size:13px;color:#374151;max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                {{ $log->filename ?? $log->notes ?? '—' }}
                            </td>
                            <td style="padding:12px 16px;font-size:13px;color:#6b7280;white-space:nowrap;">
                                {{ $log->created_at->translatedFormat('d M Y, H:i') }}
                            </td>
                            <td style="padding:12px 16px;font-size:13px;color:#6b7280;white-space:nowrap;">
                                {{ $log->createdBy?->name ?? 'System' }}
                            </td>
                            <td style="padding:12px 16px;">
                                <x-filament::badge :color="$log->status_color">{{ $log->status_label }}</x-filament::badge>
                            </td>
                            <td style="padding:12px 16px;font-size:13px;color:#9ca3af;white-space:nowrap;">
                                {{ $log->duration ?? '—' }}
                            </td>
                        </tr>
                        @if ($log->error_message)
                        <tr>
                            <td colspan="6" style="padding:8px 16px;background:#fff1f2;border-bottom:1px solid #fecdd3;">
                                <p style="font-size:11px;color:#b91c1c;margin:0;"><span style="font-weight:700;">Error:</span> {{ $log->error_message }}</p>
                            </td>
                        </tr>
                        @endif
                        @empty
                        <tr>
                            <td colspan="6" style="padding:56px 16px;text-align:center;">
                                <x-filament::icon icon="heroicon-o-clock" class="mx-auto h-10 w-10" style="color:#d1d5db;margin-bottom:12px;display:block;" />
                                <p style="font-size:14px;font-weight:500;color:#6b7280;margin:0;">Belum ada riwayat backup atau restore.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @endif

    </div>{{-- end tabs container --}}

</div>{{-- end layout --}}

{{-- ══════════════════════════════════════
     MODAL: HAPUS
══════════════════════════════════════ --}}
@if ($showDeleteConfirm)
<div style="position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(0,0,0,0.5);backdrop-filter:blur(4px);">
    <div style="width:100%;max-width:420px;border-radius:20px;background:#ffffff;box-shadow:0 20px 60px rgba(0,0,0,0.2);overflow:hidden;">
        <div style="padding:20px 24px;border-bottom:1px solid #f3f4f6;display:flex;align-items:center;gap:12px;">
            <div style="display:flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:12px;background:#fee2e2;flex-shrink:0;">
                <x-filament::icon icon="heroicon-o-trash" class="h-5 w-5" style="color:#dc2626;" />
            </div>
            <div>
                <h3 style="font-size:15px;font-weight:700;color:#111827;margin:0;">Hapus Backup</h3>
                <p style="font-size:12px;color:#9ca3af;margin:2px 0 0;">Tindakan ini tidak dapat dibatalkan</p>
            </div>
        </div>
        <div style="padding:20px 24px;">
            <p style="font-size:14px;color:#4b5563;margin:0;">File backup akan dihapus secara permanen dari server. Apakah Anda yakin ingin melanjutkan?</p>
        </div>
        <div style="padding:0 24px 20px;display:flex;justify-content:flex-end;gap:10px;">
            <x-filament::button color="gray" wire:click="cancelDelete">Batal</x-filament::button>
            <x-filament::button color="danger" wire:click="deleteBackup" icon="heroicon-o-trash">Ya, Hapus</x-filament::button>
        </div>
    </div>
</div>
@endif

{{-- ══════════════════════════════════════
     MODAL: RESTORE
══════════════════════════════════════ --}}
@if ($showRestoreConfirm)
<div style="position:fixed;inset:0;z-index:50;display:flex;align-items:center;justify-content:center;padding:16px;background:rgba(0,0,0,0.5);backdrop-filter:blur(4px);">
    <div style="width:100%;max-width:480px;border-radius:20px;background:#ffffff;box-shadow:0 20px 60px rgba(0,0,0,0.2);overflow:hidden;">
        <div style="padding:20px 24px;border-bottom:1px solid #f3f4f6;display:flex;align-items:center;gap:12px;">
            <div style="display:flex;align-items:center;justify-content:center;width:40px;height:40px;border-radius:12px;background:#fef3c7;flex-shrink:0;">
                <x-filament::icon icon="heroicon-o-arrow-path" class="h-5 w-5" style="color:#d97706;" />
            </div>
            <div>
                <h3 style="font-size:15px;font-weight:700;color:#111827;margin:0;">Konfirmasi Restore</h3>
                <p style="font-size:12px;color:#9ca3af;margin:2px 0 0;">Anda akan di-logout dan restore berjalan di background</p>
            </div>
        </div>
        <div style="padding:20px 24px;display:flex;flex-direction:column;gap:14px;">
            <div style="display:flex;align-items:center;gap:12px;padding:12px;border-radius:10px;background:#f8fafc;border:1px solid #e2e8f0;">
                <x-filament::icon icon="heroicon-o-document-arrow-down" class="h-5 w-5" style="color:#94a3b8;flex-shrink:0;" />
                <div style="min-width:0;">
                    <p style="font-size:11px;color:#94a3b8;margin:0 0 2px;">File yang akan direstore</p>
                    <p style="font-size:13px;font-weight:600;color:#1e293b;margin:0;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">{{ $restoreFileName }}</p>
                </div>
            </div>
            <div style="display:flex;flex-direction:column;gap:8px;">
                <div style="display:flex;align-items:flex-start;gap:10px;">
                    <x-filament::icon icon="heroicon-o-exclamation-circle" class="h-4 w-4 mt-0.5" style="color:#dc2626;flex-shrink:0;" />
                    <p style="font-size:13px;color:#4b5563;margin:0;"><strong>Semua data transaksi saat ini akan ditimpa</strong> oleh data dari file backup.</p>
                </div>
                <div style="display:flex;align-items:flex-start;gap:10px;">
                    <x-filament::icon icon="heroicon-o-exclamation-circle" class="h-4 w-4 mt-0.5" style="color:#dc2626;flex-shrink:0;" />
                    <p style="font-size:13px;color:#4b5563;margin:0;">Proses ini <strong>tidak dapat dibatalkan</strong>. Pastikan sudah melakukan backup manual sebelum melanjutkan.</p>
                </div>
                <div style="display:flex;align-items:flex-start;gap:10px;">
                    <x-filament::icon icon="heroicon-o-exclamation-circle" class="h-4 w-4 mt-0.5" style="color:#d97706;flex-shrink:0;" />
                    <p style="font-size:13px;color:#4b5563;margin:0;">Setelah selesai, Anda akan <strong>otomatis keluar</strong> dan diminta login kembali.</p>
                </div>
            </div>
        </div>
        <div style="padding:0 24px 20px;display:flex;justify-content:flex-end;gap:10px;">
            <x-filament::button color="gray" wire:click="cancelRestore">Batal</x-filament::button>
            <x-filament::button color="warning" icon="heroicon-o-arrow-right-start-on-rectangle" wire:click="startRestore" wire:loading.attr="disabled">
                <span wire:loading.remove wire:target="startRestore">Ya, Logout & Mulai Restore</span>
                <span wire:loading wire:target="startRestore">Memproses...</span>
            </x-filament::button>
        </div>
    </div>
</div>
@endif

</x-filament-panels::page>
