<footer class="bg-gray-200 text-center py-4 text-sm text-gray-600">
    <strong>Copyright &copy; {{ now()->year }} Megakasir</strong> - CV IT TECH PRODUCTION. All Rights Reserved.
    <span class="text-right"><strong>Version App</strong> v{{ app(\App\Services\AppUpdateService::class)->getCurrentVersion() }} in use.</span>
</footer>

<div id="pwa-install-banner" class="fixed bottom-4 right-4 z-[60] hidden max-w-sm rounded-2xl border border-gray-200 bg-white p-4 shadow-2xl">
    <div class="flex items-start gap-3">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-primary-600 text-white">
            <x-filament::icon icon="heroicon-o-device-phone-mobile" class="h-5 w-5" />
        </div>
        <div class="min-w-0 flex-1">
            <p class="text-sm font-semibold text-gray-900">Install Megakasir</p>
            <p class="mt-1 text-xs text-gray-500">
                Pasang aplikasi ke device supaya bisa dibuka seperti aplikasi native.
            </p>
            <div class="mt-3 flex gap-2">
                <x-filament::button id="pwa-install-button" type="button" size="sm" color="primary">
                    Install
                </x-filament::button>
                <x-filament::button id="pwa-dismiss-button" type="button" size="sm" color="gray" outlined>
                    Tutup
                </x-filament::button>
            </div>
        </div>
    </div>
</div>

<meta name="print-agent-url" content="{{ config('print.agent_browser_url', 'http://localhost:6789') }}">
<meta name="print-agent-key" content="{{ config('print.agent_key', '') }}">
<script src="{{ asset('js/print-client.js') }}"></script>
<script>
    // Konfigurasi terminal dikelola oleh print-client.js dan endpoint print-terminals.
</script>
<script>
    (() => {
        if (!('serviceWorker' in navigator)) {
            return;
        }

        const banner = document.getElementById('pwa-install-banner');
        const installButton = document.getElementById('pwa-install-button');
        const dismissButton = document.getElementById('pwa-dismiss-button');
        let deferredPrompt = null;
        const bannerDismissedKey = 'megakasir_pwa_banner_dismissed';

        const isStandalone = window.matchMedia?.('(display-mode: standalone)')?.matches || window.navigator.standalone === true;
        if (isStandalone) {
            return;
        }

        const showBannerIfAllowed = () => {
            if (localStorage.getItem(bannerDismissedKey) !== '1') {
                banner?.classList.remove('hidden');
            }
        };

        window.addEventListener('DOMContentLoaded', showBannerIfAllowed, { once: true });
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('{{ asset('sw.js') }}').catch(() => {});
            showBannerIfAllowed();
        });

        window.addEventListener('beforeinstallprompt', (event) => {
            event.preventDefault();
            deferredPrompt = event;
            banner?.classList.remove('hidden');
        });

        window.addEventListener('appinstalled', () => {
            deferredPrompt = null;
            banner?.classList.add('hidden');
        });

        installButton?.addEventListener('click', async () => {
            if (!deferredPrompt) {
                alert('Jika prompt install tidak muncul, gunakan menu install di browser.');
                return;
            }

            deferredPrompt.prompt();
            await deferredPrompt.userChoice.catch(() => null);
            deferredPrompt = null;
            banner?.classList.add('hidden');
        });

        dismissButton?.addEventListener('click', () => {
            localStorage.setItem(bannerDismissedKey, '1');
            banner?.classList.add('hidden');
        });
    })();
</script>
