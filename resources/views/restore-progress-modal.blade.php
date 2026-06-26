{{--
    Modal restore progress — ditampilkan di halaman login via Filament render hook.
    Polling publik ke /restore-status tanpa autentikasi.
    Setelah selesai: tombol "Muat Ulang" aktif + countdown 10 detik auto-reload.
--}}
<div
    id="restore-progress-overlay"
    x-data="restoreProgressModal()"
    x-init="start()"
    style="position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,0.82);backdrop-filter:blur(8px);"
>
    <div style="background:#fff;border-radius:24px;padding:40px 48px;max-width:500px;width:90%;box-shadow:0 30px 80px rgba(0,0,0,0.45);text-align:center;">

        {{-- ICON: Berjalan --}}
        <div x-show="!done && !failed" style="margin-bottom:20px;">
            <div style="display:inline-flex;align-items:center;justify-content:center;width:72px;height:72px;border-radius:50%;background:#fffbeb;">
                <svg style="width:40px;height:40px;color:#d97706;animation:spin 1s linear infinite;" fill="none" viewBox="0 0 24 24">
                    <circle style="opacity:.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path style="opacity:.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
        </div>

        {{-- ICON: Selesai --}}
        <div x-show="done" style="display:none;margin-bottom:20px;">
            <div style="display:inline-flex;align-items:center;justify-content:center;width:72px;height:72px;border-radius:50%;background:#f0fdf4;">
                <svg style="width:40px;height:40px;color:#16a34a;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
        </div>

        {{-- ICON: Gagal --}}
        <div x-show="failed" style="display:none;margin-bottom:20px;">
            <div style="display:inline-flex;align-items:center;justify-content:center;width:72px;height:72px;border-radius:50%;background:#fef2f2;">
                <svg style="width:40px;height:40px;color:#dc2626;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </div>
        </div>

        {{-- JUDUL --}}
        <h2 x-show="!done && !failed" style="font-size:20px;font-weight:800;color:#92400e;margin:0 0 4px;">
            Proses Restore Sedang Berjalan
        </h2>
        <h2 x-show="done" style="display:none;font-size:20px;font-weight:800;color:#15803d;margin:0 0 4px;">
            Restore Berhasil!
        </h2>
        <h2 x-show="failed" style="display:none;font-size:20px;font-weight:800;color:#dc2626;margin:0 0 4px;">
            Restore Gagal
        </h2>

        {{-- PROGRESS (saat berjalan) --}}
        <div x-show="!done && !failed" style="margin-top:20px;">
            <p x-text="message" style="font-size:13px;color:#78350f;margin:0 0 14px;min-height:18px;"></p>

            {{-- Progress bar: indeterminate saat displayProgress=0, determinate setelahnya --}}
            <div style="height:10px;width:100%;border-radius:999px;background:#fde68a;overflow:hidden;margin-bottom:8px;position:relative;">
                {{-- Bar determinate --}}
                <div
                    x-show="Math.floor(displayProgress) > 0"
                    :style="'width:' + Math.floor(displayProgress) + '%;'"
                    style="height:10px;border-radius:999px;background:linear-gradient(90deg,#f59e0b,#d97706);transition:width 0.1s linear;position:absolute;left:0;top:0;"
                ></div>
                {{-- Bar indeterminate (animasi sliding) saat masih 0% --}}
                <div
                    x-show="Math.floor(displayProgress) === 0"
                    style="height:10px;border-radius:999px;background:linear-gradient(90deg,#f59e0b,#d97706);position:absolute;top:0;animation:indeterminate 1.5s infinite ease-in-out;"
                ></div>
            </div>

            {{-- Persentase --}}
            <p style="font-size:24px;font-weight:900;color:#b45309;margin:0 0 6px;">
                <span x-show="Math.floor(displayProgress) > 0" x-text="Math.floor(displayProgress) + '%'"></span>
                <span x-show="Math.floor(displayProgress) === 0" style="font-size:14px;color:#b45309;font-weight:600;">Menunggu...</span>
            </p>

            {{-- Elapsed time --}}
            <p x-show="elapsed > 0" x-text="'Waktu berjalan: ' + formatElapsed(elapsed)" style="font-size:11px;color:#9ca3af;margin:0 0 16px;"></p>
            <p x-show="elapsed === 0" style="font-size:11px;color:#9ca3af;margin:0 0 16px;">&nbsp;</p>

            <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:10px 14px;">
                <p style="font-size:12px;color:#991b1b;margin:0;font-weight:600;">
                    ⚠️ Jangan tutup atau refresh halaman ini selama proses berlangsung!
                </p>
            </div>
        </div>

        {{-- SELESAI (done) --}}
        <div x-show="done" style="display:none;margin-top:16px;">
            <p style="font-size:13px;color:#166534;margin:0 0 20px;">
                Semua data berhasil direstore. Silakan muat ulang halaman untuk login kembali.
            </p>

            {{-- Countdown --}}
            <div style="margin-bottom:20px;">
                <p style="font-size:13px;color:#4b5563;margin:0 0 8px;">
                    Halaman akan dimuat ulang otomatis dalam:
                </p>
                <div style="display:inline-flex;align-items:center;justify-content:center;width:64px;height:64px;border-radius:50%;background:#dcfce7;border:3px solid #16a34a;margin-bottom:8px;">
                    <span x-text="countdown" style="font-size:28px;font-weight:900;color:#15803d;"></span>
                </div>
                <p style="font-size:11px;color:#9ca3af;margin:0;">detik</p>
            </div>

            {{-- Tombol muat ulang --}}
            <button
                @click="reloadNow()"
                style="padding:12px 32px;border-radius:12px;background:#15803d;color:#fff;font-weight:700;font-size:14px;border:none;cursor:pointer;box-shadow:0 2px 8px rgba(21,128,61,0.3);"
            >
                Muat Ulang Sekarang
            </button>
        </div>

        {{-- GAGAL (failed) --}}
        <div x-show="failed" style="display:none;margin-top:16px;">
            <div style="background:#fef2f2;border:1px solid #fecaca;border-radius:10px;padding:14px 16px;margin-bottom:16px;text-align:left;">
                <p style="font-size:12px;font-weight:700;color:#991b1b;margin:0 0 4px;">Pesan Error:</p>
                <p x-text="errorMessage" style="font-size:12px;color:#b91c1c;margin:0;word-break:break-word;"></p>
            </div>
            <p style="font-size:12px;color:#6b7280;margin:0 0 16px;">
                Silakan periksa log aplikasi dan coba restore ulang dari halaman Backup &amp; Restore.
            </p>
            <button
                @click="reloadNow()"
                style="padding:10px 28px;border-radius:10px;background:#dc2626;color:#fff;font-weight:700;font-size:13px;border:none;cursor:pointer;"
            >
                Muat Ulang Halaman
            </button>
        </div>

    </div>
