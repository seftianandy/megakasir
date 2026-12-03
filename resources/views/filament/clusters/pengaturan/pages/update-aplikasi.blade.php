<x-filament-panels::page>
    <div class="space-y-6">

        {{-- Version Info Card --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            {{-- Current Version --}}
            <div class="p-6 bg-white rounded-xl shadow-sm border dark:bg-gray-900 dark:border-gray-800">
                <div class="flex items-center gap-3 mb-4">
                    <div class="p-2 bg-blue-100 rounded-lg dark:bg-blue-900/20">
                        <svg class="w-6 h-6 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Versi Saat Ini</h3>
                </div>
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500 dark:text-gray-400">Version:</span>
                        <span
                            class="text-sm font-mono font-semibold text-gray-900 dark:text-white">{{ $currentVersion }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-gray-500 dark:text-gray-400">OS:</span>
                        <span class="text-sm text-gray-700 dark:text-gray-300">{{ $osName }}</span>
                    </div>
                </div>
            </div>

            {{-- Latest Version --}}
            <div class="p-6 bg-white rounded-xl shadow-sm border dark:bg-gray-900 dark:border-gray-800">
                <div class="flex items-center gap-3 mb-4">
                    <div
                        class="p-2 rounded-lg {{ $hasUpdate ? 'bg-yellow-100 dark:bg-yellow-900/20' : 'bg-green-100 dark:bg-green-900/20' }}">
                        @if ($hasUpdate)
                            <svg class="w-6 h-6 text-yellow-600 dark:text-yellow-400" fill="none"
                                stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z">
                                </path>
                            </svg>
                        @else
                            <svg class="w-6 h-6 text-green-600 dark:text-green-400" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                        @endif
                    </div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white">Versi Terbaru</h3>
                </div>

                @if ($latestVersion)
                    {{-- Show version info --}}
                    <div class="space-y-2">
                        <!-- existing code -->
                    </div>
                @elseif($latestVersion === null)
                    {{-- Failed to fetch from GitHub --}}
                    <div class="space-y-2">
                        <div
                            class="flex items-center gap-2 text-sm text-red-600 dark:text-red-400 bg-red-50 dark:bg-red-900/10 p-3 rounded-lg">
                            <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <div>
                                <p class="font-medium">Gagal mengecek update</p>
                                <p class="text-xs mt-1">Tidak dapat terhubung ke Service Center atau Service Center
                                    sedang ditutup. Periksa koneksi internet atau hubungi developer.</p>
                            </div>
                        </div>
                        <button wire:click="checkForUpdates"
                            class="text-sm text-blue-600 hover:text-blue-700 dark:text-blue-400">
                            Coba lagi
                        </button>
                    </div>
                @else
                    {{-- Still loading --}}
                    <div class="flex items-center gap-2 text-sm text-gray-500 dark:text-gray-400">
                        <svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15">
                            </path>
                        </svg>
                        <span>Checking for updates...</span>
                    </div>
                @endif
            </div>
        </div>

        {{-- Update Actions --}}
        <div class="p-6 bg-white rounded-xl shadow-sm border dark:bg-gray-900 dark:border-gray-800">
            <div class="flex items-start justify-between mb-4">
                <div>
                    <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2">Update Aplikasi</h3>
                    <p class="text-sm text-gray-600 dark:text-gray-400">
                        Versi aplikasi terbaru atau perbaikan bug akan diperbarui otomatis.
                        Pastikan Anda sudah melakukan backup data sebelum melakukan update.
                    </p>
                </div>
            </div>

            <div class="flex flex-wrap gap-3 mb-6">
                <x-filament::button wire:click="checkForUpdates" color="gray" icon="heroicon-o-arrow-path"
                    :disabled="$isUpdating">
                    Cek Update
                </x-filament::button>

                @if ($hasUpdate)
                    <x-filament::button wire:click="runUpdate" color="warning" icon="heroicon-o-arrow-down-tray"
                        :disabled="$isUpdating">
                        {{ $isUpdating ? 'Updating...' : 'Update Sekarang' }}
                    </x-filament::button>
                @endif
            </div>

            {{-- Countdown Reload setelah update berhasil --}}
            <div
                x-data="{
                    show: false,
                    countdown: 10,
                    timer: null,
                    start() {
                        this.show = true;
                        this.countdown = 10;
                        this.timer = setInterval(() => {
                            this.countdown--;
                            if (this.countdown <= 0) {
                                clearInterval(this.timer);
                                window.location.reload();
                            }
                        }, 1000);
                    }
                }"
                x-on:update-completed.window="start()"
                x-show="show"
                x-cloak
                class="mt-4 p-4 bg-green-50 border border-green-200 rounded-lg dark:bg-green-900/10 dark:border-green-800" style="margin-top: 2rem;">
                <div class="flex items-center gap-3">
                    <div class="relative w-12 h-12 flex-shrink-0">
                        <svg class="w-12 h-12 -rotate-90" viewBox="0 0 48 48">
                            <circle cx="24" cy="24" r="20" fill="none" stroke="#d1fae5" stroke-width="4"/>
                            <circle
                                cx="24" cy="24" r="20" fill="none"
                                stroke="#10b981" stroke-width="4"
                                stroke-dasharray="125.66"
                                :stroke-dashoffset="125.66 - (125.66 * countdown / 10)"
                                style="transition: stroke-dashoffset 1s linear;"
                            />
                        </svg>
                        <span class="absolute inset-0 flex items-center justify-center text-sm font-bold text-green-700 dark:text-green-400" x-text="countdown"></span>
                    </div>
                    <div>
                        <p class="text-sm font-semibold text-green-800 dark:text-green-200">Update Berhasil!</p>
                        <p class="text-xs text-green-600 dark:text-green-400">
                            Halaman akan di-reload dalam <span class="font-bold" x-text="countdown"></span> detik untuk menerapkan perubahan...
                        </p>
                    </div>
                </div>
            </div>

            {{-- Update Log --}}
            @if (!empty($updateLog))
                <div class="mt-6">
                    <h4 class="text-sm font-semibold text-gray-900 dark:text-white mb-2">Update Log</h4>
                    <div class="p-4 text-xs font-mono rounded-lg overflow-auto max-h-96 border
                        bg-gray-100 text-gray-800 border-gray-300
                        dark:bg-gray-900 dark:text-gray-100 dark:border-gray-700"
                        x-data="{ log: @entangle('updateLog') }" x-init="$watch('log', value => $el.scrollTop = $el.scrollHeight)">
                        <pre class="whitespace-pre-wrap">{{ $updateLog }}</pre>
                    </div>
                </div>
            @endif
        </div>

        {{-- Changelog from GitHub --}}
        @if ($hasUpdate && $latestVersion && !empty($latestVersion['body']))
            <div class="p-6 bg-blue-50 rounded-xl border border-blue-200 dark:bg-blue-900/10 dark:border-blue-800">
                <div class="flex items-center gap-2 mb-3">
                    <svg class="w-5 h-5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <h3 class="text-lg font-semibold text-blue-900 dark:text-blue-100">
                        What's New in {{ $latestVersion['version'] }}
                    </h3>
                </div>
                <div class="prose prose-sm prose-blue dark:prose-invert max-w-none">
                    {!! \Illuminate\Support\Str::markdown($latestVersion['body']) !!}
                </div>
            </div>
        @endif

        {{-- Release History --}}
        <div class="p-6 bg-white rounded-xl shadow-sm border dark:bg-gray-900 dark:border-gray-800">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Riwayat Rilis</h3>
            <div class="space-y-6">

                {{-- Version 3.2.2 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">

                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v3.2.2
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">3 Desember 2026</span>
                    </div>

                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">
                        Update Aplikasi 3.2.2
                    </h4>

                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">

                        {{-- Infrastruktur --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Kompatibilitas Docker &amp; Podman:</strong> Penyesuaian <em>Dockerfile</em> dan <em>docker-compose.yml</em> agar build dan deployment berjalan lebih stabil di Docker maupun Podman, termasuk penggunaan nama image <em>fully-qualified</em>, dukungan volume <code>:z</code> untuk SELinux, serta queue worker dan scheduler yang memakai image aplikasi yang sama.
                            </span>
                        </li>

                        {{-- Bug Fix --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-amber-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-7-4a1 1 0 10-2 0v4a1 1 0 102 0V6zm-1 8a1.25 1.25 0 100-2.5A1.25 1.25 0 0010 14z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Bug Fix Nomor Nota Otomatis:</strong> Perbaikan pembuatan nomor nota pada Stok Masuk dan Nota Pembelian agar tidak memakai ulang nomor milik nota yang sudah dihapus (<em>soft delete</em>). Mekanisme retry saat terjadi bentrok penyimpanan juga ditingkatkan sehingga penyimpanan dari beberapa device lebih andal.
                            </span>
                        </li>

                    </ul>
                </div>

                {{-- Version 3.2.1 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">

                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v3.2.1
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">13 Juli 2026</span>
                    </div>

                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">
                        Update Aplikasi 3.2.1
                    </h4>

                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">

                        {{-- Bug Fix --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-amber-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-7-4a1 1 0 10-2 0v4a1 1 0 102 0V6zm-1 8a1.25 1.25 0 100-2.5A1.25 1.25 0 0010 14z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Bug Fix Race Condition - Tambah Stok Masuk:</strong> Perbaikan mekanisme penyimpanan data untuk mencegah terjadinya race condition saat proses penambahan stok dilakukan secara bersamaan, sehingga data stok tetap konsisten dan akurat.
                            </span>
                        </li>

                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-amber-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-7-4a1 1 0 10-2 0v4a1 1 0 102 0V6zm-1 8a1.25 1.25 0 100-2.5A1.25 1.25 0 0010 14z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Bug Fix Race Condition - Stok Opname:</strong> Perbaikan proses stok opname untuk mencegah konflik data ketika terjadi akses atau penyimpanan secara bersamaan, sehingga hasil penyesuaian stok menjadi lebih stabil dan sesuai dengan kondisi sebenarnya.
                            </span>
                        </li>

                    </ul>
                </div>

                {{-- Version 3.2.0 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">

                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v3.2.0
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">12 Juli 2026</span>
                    </div>

                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">
                        Update Aplikasi 3.2.0
                    </h4>

                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">

                        {{-- Fitur Baru --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Normalisasi Stok Produk:</strong> Penambahan fitur untuk mendeteksi dan memperbaiki stok produk yang tidak normal akibat data transaksi pada sistem versi sebelumnya. Proses normalisasi dapat dilakukan langsung melalui aplikasi tanpa perlu melakukan perubahan data secara manual pada database.
                            </span>
                        </li>

                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Analisa Selisih Stok:</strong> Sistem kini menampilkan analisa lengkap penyebab selisih stok beserta rincian perhitungan sehingga pengguna dapat mengetahui sumber permasalahan tanpa harus membuka kode aplikasi atau mengakses database secara langsung.
                            </span>
                        </li>

                        {{-- Bug Fix --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-amber-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-7-4a1 1 0 10-2 0v4a1 1 0 102 0V6zm-1 8a1.25 1.25 0 100-2.5A1.25 1.25 0 0010 14z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Bug Fix Stok Produk:</strong> Perbaikan proses perhitungan stok yang sebelumnya dapat menghasilkan selisih akibat mekanisme <em>soft delete</em> pada sistem lama. Perhitungan stok kini lebih akurat dan konsisten pada seluruh transaksi.
                            </span>
                        </li>

                    </ul>
                </div>

                {{-- Version 3.1.5 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">

                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v3.1.5
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">1 Juli 2026</span>
                    </div>

                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">
                        Update Aplikasi 3.1.5
                    </h4>

                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">

                        {{-- Produk --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Cetak Label Produk:</strong> Tata letak hasil cetak label diperbarui menjadi <strong>4 kolom</strong> dalam satu halaman sehingga lebih efisien dan menghemat penggunaan kertas.
                            </span>
                        </li>

                        {{-- Display Pelanggan --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Display Pelanggan:</strong> Penambahan halaman display khusus pelanggan yang dapat ditampilkan pada monitor kedua untuk menampilkan daftar produk, jumlah belanja, total pembayaran, dan informasi transaksi secara real-time selama proses kasir berlangsung.
                            </span>
                        </li>

                        {{-- Iklan --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Fitur Iklan:</strong> Penambahan sistem iklan pada display pelanggan yang mendukung penayangan gambar maupun video saat tidak ada transaksi berlangsung.
                            </span>
                        </li>

                    </ul>
                </div>

                {{-- Version 3.0.4 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">

                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v3.0.4
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">1 Juli 2026</span>
                    </div>

                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">
                        Update Aplikasi 3.0.4
                    </h4>

                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">

                        {{-- Bug Fix --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-amber-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-7-4a1 1 0 10-2 0v4a1 1 0 102 0V6zm-1 8a1.25 1.25 0 100-2.5A1.25 1.25 0 0010 14z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Bug Fix Kasir V2:</strong> Perbaikan input Qty pada keranjang belanja.
                            </span>
                        </li>

                    </ul>
                </div>

                {{-- Version 3.0.3 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">

                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v3.0.3
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">1 Juli 2026</span>
                    </div>

                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">
                        Update Aplikasi 3.0.3
                    </h4>

                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">

                        {{-- Bug Fix --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-amber-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-7-4a1 1 0 10-2 0v4a1 1 0 102 0V6zm-1 8a1.25 1.25 0 100-2.5A1.25 1.25 0 0010 14z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Bug Fix Transaksi:</strong> Perbaikan proses transaksi dengan tanggal transaksi sebelum hari ini.
                            </span>
                        </li>

                    </ul>
                </div>

                {{-- Version 3.0.2 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">

                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v3.0.2
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">30 Juni 2026</span>
                    </div>

                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">
                        Update Aplikasi 3.0.2
                    </h4>

                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">

                        {{-- Produk --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Update Harga Produk:</strong> Penambahan fitur untuk memperbarui harga jual produk langsung dari halaman <strong>Tambah Stok Masuk</strong> tanpa perlu membuka menu <strong>Edit Produk</strong>.
                            </span>
                        </li>

                        {{-- Bug Fix --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-amber-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-7-4a1 1 0 10-2 0v4a1 1 0 102 0V6zm-1 8a1.25 1.25 0 100-2.5A1.25 1.25 0 0010 14z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Bug Fix Stok Keluar:</strong> Perbaikan proses pengurangan stok agar lebih akurat dan sesuai dengan data batch stok masuk.
                            </span>
                        </li>

                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-amber-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-7-4a1 1 0 10-2 0v4a1 1 0 102 0V6zm-1 8a1.25 1.25 0 100-2.5A1.25 1.25 0 0010 14z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Bug Fix Format Rupiah:</strong> Perbaikan input nominal berformat Rupiah pada halaman produk agar proses input dan penyimpanan data menjadi lebih stabil.
                            </span>
                        </li>

                    </ul>
                </div>

                {{-- Version 3.0.0 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">

                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v3.0.0
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">26 Juni 2026</span>
                    </div>

                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">
                        Update Aplikasi 3.0.0
                    </h4>

                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">

                        {{-- Mutasi Stok --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Mutasi Stok Masuk:</strong> Penambahan input nomor nota, tanggal kadaluarsa produk, status progres order stok, analisa stok & penjualan, serta mendukung banyak produk dalam satu nota pembelian.
                            </span>
                        </li>

                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Mutasi Stok Keluar:</strong> Disesuaikan dengan sistem batch stok masuk dan terintegrasi dengan laporan produk kadaluarsa.
                            </span>
                        </li>

                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Mutasi Stok Opname:</strong> Penyesuaian proses stok opname agar mengikuti data batch pada mutasi stok masuk.
                            </span>
                        </li>

                        {{-- Pelaporan --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Analisa Produk:</strong> Penambahan laporan produk <u>terlaris</u>, <u>jarang terjual</u>, dan <u>tidak laku</u> sebagai referensi pemetaan order stok.
                            </span>
                        </li>

                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Laporan Produk Kadaluarsa:</strong> Penambahan laporan produk yang mendekati maupun telah kadaluarsa dan terhubung dengan mutasi stok keluar.
                            </span>
                        </li>

                        {{-- Produk --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Cetak Label Produk:</strong> Penambahan fitur cetak label harga untuk pemasangan pada etalase toko.
                            </span>
                        </li>

                        {{-- Pengaturan --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Pengaturan:</strong> Penambahan tema kasir, manajemen user, serta halaman kasir tema V2 yang dilengkapi shortcut keyboard.
                            </span>
                        </li>

                        {{-- Bug Fix --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-amber-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-7-4a1 1 0 10-2 0v4a1 1 0 102 0V6zm-1 8a1.25 1.25 0 100-2.5A1.25 1.25 0 0010 14z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>
                                <strong>Perbaikan Sistem:</strong> Penyesuaian pembayaran kasbon, perbaikan saldo kasbon pelanggan, laporan keuangan, laporan neraca, buku besar, fitur backup & restore, serta proses update aplikasi.
                            </span>
                        </li>

                    </ul>
                </div>

                {{-- Version 2.5.8 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">
                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v2.5.9
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">12 Juni 2026</span>
                    </div>
                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">Update Aplikasi 2.5.9</h4>
                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Tanggal Transaksi Kasir:</strong> Penambahan input tanggal transaksi pada kasir. Ini berguna bila ingin memasukkan transaksi dengan tanggal tertentu.</span>
                        </li>

                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Cetak Label Produk:</strong> Penambahan fitur cetak label produk yang akan digunakan untuk displai pada etalase toko.</span>
                        </li>

                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Analisa Produk:</strong> Penambahan fitur pada pelaporan - analisa produk (dulu produk terlaris) berupa produk <u>produk jarang terjual</u> dan <u>produk tidak laku</u>.</span>
                        </li>
                    </ul>
                </div>

                {{-- Version 2.5.8 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">
                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v2.5.8
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">10 Juni 2026</span>
                    </div>
                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">Update Aplikasi 2.5.8</h4>
                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Pembaruan Sistem Update:</strong> Penyesuaian dari SPA ke non SPA.</span>
                        </li>

                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Data Storage:</strong> Penyesuaian local storage.</span>
                        </li>
                    </ul>
                </div>

                {{-- Version 2.5.7 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">
                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v2.5.7
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">8 Juni 2026</span>
                    </div>
                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">Update Aplikasi 2.5.7</h4>
                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Pembaruan Sistem Update:</strong> Bug Fix Updated.</span>
                        </li>
                    </ul>
                </div>

                {{-- Version 2.5.6 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">
                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v2.5.6
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">26 Mei 2026</span>
                    </div>
                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">Update Aplikasi 2.5.6</h4>
                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>PWA Installable:</strong> Aplikasi kasir kini bisa diinstall sebagai PWA langsung dari browser di device kasir.</span>
                        </li>

                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Logo Toko di Struk:</strong> Nota/struk lokal dan Print Agent sudah mendukung cetak logo toko dari file PNG dengan render ESC/POS yang benar.</span>
                        </li>

                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Peningkatan Stabilitas Print:</strong> Jalur print logo dan test print diperbaiki agar fallback ke text-only bila logo tidak tersedia.</span>
                        </li>
                    </ul>
                </div>

                {{-- Version 2.5.5 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">
                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v2.5.5
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">25 Mei 2026</span>
                    </div>
                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">Update Aplikasi 2.5.5</h4>
                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">
                        {{-- Fitur Update --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Pembaruan Sistem Update:</strong> Optimasi penanganan timeout error pada proses update serta otomatisasi deteksi versi langsung dari Git tag</span>
                        </li>

                        {{-- Panduan Penggunaan --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Panduan Penggunaan:</strong> Penambahan halaman Panduan Penggunaan sistem yang terintegrasi bagi pengguna</span>
                        </li>

                        {{-- Printer --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Printer:</strong> Penambahan halaman Terminal Print dan beberapa penyesuaian print agent.</span>
                        </li>

                        {{-- Pengaturan mode kasir --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Pengaturan Mode Kasir:</strong> Penambahan opsi untuk mengatur mode kasir sesuai kebutuhan.</span>
                        </li>

                        {{-- Perbaikan Bug --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Perbaikan Bug:</strong> Optimalisasi kestabilan aplikasi dan perbaikan beberapa bug minor untuk operasional yang lebih lancar</span>
                        </li>
                    </ul>
                </div>

                {{-- Version 2.5.0 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">
                    {{-- <div class="absolute -left-2 top-0 w-4 h-4 rounded-full bg-blue-500 border-4 border-white dark:border-gray-900"></div> --}}
                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v2.5.0
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">9 April 2026</span>
                    </div>
                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">Update Aplikasi 2.5.0</h4>
                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">
                        {{-- Bluetooth --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Bluetooth:</strong> Perbaikan cetak struk via bluetooth</span>
                        </li>

                        {{-- Backup & Restore --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor"
                                viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Backup & Restore:</strong> Fasilitas backup data secara berkala dan restore
                                data dari backup yang tersedia</span>
                        </li>

                        {{-- Print Agent --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Fitur Print Agent (New):</strong> Print struk local menggunakan print agent.
                                Dipergunakan untuk mencetak struk dengan kondisi aplikasi berada di lokasi yang berbeda
                                (hosting).</span>
                        </li>

                    </ul>
                </div>
                {{-- Version 2.0.0 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">
                    {{-- <div class="absolute -left-2 top-0 w-4 h-4 rounded-full bg-blue-500 border-4 border-white dark:border-gray-900"></div> --}}
                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v2.0.0
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">20 Februari 2026</span>
                    </div>
                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">Update Aplikasi 2.0.0</h4>
                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">
                        {{-- Transaksi --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor"
                                viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Fitur Transaksi:</strong> Penjualan tunai, kasbon & cicilan, diskon item &
                                transaksi, pajak & pembulatan, serta multi metode pembayaran</span>
                        </li>

                        {{-- Stok & FIFO --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor"
                                viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Manajemen Stok & FIFO:</strong> Stok masuk (pembelian), FIFO otomatis &
                                manual, stok keluar non-transaksi, stok opname, dan mutasi stok lengkap</span>
                        </li>

                        {{-- Pelaporan --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor"
                                viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Pelaporan Lengkap:</strong> Laporan penjualan berkala, stok tersedia, mutasi
                                stok, HPP FIFO & laba kotor, serta dasar laporan neraca & arus kas</span>
                        </li>

                        {{-- Bluetooth --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor"
                                viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Bluetooth:</strong> Cetak struk via bluetooth</span>
                        </li>

                        {{-- Dashboard --}}
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span><strong>Dashboard Interaktif:</strong> Ringkasan penjualan, laba kotor berbasis FIFO,
                                nilai persediaan, serta grafik tren penjualan & pengeluaran</span>
                        </li>

                    </ul>
                </div>
                {{-- Version 1.2.0 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">
                    {{-- <div class="absolute -left-2 top-0 w-4 h-4 rounded-full bg-blue-500 border-4 border-white dark:border-gray-900"></div> --}}
                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v1.2.0
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">13 Juni 2025</span>
                    </div>
                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">Update Aplikasi 1.2.0</h4>
                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor"
                                viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>Penambahan modul <strong>Log Perubahan Harga</strong> untuk melacak perubahan harga
                                produk</span>
                        </li>
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor"
                                viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>Penambahan fitur edit pada mutasi stok masuk dan keluar yang terhubung dengan
                                pengeluaran</span>
                        </li>
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-blue-500 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M11.3 1.046A1 1 0 0112 2v5h4a1 1 0 01.82 1.573l-7 10A1 1 0 018 18v-5H4a1 1 0 01-.82-1.573l7-10a1 1 0 011.12-.38z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>Perbaikan widget stok produk yang memperhitungkan produk dengan kategori jasa</span>
                        </li>
                    </ul>
                </div>

                {{-- Version 1.1.0 --}}
                <div
                    class="relative pl-6 pb-6 border-l-2 border-gray-200 dark:border-gray-700 last:border-l-0 last:pb-0">
                    {{-- <div class="absolute -left-2 top-0 w-4 h-4 rounded-full bg-gray-400 border-4 border-white dark:border-gray-900"></div> --}}
                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v1.1.0
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">8 Juni 2025</span>
                    </div>
                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">Update Aplikasi 1.1.0</h4>
                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-green-500 flex-shrink-0" fill="currentColor"
                                viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z"
                                    clip-rule="evenodd"></path>
                            </svg>
                            <span>Instalasi layanan API untuk client-side Kasir App</span>
                        </li>
                    </ul>
                </div>

                {{-- Version 1.0.0 --}}
                <div class="relative pl-6">
                    {{-- <div class="absolute -left-2 top-0 w-4 h-4 rounded-full bg-gray-300 border-4 border-white dark:border-gray-900"></div> --}}
                    <div class="mb-2">
                        <span
                            class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold bg-gray-100 text-gray-700 rounded dark:bg-gray-800 dark:text-gray-400">
                            v1.0.0
                        </span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 ml-2">1 Juni 2025</span>
                    </div>
                    <h4 class="text-base font-semibold text-gray-900 dark:text-white mb-2">Rilis Awal</h4>
                    <ul class="space-y-2 text-sm text-gray-600 dark:text-gray-400">
                        <li class="flex gap-2">
                            <svg class="w-5 h-5 text-purple-500 flex-shrink-0" fill="currentColor"
                                viewBox="0 0 20 20">
                                <path
                                    d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z">
                                </path>
                            </svg>
                            <span>Aplikasi kasir versi 1.0.0 dirilis dengan fitur dasar untuk transaksi penjualan,
                                manajemen produk, dan laporan penjualan</span>
                        </li>
                    </ul>
                </div>
            </div>
        </div>

    </div>

    @push('scripts')
        <script>
            document.addEventListener('livewire:initialized', () => {
                // Auto-scroll log ke bawah saat ada update
                Livewire.on('log-updated', () => {
                    const logElement = document.querySelector('.overflow-auto.max-h-96');
                    if (logElement) {
                        logElement.scrollTop = logElement.scrollHeight;
                    }
                });
            });
        </script>
    @endpush
</x-filament-panels::page>
