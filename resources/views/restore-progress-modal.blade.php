{{--
    Modal restore progress — ditampilkan di halaman login via Filament render hook.
    Polling publik ke /restore-status tanpa autentikasi.
    Setelah selesai: tombol "Muat Ulang" aktif + countdown 10 detik auto-reload.
--}}
<div
    id="restore-progress-overlay"
    x-data="restoreProgressModal()"
    x-init="start()"
    style="position:fixed;inset:0;z-index:99999;display:flex;align-items:center;justify-content:center;background:rgba(0,0,0,0.80);backdrop-filter:blur(6px);"
>
    <div style="background:#fff;border-radius:24px;padding:40px 48px;max-width:500px;width:90%;box-shadow:0 30px 80px rgba(0,0,0,0.45);text-align:center;">

        {{-- ICON --}}
        <div x-show="!done && !failed" style="margin-bottom:20px;">
            <div style="display:inline-flex;align-items:center;justify-content:center;width:72px;height:72px;border-radius:50%;background:#fffbeb;">
                <svg style="width:40px;height:40px;color:#d97706;animation:spin 1s linear infinite;" fill="none" viewBox="0 0 24 24">
                    <circle style="opacity:.25;" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path style="opacity:.75;" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>
        </div>
        <div x-show="done" style="display:none;margin-bottom:20px;">
            <div style="display:inline-flex;align-items:center;justify-content:center;width:72px;height:72px;border-radius:50%;background:#f0fdf4;">
                <svg style="width:40px;height:40px;color:#16a34a;" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                </svg>
            </div>
        </div>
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
            <div style="height:10px;width:100%;border-radius:999px;background:#fde68a;overflow:hidden;margin-bottom:8px;">
                <div
                    :style="'width:' + progress + '%;'"
                    style="height:10px;border-radius:999px;background:linear-gradient(90deg,#f59e0b,#d97706);transition:width 0.6s ease;width:0%;"
                ></div>
            </div>
            <p x-text="progress + '%'" style="font-size:24px;font-weight:900;color:#b45309;margin:0 0 20px;"></p>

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
                Silakan periksa log aplikasi dan coba restore ulang dari halaman Backup & Restore.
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
[x-cloak] { display: none !important; }
</style>

<script>
function restoreProgressModal() {
    return {
        progress: 0,
        message: 'Menginisialisasi...',
        done: false,
        failed: false,
        errorMessage: '',
        countdown: 10,
        _pollTimer: null,
        _countdownTimer: null,

        start() {
            this.poll();
        },

        async poll() {
            try {
                const res = await fetch('/restore-status', { cache: 'no-store' });
                if (!res.ok) throw new Error('HTTP ' + res.status);

                const data = await res.json();

                if (!data.active) {
                    // File active_restore sudah dihapus (restore selesai dari sesi sebelumnya)
                    window.location.reload();
                    return;
                }

                if (data.failed) {
                    this.failed = true;
                    this.errorMessage = data.message || 'Terjadi kesalahan tidak diketahui.';
                    return;
                }

                if (data.completed) {
                    this.progress = 100;
                    this.message = 'Restore selesai!';
                    this.done = true;
                    this.startCountdown();
                    return;
                }

                this.progress = data.progress || 0;
                this.message = data.message || 'Memproses...';

                // Cek lagi 2 detik kemudian
                this._pollTimer = setTimeout(() => this.poll(), 2000);

            } catch (err) {
                // Network error atau database sedang direstore — retry 3 detik
                this._pollTimer = setTimeout(() => this.poll(), 3000);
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
            if (this._pollTimer) clearTimeout(this._pollTimer);
            if (this._countdownTimer) clearInterval(this._countdownTimer);
            window.location.reload();
        },
    };
}
</script>
