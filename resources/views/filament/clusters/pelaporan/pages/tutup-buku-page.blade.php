<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Alert Info --}}
        <x-filament::card class="bg-blue-50 dark:bg-blue-900/20 border-l-4 border-blue-500">
            <div class="flex items-start gap-3">
                <div class="text-blue-600 dark:text-blue-400 mt-1">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
                <div class="flex-1">
                    <h3 class="font-semibold text-blue-900 dark:text-blue-100 mb-1">
                        Tentang Tutup Buku
                    </h3>
                    <p class="text-sm text-blue-800 dark:text-blue-200">
                        Tutup buku adalah proses penutupan akun-akun nominal (pendapatan dan beban) pada akhir periode akuntansi.
                        Proses ini akan memindahkan saldo laba/rugi ke akun modal dan membuat jurnal penutup otomatis.
                    </p>
                    <ul class="mt-2 text-sm text-blue-800 dark:text-blue-200 list-disc list-inside space-y-1">
                        <li>Periode yang sudah ditutup tidak dapat ditutup kembali</li>
                        <li>Pastikan semua transaksi sudah tercatat dengan benar</li>
                        <li>Jurnal penutup akan dibuat otomatis oleh sistem</li>
                    </ul>
                </div>
            </div>
        </x-filament::card>

        @if($showForm)
            {{-- Form Tutup Buku --}}
            <x-filament::card>
                <div class="space-y-4">
                    <div class="flex items-center justify-between border-b pb-4">
                        <div>
                            <h2 class="text-xl font-bold">Proses Tutup Buku</h2>
                            <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                                Pilih periode yang akan ditutup
                            </p>
                        </div>
                        <div class="text-blue-600 dark:text-blue-400">
                            <svg class="w-12 h-12" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path>
                            </svg>
                        </div>
                    </div>

                    <form wire:submit.prevent="generatePreview" class="space-y-4">
                        {{ $this->form }}

                        <div class="flex gap-3 pt-4 border-t">
                            <x-filament::button
                                type="submit"
                                icon="heroicon-o-eye"
                                size="lg"
                            >
                                Preview Tutup Buku
                            </x-filament::button>

                            <x-filament::button
                                wire:click="resetForm"
                                color="gray"
                                icon="heroicon-o-arrow-path"
                                outlined
                            >
                                Reset
                            </x-filament::button>
                        </div>
                    </form>
                </div>
            </x-filament::card>
        @endif

        @if($showPreview)
            {{-- Preview Card --}}
            <x-filament::card class="bg-gradient-to-br from-purple-50 to-blue-50 dark:from-purple-900/20 dark:to-blue-900/20">
                <div class="space-y-4">
                    <div class="flex items-center justify-between border-b border-purple-200 dark:border-purple-700 pb-4">
                        <div>
                            <h2 class="text-xl font-bold text-purple-900 dark:text-purple-100">
                                Preview Tutup Buku
                            </h2>
                            <p class="text-sm text-purple-700 dark:text-purple-300 mt-1">
                                Periode: {{ \Carbon\Carbon::createFromFormat('Y-m', $periode)->locale('id')->isoFormat('MMMM YYYY') }}
                            </p>
                        </div>
                        <x-filament::button
                            wire:click="batalPreview"
                            color="gray"
                            icon="heroicon-o-x-mark"
                            size="sm"
                            outlined
                        >
                            Batal
                        </x-filament::button>
                    </div>

                    {{-- Summary Statistics --}}
                    <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                        <div class="bg-white dark:bg-gray-800 rounded-lg p-4 shadow-sm">
                            <div class="text-xs text-gray-600 dark:text-gray-400 uppercase mb-1">Penjualan</div>
                            <div class="text-xl font-bold text-blue-600 dark:text-blue-400">
                                Rp {{ number_format($preview['total_penjualan'] ?? 0, 0, ',', '.') }}
                            </div>
                        </div>

                        <div class="bg-white dark:bg-gray-800 rounded-lg p-4 shadow-sm">
                            <div class="text-xs text-gray-600 dark:text-gray-400 uppercase mb-1">HPP</div>
                            <div class="text-xl font-bold text-orange-600 dark:text-orange-400">
                                Rp {{ number_format($preview['total_hpp'] ?? 0, 0, ',', '.') }}
                            </div>
                        </div>

                        <div class="bg-white dark:bg-gray-800 rounded-lg p-4 shadow-sm">
                            <div class="text-xs text-gray-600 dark:text-gray-400 uppercase mb-1">Laba Kotor</div>
                            <div class="text-xl font-bold {{ ($preview['laba_kotor'] ?? 0) >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                Rp {{ number_format($preview['laba_kotor'] ?? 0, 0, ',', '.') }}
                            </div>
                            <div class="text-xs text-gray-500 mt-1">
                                Margin: {{ number_format($preview['margin_laba_kotor'] ?? 0, 2) }}%
                            </div>
                        </div>

                        <div class="bg-white dark:bg-gray-800 rounded-lg p-4 shadow-sm">
                            <div class="text-xs text-gray-600 dark:text-gray-400 uppercase mb-1">Laba Bersih</div>
                            <div class="text-xl font-bold {{ ($preview['laba_bersih'] ?? 0) >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                                Rp {{ number_format($preview['laba_bersih'] ?? 0, 0, ',', '.') }}
                            </div>
                            <div class="text-xs text-gray-500 mt-1">
                                Margin: {{ number_format($preview['margin_laba_bersih'] ?? 0, 2) }}%
                            </div>
                        </div>
                    </div>

                    {{-- Detail Tabel --}}
                    <div class="bg-white dark:bg-gray-800 rounded-lg p-6 shadow-sm">
                        <h3 class="font-semibold mb-4 text-gray-900 dark:text-gray-100">Rincian Laba Rugi</h3>

                        <table class="w-full text-sm">
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                <tr class="bg-blue-50 dark:bg-blue-900/20">
                                    <td class="py-2 px-3 font-semibold" colspan="2">PENDAPATAN</td>
                                </tr>
                                <tr>
                                    <td class="py-2 px-3 pl-6">Penjualan</td>
                                    <td class="py-2 px-3 text-right font-mono">
                                        Rp {{ number_format($preview['total_penjualan'] ?? 0, 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-2 px-3 pl-6">Pendapatan Lain</td>
                                    <td class="py-2 px-3 text-right font-mono">
                                        Rp {{ number_format($preview['total_pendapatan_lain'] ?? 0, 0, ',', '.') }}
                                    </td>
                                </tr>

                                <tr class="bg-orange-50 dark:bg-orange-900/20">
                                    <td class="py-2 px-3 font-semibold" colspan="2">HARGA POKOK PENJUALAN</td>
                                </tr>
                                <tr>
                                    <td class="py-2 px-3 pl-6">HPP</td>
                                    <td class="py-2 px-3 text-right font-mono">
                                        Rp {{ number_format($preview['total_hpp'] ?? 0, 0, ',', '.') }}
                                    </td>
                                </tr>

                                <tr class="bg-green-50 dark:bg-green-900/20 font-semibold">
                                    <td class="py-2 px-3">LABA KOTOR</td>
                                    <td class="py-2 px-3 text-right font-mono text-green-700 dark:text-green-400">
                                        Rp {{ number_format($preview['laba_kotor'] ?? 0, 0, ',', '.') }}
                                    </td>
                                </tr>

                                <tr class="bg-red-50 dark:bg-red-900/20">
                                    <td class="py-2 px-3 font-semibold" colspan="2">BEBAN OPERASIONAL</td>
                                </tr>
                                <tr>
                                    <td class="py-2 px-3 pl-6">Beban Operasional</td>
                                    <td class="py-2 px-3 text-right font-mono">
                                        Rp {{ number_format($preview['total_beban_operasional'] ?? 0, 0, ',', '.') }}
                                    </td>
                                </tr>
                                <tr>
                                    <td class="py-2 px-3 pl-6">Beban Lainnya</td>
                                    <td class="py-2 px-3 text-right font-mono">
                                        Rp {{ number_format($preview['total_beban_lainnya'] ?? 0, 0, ',', '.') }}
                                    </td>
                                </tr>

                                <tr class="bg-purple-100 dark:bg-purple-900/40 font-bold text-lg">
                                    <td class="py-3 px-3">LABA BERSIH</td>
                                    <td class="py-3 px-3 text-right font-mono {{ ($preview['laba_bersih'] ?? 0) >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                                        Rp {{ number_format($preview['laba_bersih'] ?? 0, 0, ',', '.') }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    {{-- Konfirmasi --}}
                    <div class="bg-yellow-50 dark:bg-yellow-900/20 border border-yellow-200 dark:border-yellow-700 rounded-lg p-4">
                        <div class="flex items-start gap-3">
                            <div class="text-yellow-600 dark:text-yellow-400 mt-1">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                                </svg>
                            </div>
                            <div class="flex-1">
                                <h4 class="font-semibold text-yellow-900 dark:text-yellow-100 mb-1">Peringatan</h4>
                                <p class="text-sm text-yellow-800 dark:text-yellow-200">
                                    Setelah melakukan tutup buku, jurnal penutup akan dibuat otomatis dan periode ini tidak dapat ditutup kembali.
                                    Pastikan semua data sudah benar!
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex gap-3 pt-4 border-t">
                        <x-filament::button
                            wire:click="prosesTutupBuku"
                            icon="heroicon-o-lock-closed"
                            size="lg"
                            color="success"
                        >
                            Proses Tutup Buku
                        </x-filament::button>

                        <x-filament::button
                            wire:click="batalPreview"
                            color="gray"
                            outlined
                        >
                            Batal
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::card>
        @endif

        {{-- Riwayat Tutup Buku --}}
        <x-filament::card>
            <div class="mb-4">
                <h2 class="text-xl font-bold">Riwayat Tutup Buku</h2>
                <p class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                    Daftar periode yang sudah ditutup
                </p>
            </div>

            {{ $this->table }}
        </x-filament::card>
    </div>
</x-filament-panels::page>
