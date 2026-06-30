<x-filament-panels::page>

    @push('scripts')
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                void restoreConfigFromStorage();
            });

            // Di SPA mode, DOMContentLoaded hanya fired sekali.
            // Gunakan livewire:navigated untuk re-init saat kembali ke halaman ini.
            // Handler ini di-cleanup otomatis oleh Livewire saat blade ini di-unmount.

            async function restoreConfigFromStorage() {
                // Baca langsung dari localStorage — tanpa fetch ke server
                // agar tidak memicu session mutation di SPA mode.
                const storedTerminalId = localStorage.getItem('print_terminal_id') || '';
                const storedUrl = localStorage.getItem('print_agent_url') || 'http://localhost:6789';
                const storedKey = localStorage.getItem('print_agent_key') || '';
                const storedPrinter = localStorage.getItem('print_printer_name') || '';

                @this.dispatch('print-restore-config', {
                    terminal_id: storedTerminalId,
                    agent_url: storedUrl,
                    agent_key: storedKey,
                    printer_name: storedPrinter
                });

                // Jalankan non-blocking — tidak perlu await agar tidak menahan render
                void checkAgentStatus();
            }

            // Deteksi CORS / Private Network Access:
            // halaman HTTP (non-localhost) mengakses agent di localhost → browser blokir.
            function isCorsBlocked(agentUrl) {
                const pageIsHttp  = window.location.protocol !== 'https:';
                const pageIsLocal = /^(localhost|127\.0\.0\.1|::1|\[::1\])/i.test(window.location.hostname);
                const agentIsLocal = /^(https?:\/\/)?(localhost|127\.0\.0\.1|::1)(:\d+)?(\/|$)/i.test(agentUrl || '');
                return pageIsHttp && !pageIsLocal && agentIsLocal;
            }

            async function checkAgentStatus() {
                if (!window.PrintClient) return;
                // isOnline() sudah memiliki timeout 3 detik — tidak akan hang
                const online = await window.PrintClient.isOnline();
                @this.dispatch('print-agent-status', { online: !!online });

                if (!online) {
                    const configUrl = window.PrintClient?.getConfig?.()?.agentUrl || 'http://localhost:6789';
                    if (isCorsBlocked(configUrl)) {
                        @this.dispatch('print-cors-warning', { agent_url: configUrl });
                    }
                }
            }

            function normalizeEventDetail(detail) {
                const payload = detail?.[0] || detail || {};

                return {
                    terminal_id: payload.terminal_id || payload.terminalId || '',
                    agent_url: (payload.agent_url || payload.agentUrl || '').trim(),
                    api_key: (payload.api_key || payload.apiKey || '').trim(),
                    printer_name: payload.printer_name || payload.printerName || '',
                };
            }

            window.addEventListener('print-test-connection', async function (e) {
                const { terminal_id, agent_url, api_key, printer_name } = normalizeEventDetail(e.detail);
                const currentConfig = window.PrintClient?.getConfig?.() || {};
                const targetAgentUrl = agent_url || currentConfig.agentUrl || 'http://localhost:6789';
                const targetApiKey = api_key || currentConfig.apiKey || '';

                // Simpan hanya ke localStorage (tanpa server POST) untuk menghindari
                // CSRF token rotation yang merusak session Filament di SPA mode.
                if (targetAgentUrl && window.PrintClient?.persistTerminalConfigLocal) {
                    window.PrintClient.persistTerminalConfigLocal({
                        terminal_id:  terminal_id || '',
                        agent_url:    targetAgentUrl,
                        agent_key:    targetApiKey,
                        printer_name: printer_name || null,
                    });
                }

                const online = await window.PrintClient.isOnlineAt(targetAgentUrl);
                @this.dispatch('print-agent-status', { online: !!online });
                const authenticated = online ? await window.PrintClient.canAuthenticateWith(targetAgentUrl, targetApiKey) : false;

                if (online && authenticated) {
                    @this.dispatch('print-success', { message: 'Print Agent online dan siap digunakan!' });
                } else if (online) {
                    @this.dispatch('print-failed', { message: 'Print Agent online, tetapi API Key tidak valid atau tidak cocok dengan service.' });
                } else {
                    // Cek apakah kegagalan disebabkan oleh CORS / Private Network Access
                    if (isCorsBlocked(targetAgentUrl)) {
                        @this.dispatch('print-cors-warning', { agent_url: targetAgentUrl });
                    } else {
                        @this.dispatch('print-failed', { message: 'Print Agent tidak merespons di ' + targetAgentUrl });
                    }
                }
            });

        </script>
    @endpush

    {{-- Status Agent --}}
    <div class="mb-4">
        <div class="flex items-center gap-3 p-4 rounded-xl border" style="{{ $agentStatus
    ? 'background-color:#f0fdf4;border-color:#bbf7d0;'
    : 'background-color:#fff1f2;border-color:#fecdd3;' }}">

            <div class="w-3 h-3 rounded-full flex-shrink-0 {{ $agentStatus ? 'animate-pulse' : '' }}"
                style="background-color:{{ $agentStatus ? '#22c55e' : '#ef4444' }};"></div>

            <div class="flex-1">
                <p class="font-semibold text-sm" style="color:{{ $agentStatus ? '#15803d' : '#b91c1c' }};">
                    Print Agent {{ $agentStatus ? 'ONLINE ✓' : 'OFFLINE ✗' }}
                </p>
                <p class="text-xs text-gray-500 mt-0.5">
                    @if($agentStatus)
                        Printer siap menerima print job dari komputer ini.
                    @else
                        Print Agent belum berjalan di komputer ini. Ikuti panduan instalasi di bawah.
                    @endif
                </p>
            </div>

            <button onclick="checkAgentStatus()" class="text-xs text-gray-500 hover:text-gray-700 underline shrink-0">↻
                Refresh</button>
        </div>
        @if(!$agentStatus)
            <div class="mt-2 p-3 rounded-xl border border-orange-200 dark:border-orange-800 text-xs animate-pulse" style="background-color:#fffbeb;color:#c2410c;">
                ⚠️ <strong>Menggunakan VPS (HTTP)?</strong> Jika status tetap OFFLINE padahal Print Agent sudah berjalan, koneksi kemungkinan diblokir oleh kebijakan keamanan browser (CORS / Private Network Access). Silakan baca solusi cepat di bagian bawah pada menu <strong>🔧 Troubleshooting</strong>.
            </div>
        @endif
    </div>

    {{-- Akses Panel Print Agent --}}
    <div class="mb-4">
        <div class="flex items-center justify-between gap-4 p-4 rounded-xl border flex-wrap gap-y-3"
            style="background-color:#f9fafb;border-color:#e5e7eb;">

            <div>
                <p class="font-semibold text-sm text-gray-800 dark:text-gray-200">
                    🖥️ Panel Print Agent
                </p>
                <p class="text-xs text-gray-500 dark:text-gray-400 mt-0.5">
                    Kelola printer, lebar kertas, test print, start/stop service, dan lihat log — semuanya dari satu
                    panel.
                    Panel berjalan di komputer kasir ini di alamat
                    <code class="bg-gray-200 dark:bg-gray-700 px-1 rounded">{{ rtrim(config('print.agent_browser_url', 'http://localhost:6789'), '/') }}/ui</code>.
                </p>
            </div>

            <a href="{{ rtrim(config('print.agent_browser_url', 'http://localhost:6789'), '/') }}/ui" target="_blank"
                class="inline-flex items-center gap-2 px-6 py-2.5 rounded-xl text-sm font-semibold transition-all shadow-sm"
                style="{{ $agentStatus
    ? 'background-color:#018390;color:#ffffff;'
    : 'background-color:#e5e7eb;color:#9ca3af;cursor:not-allowed;pointer-events:none;' }}" @if(!$agentStatus)
    tabindex="-1" aria-disabled="true" @endif>
                <x-filament::icon icon="heroicon-o-arrow-top-right-on-square" class="w-4 h-4" />
                Buka Panel Print Agent
            </a>
        </div>

        @if(!$agentStatus)
            <p class="text-xs text-gray-400 dark:text-gray-500 mt-1.5 ml-1">
                Tombol akan aktif setelah Print Agent berjalan dan status menjadi ONLINE.
            </p>
        @endif
    </div>


    {{-- Form Konfigurasi --}}
    <form wire:submit.prevent>
        {{ $this->form }}
    </form>

    {{-- Download & Panduan Install --}}
    <x-filament::section class="mt-6">
        <x-slot name="heading">📦 Instalasi Print Agent</x-slot>
        <x-slot name="description">
            Print Agent harus diinstall di setiap komputer kasir yang terhubung ke printer.
            Cukup install sekali — akan berjalan otomatis setiap komputer dinyalakan.
        </x-slot>

        {{-- Download --}}
        <div
            class="mb-6 p-4 rounded-xl bg-primary-50 dark:bg-primary-950 border border-primary-200 dark:border-primary-800">
            <div class="flex items-center justify-between gap-4 flex-wrap">
                <div>
                    <p class="font-semibold text-primary-700 dark:text-primary-300 text-sm">🖨️ Print Agent v2.1</p>
                    <p class="text-xs text-primary-600 dark:text-primary-400 mt-0.5">
                        Kompatibel Windows & macOS &nbsp;·&nbsp; Node.js required &nbsp;·&nbsp; ~500KB
                    </p>
                </div>
                <a href="{{ asset('print-agent/PrintAgent.zip') }}" download="PrintAgent.zip"
                    class="inline-flex items-center gap-2 px-6 py-2.5 bg-primary-600 hover:bg-primary-700 active:bg-primary-800 text-white text-sm font-semibold rounded-xl transition-all shadow-sm">
                    <x-filament::icon icon="heroicon-o-arrow-down-tray" class="w-4 h-4" />
                    Download Print Agent
                </a>
            </div>
        </div>

        {{-- Tab OS --}}
        <div x-data="{ tab: 'windows' }">

            <div class="flex gap-2 mb-5 border-b border-gray-200 dark:border-gray-700">
                <button @click="tab = 'windows'" :class="tab === 'windows'
                        ? 'border-primary-600 text-primary-600 dark:text-primary-400'
                        : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                    class="px-4 py-2 text-sm font-semibold border-b-2 -mb-px transition-colors">🪟 Windows</button>
                <button @click="tab = 'mac'" :class="tab === 'mac'
                        ? 'border-primary-600 text-primary-600 dark:text-primary-400'
                        : 'border-transparent text-gray-500 hover:text-gray-700 dark:hover:text-gray-300'"
                    class="px-4 py-2 text-sm font-semibold border-b-2 -mb-px transition-colors">🍎 macOS</button>
            </div>

            {{-- ── WINDOWS ── --}}
            <div x-show="tab === 'windows'" x-transition class="space-y-3 text-sm">

                <div
                    class="flex gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                    <span
                        class="w-6 h-6 rounded-full bg-primary-600 text-white text-xs font-bold flex items-center justify-center flex-shrink-0 mt-0.5">1</span>
                    <div>
                        <p class="font-semibold text-gray-800 dark:text-gray-200">Download & Install Node.js</p>
                        <p class="text-gray-500 dark:text-gray-400 mt-0.5">
                            Download <a href="https://nodejs.org" target="_blank"
                                class="text-primary-600 underline font-medium">Node.js LTS</a>
                            dari nodejs.org dan install seperti aplikasi biasa (klik Next sampai selesai).
                        </p>
                    </div>
                </div>

                <div
                    class="flex gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                    <span
                        class="w-6 h-6 rounded-full bg-primary-600 text-white text-xs font-bold flex items-center justify-center flex-shrink-0 mt-0.5">2</span>
                    <div>
                        <p class="font-semibold text-gray-800 dark:text-gray-200">Download & Extract Print Agent ke
                            <code class="bg-gray-200 dark:bg-gray-700 px-1 rounded">C:\PrintAgent</code>
                        </p>
                        <p class="text-gray-500 dark:text-gray-400 mt-0.5">
                            Download file Print Agent di atas. Klik kanan file ZIP → <strong>Extract All</strong>,
                            arahkan ke <code class="bg-gray-200 dark:bg-gray-700 px-1 rounded">C:\</code> lalu rename
                            foldernya menjadi
                            <code class="bg-gray-200 dark:bg-gray-700 px-1 rounded">PrintAgent</code>.
                        </p>
                        <p class="text-xs text-blue-600 dark:text-blue-400 mt-1">
                            ℹ️ Pastikan hasilnya: <code
                                class="bg-gray-200 dark:bg-gray-700 px-1 rounded">C:\PrintAgent\src\server.js</code>
                        </p>
                    </div>
                </div>

                <div
                    class="flex gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                    <span
                        class="w-6 h-6 rounded-full bg-primary-600 text-white text-xs font-bold flex items-center justify-center flex-shrink-0 mt-0.5">3</span>
                    <div>
                        <p class="font-semibold text-gray-800 dark:text-gray-200">Jalankan Installer sebagai
                            Administrator</p>
                        <p class="text-gray-500 dark:text-gray-400 mt-0.5">
                            Buka <code class="bg-gray-200 dark:bg-gray-700 px-1 rounded">C:\PrintAgent</code> di File
                            Explorer,
                            klik kanan <code
                                class="bg-gray-200 dark:bg-gray-700 px-1 rounded">INSTALL-WINDOWS.bat</code>
                            → pilih <strong>"Run as Administrator"</strong> → klik <strong>Yes</strong>.
                        </p>
                        <p class="text-xs text-blue-600 dark:text-blue-400 mt-1">
                            ℹ️ Proses instalasi berjalan otomatis. Setelah selesai, browser akan membuka panel Print
                            Agent.
                        </p>
                    </div>
                </div>

                <div
                    class="flex gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                    <span
                        class="w-6 h-6 rounded-full bg-primary-600 text-white text-xs font-bold flex items-center justify-center flex-shrink-0 mt-0.5">4</span>
                    <div>
                        <p class="font-semibold text-gray-800 dark:text-gray-200">Edit file <code
                                class="bg-gray-200 dark:bg-gray-700 px-1 rounded">.env</code></p>
                        <p class="text-gray-500 dark:text-gray-400 mt-0.5">
                            Buka <code class="bg-gray-200 dark:bg-gray-700 px-1 rounded">C:\PrintAgent\.env</code>
                            dengan Notepad
                            (jika belum ada, copy dari <code
                                class="bg-gray-200 dark:bg-gray-700 px-1 rounded">.env.example</code>).
                            Pastikan baris <code
                                class="bg-gray-200 dark:bg-gray-700 px-1 rounded">PRINT_AGENT_KEY</code> diisi:
                        </p>
                        <div class="mt-2 p-2 bg-gray-900 rounded text-xs font-mono leading-relaxed">
                            <span class="text-gray-400">PRINT_AGENT_KEY=</span><span
                                class="text-yellow-300">{{ config('print.agent_key', 'secret123') }}</span>
                        </div>
                        <p class="text-xs text-orange-600 dark:text-orange-400 mt-1">
                            ⚠️ Nilai di atas harus diisi persis seperti itu — jangan diubah. Jalankan langkah ini jika pada jendela penginstalan tidak ada perintah untuk mengubah file <code>.env</code>
                        </p>
                    </div>
                </div>

                <div
                    class="flex gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                    <span
                        class="w-6 h-6 rounded-full bg-primary-600 text-white text-xs font-bold flex items-center justify-center flex-shrink-0 mt-0.5">5</span>
                    <div>
                        <p class="font-semibold text-gray-800 dark:text-gray-200">Atur Printer di Panel Print Agent</p>
                        <p class="text-gray-500 dark:text-gray-400 mt-0.5">
                            Di panel yang terbuka secara otomatis, pilih nama printer dari dropdown,
                            klik <strong>Test Print</strong> untuk verifikasi, lalu klik <strong>Simpan
                                Pengaturan</strong>.
                        </p>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                            Atau akses manual via tombol <strong>"Buka Panel Print Agent"</strong> di bagian atas
                            halaman ini.
                        </p>
                    </div>
                </div>

                <div style="display:flex; gap:12px; padding:12px; border-radius:10px; background-color:#ecfdf5; border:1px solid #bbf7d0;">
                    <span style="width:24px; height:24px; border-radius:9999px; background-color:#16a34a; color:#ffffff; font-size:12px; font-weight:700; display:flex; align-items:center; justify-content:center; flex-shrink:0; margin-top:2px;">✓</span>

                    <div>
                        <p style="font-weight:600; font-size:14px; color:#15803d; margin:0;">Kembali & klik Test Koneksi di halaman ini
                        </p>

                        <p style="font-size:13px; color:#16a34a; margin-top:4px;">
                            Jika status berubah menjadi <strong>ONLINE ✓</strong> di bagian atas,
                            instalasi berhasil dan printer siap digunakan.
                        </p>
                    </div>
                </div>

                <div
                    class="p-3 rounded-lg bg-yellow-50 dark:bg-yellow-950 border border-yellow-200 dark:border-yellow-800 text-xs text-yellow-700 dark:text-yellow-300">
                    💡 <strong>Instalasi hanya perlu dilakukan sekali.</strong>
                    Print Agent berjalan sebagai Windows Service dan akan aktif otomatis setiap Windows dinyalakan —
                    tanpa perlu login atau membuka apapun.
                </div>
            </div>

            {{-- ── macOS ── --}}
            <div x-show="tab === 'mac'" x-transition style="display:none" class="space-y-3 text-sm">

                <div
                    class="flex gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                    <span
                        class="w-6 h-6 rounded-full bg-primary-600 text-white text-xs font-bold flex items-center justify-center flex-shrink-0 mt-0.5">1</span>
                    <div>
                        <p class="font-semibold text-gray-800 dark:text-gray-200">Install Node.js</p>
                        <p class="text-gray-500 dark:text-gray-400 mt-0.5">Buka Terminal, jalankan salah satu:</p>
                        <div class="mt-1 p-2 bg-gray-900 rounded text-xs font-mono text-green-400">
                            brew install node &nbsp;<span class="text-gray-500"># via Homebrew (disarankan)</span>
                        </div>
                        <p class="text-gray-500 dark:text-gray-400 mt-1">
                            Atau download dari <a href="https://nodejs.org" target="_blank"
                                class="text-primary-600 underline font-medium">nodejs.org</a>.
                        </p>
                    </div>
                </div>

                <div
                    class="flex gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                    <span
                        class="w-6 h-6 rounded-full bg-primary-600 text-white text-xs font-bold flex items-center justify-center flex-shrink-0 mt-0.5">2</span>
                    <div>
                        <p class="font-semibold text-gray-800 dark:text-gray-200">Download & Extract Print Agent</p>
                        <p class="text-gray-500 dark:text-gray-400 mt-0.5">
                            Download file di atas, extract ke folder misalnya
                            <code class="bg-gray-200 dark:bg-gray-700 px-1 rounded">~/PrintAgent</code>.
                        </p>
                    </div>
                </div>

                <div
                    class="flex gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                    <span
                        class="w-6 h-6 rounded-full bg-primary-600 text-white text-xs font-bold flex items-center justify-center flex-shrink-0 mt-0.5">3</span>
                    <div>
                        <p class="font-semibold text-gray-800 dark:text-gray-200">Setup file <code
                                class="bg-gray-200 dark:bg-gray-700 px-1 rounded">.env</code></p>
                        <div class="mt-1 p-2 bg-gray-900 rounded text-xs font-mono text-green-400 leading-relaxed">
                            cd ~/PrintAgent<br>
                            cp .env.example .env<br>
                            nano .env
                        </div>
                        <p class="text-gray-500 dark:text-gray-400 mt-1">Ubah baris <code
                                class="bg-gray-200 dark:bg-gray-700 px-1 rounded">PRINT_AGENT_KEY</code> menjadi:</p>
                        <div class="mt-1 p-2 bg-gray-900 rounded text-xs font-mono">
                            <span class="text-gray-400">PRINT_AGENT_KEY=</span><span
                                class="text-yellow-300">{{ config('print.agent_key', 'secret123') }}</span>
                        </div>
                        <p class="text-xs text-gray-400 mt-1">Simpan: <kbd
                                class="bg-gray-200 dark:bg-gray-700 px-1 rounded">Ctrl+O</kbd> → Enter → <kbd
                                class="bg-gray-200 dark:bg-gray-700 px-1 rounded">Ctrl+X</kbd></p>
                    </div>
                </div>

                <div
                    class="flex gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                    <span
                        class="w-6 h-6 rounded-full bg-primary-600 text-white text-xs font-bold flex items-center justify-center flex-shrink-0 mt-0.5">4</span>
                    <div>
                        <p class="font-semibold text-gray-800 dark:text-gray-200">Jalankan Installer</p>
                        <div class="mt-1 p-2 bg-gray-900 rounded text-xs font-mono text-green-400 leading-relaxed">
                            chmod +x install-mac.sh<br>
                            ./install-mac.sh
                        </div>
                        <p class="text-xs text-blue-600 dark:text-blue-400 mt-1">
                            ℹ️ Setelah selesai, browser otomatis membuka panel Print Agent.
                        </p>
                    </div>
                </div>

                <div
                    class="flex gap-3 p-3 rounded-lg bg-gray-50 dark:bg-gray-900 border border-gray-200 dark:border-gray-700">
                    <span
                        class="w-6 h-6 rounded-full bg-primary-600 text-white text-xs font-bold flex items-center justify-center flex-shrink-0 mt-0.5">5</span>
                    <div>
                        <p class="font-semibold text-gray-800 dark:text-gray-200">Atur Printer di Panel Print Agent</p>
                        <p class="text-gray-500 dark:text-gray-400 mt-0.5">
                            Di panel yang terbuka secara otomatis, pilih printer → <strong>Test Print</strong> →
                            <strong>Simpan Pengaturan</strong>.
                        </p>
                        <p class="text-xs text-gray-400 dark:text-gray-500 mt-1">
                            Atau akses manual via tombol <strong>"Buka Panel Print Agent"</strong> di bagian atas
                            halaman ini.
                        </p>
                    </div>
                </div>

                <div
                    class="flex gap-3 p-3 rounded-lg bg-success-50 dark:bg-success-950 border border-success-200 dark:border-success-800">
                    <span
                        class="w-6 h-6 rounded-full bg-success-600 text-white text-xs font-bold flex items-center justify-center flex-shrink-0 mt-0.5">✓</span>
                    <div>
                        <p class="font-semibold text-success-700 dark:text-success-300">Kembali & klik Test Koneksi di
                            halaman ini</p>
                        <p class="text-success-600 dark:text-success-400 mt-0.5">
                            Status <strong>ONLINE ✓</strong> = instalasi berhasil.
                        </p>
                    </div>
                </div>

                <div
                    class="p-3 rounded-lg bg-yellow-50 dark:bg-yellow-950 border border-yellow-200 dark:border-yellow-800 text-xs text-yellow-700 dark:text-yellow-300">
                    💡 <strong>Instalasi hanya perlu dilakukan sekali.</strong>
                    Print Agent didaftarkan sebagai LaunchAgent macOS dan aktif otomatis setiap kali login.
                </div>
            </div>
        </div>

        {{-- Troubleshooting --}}
        <details class="mt-6 text-sm" style="margin-top: 2rem;">
            <summary
                class="cursor-pointer font-semibold text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-200 select-none">
                🔧 Troubleshooting
            </summary>
            <div
                class="mt-3 space-y-4 text-gray-600 dark:text-gray-400 pl-4 border-l-2 border-gray-200 dark:border-gray-700">
                <div>
                    <p class="font-semibold text-gray-700 dark:text-gray-300">Print Agent tidak terdeteksi (OFFLINE)?
                    </p>
                    <p class="mt-0.5">Buka tab browser baru, akses <code
                            class="bg-gray-100 dark:bg-gray-800 px-1 rounded">http://localhost:6789/health</code>. Jika
                        tidak bisa dibuka, Print Agent belum berjalan — buka panel dan start service.</p>
                </div>
                <div>
                    <p class="font-semibold text-gray-700 dark:text-gray-300">Error CORS / Blocked by CORS Policy saat menggunakan VPS?</p>
                    <p class="mt-0.5">
                        Jika aplikasi kasir Anda berjalan di VPS menggunakan protokol HTTP biasa (misal: <code>http://103.170.97.192:8000</code>), browser modern akan memblokir request ke <code>localhost</code> demi alasan keamanan (Private Network Access).
                    </p>
                    <div class="mt-2 p-3 rounded-lg border border-orange-200 dark:border-orange-850 text-xs" style="background-color:#fffbeb;color:#c2410c;">
                        <p class="font-semibold"><u>Cara Mengatasinya (Solusi Tercepat):</u></p>
                        <ol class="list-decimal pl-4 mt-1.5 space-y-1">
                            <li>Buka tab baru di browser komputer kasir tersebut, akses alamat url: <code class="bg-white dark:bg-gray-800 px-1 rounded font-mono">chrome://flags/#block-insecure-private-network-requests</code> (atau <code>edge://flags/...</code> jika menggunakan Microsoft Edge).</li>
                            <li>Cari flag <strong>"Block insecure private network requests"</strong> (atau <em>Respect the result of Private Network Access preflights</em>).</li>
                            <li>Ubah pilihannya dari Default/Enabled menjadi <strong>Disabled</strong>.</li>
                            <li><strong><u>Untuk browser chrome terbaru :</u></strong></li>
                            <li>Cari flag <strong>"Insecure origins treated as secure"</strong>.</li>
                            <li>Ubah pilihannya menjadi <strong>Enabled</strong> atau <strong>Diaktifkan</strong>.</li>
                            <li>Pada form inputya masukkan alamat url aplikasi kasir <code class="bg-white dark:bg-gray-800 px-1 rounded font-mono">http://ip:8000</code>. Misal: <code class="bg-white dark:bg-gray-800 px-1 rounded font-mono">http://103.170.97.192:8000</code>.</li>
                            <li>Klik tombol <strong>Relaunch</strong> di bagian bawah browser untuk me-restart browser kasir.</li>
                            <li>Abaikan jika terdapat notifikasi atau peringatan pada halaman kasir di browser (biasanya ada diatas halaman aplikasi).</li>
                        </ol>
                        <p class="mt-2 text-gray-600 dark:text-gray-500">
                            <em>Catatan:</em> Solusi permanen dan lebih aman adalah menggunakan <strong>HTTPS</strong> pada domain VPS Anda, lalu mengunduh ulang Print Agent dari halaman ini (Print Agent terbaru sudah memiliki handler PNA CORS).
                        </p>
                    </div>
                </div>
                <div>
                    <p class="font-semibold text-gray-700 dark:text-gray-300">Start / Stop / Restart / Uninstall
                        service?</p>
                    <p class="mt-0.5">Gunakan tombol <strong>"Buka Panel Print Agent"</strong> di atas → tab <strong>🔧
                            Service</strong>. Semua operasi bisa dilakukan tanpa command prompt.</p>
                </div>
                <div>
                    <p class="font-semibold text-gray-700 dark:text-gray-300">Struk tidak keluar dari printer?</p>
                    <p class="mt-0.5">Buka panel → <strong>Test Print</strong>. Pastikan printer sudah dipilih, driver
                        terinstall, dan ada kertas di printer.</p>
                </div>
                <div>
                    <p class="font-semibold text-gray-700 dark:text-gray-300">Melihat log error?</p>
                    <p class="mt-0.5">Buka panel → tab <strong>📋 Log</strong> untuk melihat aktivitas dan error secara
                        real-time.</p>
                </div>
                <div>
                    <p class="font-semibold text-gray-700 dark:text-gray-300">API Key tidak valid?</p>
                    <p class="mt-0.5">Pastikan <code
                            class="bg-gray-100 dark:bg-gray-800 px-1 rounded">PRINT_AGENT_KEY</code> di file <code
                            class="bg-gray-100 dark:bg-gray-800 px-1 rounded">.env</code> Print Agent diisi:</p>
                    <code
                        class="block mt-1 bg-gray-900 text-yellow-300 px-2 py-1 rounded text-xs font-mono">{{ config('print.agent_key', 'secret123') }}</code>
                </div>
            </div>
        </details>

    </x-filament::section>

</x-filament-panels::page>