</div>

<style>
@keyframes spin { to { transform: rotate(360deg); } }
@keyframes indeterminate {
    0%   { left: -40%; width: 40%; }
    60%  { left: 100%; width: 40%; }
    100% { left: 100%; width: 40%; }
}
[x-cloak] { display: none !important; }
</style>

<script>
function restoreProgressModal() {
    return {
        progress: 0,
        displayProgress: 0,
        message: 'Menginisialisasi...',
        done: false,
        backendCompleted: false,
        failed: false,
        errorMessage: '',
        countdown: 10,
        elapsed: 0,
        _pollTimer: null,
        _countdownTimer: null,
        _progressTimer: null,
        _consecutiveErrors: 0,
        _maxErrors: 15,

        start() {
            this.poll();
            this.startProgressAnimation();
        },

        startProgressAnimation() {
            this._progressTimer = setInterval(() => {
                if (this.failed) {
                    clearInterval(this._progressTimer);
                    return;
                }

                if (this.backendCompleted) {
                    if (this.displayProgress < 100) {
                        this.displayProgress += Math.min(2, 100 - this.displayProgress);
                    } else {
                        clearInterval(this._progressTimer);
                        this.done = true;
                        this.startCountdown();
                    }
                    return;
                }

                // If backend progress is still 0 (pending), keep displayProgress at 0 (indeterminate sliding state)
                if (this.progress === 0) {
                    this.displayProgress = 0;
                    return;
                }

                // Smoothly crawl displayProgress based on the current backend progress stage
                let limit = 25;
                if (this.progress > 0 && this.progress <= 15) {
                    limit = 25;
                } else if (this.progress > 15 && this.progress <= 40) {
                    limit = 50;
                } else if (this.progress > 40 && this.progress <= 75) {
                    limit = 75;
                } else if (this.progress > 75) {
                    limit = 95;
                }

                if (this.displayProgress < limit) {
                    this.displayProgress += 1;
                } else if (this.displayProgress < 95) {
                    // Very slow smooth crawling when waiting for backend to progress
                    this.displayProgress += 0.05;
                }
            }, 80);
        },

        async poll() {
            try {
                const res = await fetch('/restore-status?_t=' + Date.now(), {
                    cache: 'no-store',
                    headers: { 'Accept': 'application/json' }
                });

                if (!res.ok) {
                    throw new Error('HTTP ' + res.status);
                }

                const data = await res.json();
                this._consecutiveErrors = 0; // reset error counter on success

                // Tidak ada restore aktif (sudah selesai dan file dihapus)
                if (!data.active) {
                    // Jika sebelumnya sudah done, biarkan countdown berjalan
                    // Jika belum, langsung reload (mungkin sudah selesai sebelum modal muncul)
                    if (!this.done && !this.backendCompleted) {
                        window.location.reload();
                    }
                    return;
                }

                // Restore gagal
                if (data.failed) {
                    this.failed = true;
                    this.errorMessage = data.message || 'Terjadi kesalahan tidak diketahui.';
                    return; // Hentikan polling
                }

                // Restore selesai — tandai backend selesai
                if (data.completed) {
                    this.progress = 100;
                    this.message = data.message || 'Restore selesai!';
                    this.backendCompleted = true;
                    return; // Hentikan polling
                }

                // Masih berjalan — update UI
                this.progress = data.progress ?? 0;
                this.message  = data.message  ?? 'Memproses...';
                this.elapsed  = data.elapsed  ?? 0;

                // Lanjutkan polling (lebih cepat saat awal, lebih lambat saat sudah lama berjalan)
                const delay = this.elapsed > 300 ? 3000 : 2000;
                this._pollTimer = setTimeout(() => this.poll(), delay);

            } catch (err) {
                // Network error atau database sedang direstore — retry dengan backoff
                this._consecutiveErrors++;

                if (this._consecutiveErrors >= this._maxErrors) {
                    // Terlalu banyak error berturut-turut — kemungkinan server down total
                    this.failed = true;
                    this.errorMessage = 'Tidak dapat terhubung ke server. Proses mungkin telah selesai. Silakan muat ulang halaman secara manual.';
                    return;
                }

                // Saat error (termasuk saat DB sedang restore), tampilkan pesan yang informatif
                if (this.progress === 0) {
                    this.message = 'Menghubungi server...';
                } else if (this.progress < 75) {
                    this.message = 'Merestore database...';
                }

                // Backoff: tambah delay setiap error
                const retryDelay = Math.min(3000 + (this._consecutiveErrors * 1000), 10000);
                this._pollTimer = setTimeout(() => this.poll(), retryDelay);
            }
        },

        startCountdown() {
            this._countdownTimer = setInterval(() => {
                this.countdown--;
                if (this.countdown <= 0) {
                    clearInterval(this._countdownTimer);
                    window.location.reload();
                }
            }, 1000);
        },

        reloadNow() {
            if (this._pollTimer)      clearTimeout(this._pollTimer);
            if (this._countdownTimer) clearInterval(this._countdownTimer);
            if (this._progressTimer)  clearInterval(this._progressTimer);
            window.location.reload();
        },

        formatElapsed(seconds) {
            if (seconds < 60) return seconds + 'd';
            const m = Math.floor(seconds / 60);
            const s = seconds % 60;
            return m + 'm ' + s + 'd';
        },
    };
}
</script>
