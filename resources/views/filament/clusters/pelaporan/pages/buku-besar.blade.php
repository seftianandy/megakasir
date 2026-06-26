<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Form Filter --}}
        <x-filament::card>
            <form wire:submit.prevent="generate" class="space-y-4">
                {{ $this->form }}

                <div class="flex gap-3">
                    <x-filament::button type="submit" icon="heroicon-o-magnifying-glass">
                        Tampilkan Buku Besar
                    </x-filament::button>

                    @if(count($rows))
                        <x-filament::button
                            wire:click="resetForm"
                            color="gray"
                            icon="heroicon-o-arrow-path"
                        >
                            Reset
                        </x-filament::button>
                    @endif
                </div>
            </form>
        </x-filament::card>

        @if(count($rows))
            {{-- Info Akun Card --}}
            <x-filament::card>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg">
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">Kode Akun</div>
                        <div class="text-lg font-bold text-blue-700 dark:text-blue-400">
                            {{ $selectedAkun->kode }}
                        </div>
                    </div>

                    <div class="p-4 bg-purple-50 dark:bg-purple-900/20 rounded-lg">
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">Nama Akun</div>
                        <div class="text-lg font-bold text-purple-700 dark:text-purple-400">
                            {{ $selectedAkun->nama }}
                        </div>
                    </div>

                    <div class="p-4 bg-green-50 dark:bg-green-900/20 rounded-lg">
                        <div class="text-sm text-gray-600 dark:text-gray-400 mb-1">Tipe Akun</div>
                        <div class="text-lg font-bold text-green-700 dark:text-green-400">
                            {{ ucfirst($selectedAkun->tipe) }}
                        </div>
                    </div>
                </div>
            </x-filament::card>

            {{-- Summary Statistics --}}
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <x-filament::card class="bg-gradient-to-br from-blue-50 to-blue-100 dark:from-blue-900/30 dark:to-blue-800/30">
                    <div class="space-y-1">
                        <div class="text-xs text-gray-600 dark:text-gray-400 uppercase">Saldo Awal</div>
                        <div class="text-2xl font-bold text-blue-700 dark:text-blue-400">
                            Rp {{ number_format($summary['saldo_awal'], 0, ',', '.') }}
                        </div>
                    </div>
                </x-filament::card>

                <x-filament::card class="bg-gradient-to-br from-green-50 to-green-100 dark:from-green-900/30 dark:to-green-800/30">
                    <div class="space-y-1">
                        <div class="text-xs text-gray-600 dark:text-gray-400 uppercase">Total Debit</div>
                        <div class="text-2xl font-bold text-green-700 dark:text-green-400">
                            Rp {{ number_format($summary['total_debit'], 0, ',', '.') }}
                        </div>
                    </div>
                </x-filament::card>

                <x-filament::card class="bg-gradient-to-br from-red-50 to-red-100 dark:from-red-900/30 dark:to-red-800/30">
                    <div class="space-y-1">
                        <div class="text-xs text-gray-600 dark:text-gray-400 uppercase">Total Kredit</div>
                        <div class="text-2xl font-bold text-red-700 dark:text-red-400">
                            Rp {{ number_format($summary['total_kredit'], 0, ',', '.') }}
                        </div>
                    </div>
                </x-filament::card>

                <x-filament::card class="bg-gradient-to-br from-purple-50 to-purple-100 dark:from-purple-900/30 dark:to-purple-800/30">
                    <div class="space-y-1">
                        <div class="text-xs text-gray-600 dark:text-gray-400 uppercase">Saldo Akhir</div>
                        <div class="text-2xl font-bold text-purple-700 dark:text-purple-400">
                            Rp {{ number_format($summary['saldo_akhir'], 0, ',', '.') }}
                        </div>
                    </div>
                </x-filament::card>
            </div>

            {{-- Export Actions --}}
            <x-filament::card>
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-semibold">
                            Detail Transaksi
                        </h3>
                        <p class="text-sm text-gray-600 dark:text-gray-400">
                            Periode: {{ \Carbon\Carbon::parse($tanggal_awal)->format('d M Y') }}
                            s/d {{ \Carbon\Carbon::parse($tanggal_akhir)->format('d M Y') }}
                            ({{ count($rows) }} transaksi)
                        </p>
                    </div>

                    <div class="flex gap-2">
                        <x-filament::button
                            wire:click="downloadExcel"
                            color="gray"
                            icon="heroicon-o-arrow-down-tray"
                            size="sm"
                        >
                            Download Laporan
                        </x-filament::button>

                        <x-filament::button
                            wire:click="downloadPdf"
                            color="danger"
                            icon="heroicon-o-arrow-down-tray"
                            size="sm"
                        >
                            Export PDF
                        </x-filament::button>
                    </div>
                </div>
            </x-filament::card>

            {{-- Table Data --}}
            <x-filament::card class="overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-800 border-b-2 border-gray-200 dark:border-gray-700">
                                <th class="text-left p-3 font-semibold text-gray-700 dark:text-gray-300">
                                    Tanggal
                                </th>
                                <th class="text-left p-3 font-semibold text-gray-700 dark:text-gray-300">
                                    Keterangan
                                </th>
                                <th class="text-right p-3 font-semibold text-gray-700 dark:text-gray-300">
                                    Debit (Rp)
                                </th>
                                <th class="text-right p-3 font-semibold text-gray-700 dark:text-gray-300">
                                    Kredit (Rp)
                                </th>
                                <th class="text-right p-3 font-semibold text-gray-700 dark:text-gray-300">
                                    Saldo (Rp)
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            {{-- Saldo Awal (carry-over periode sebelumnya) --}}
                            <tr class="border-b border-gray-200 dark:border-gray-700 bg-blue-50/50 dark:bg-blue-900/10">
                                <td class="p-3 text-gray-500 dark:text-gray-400 italic" colspan="2">
                                    Saldo Awal
                                </td>
                                <td class="p-3 text-right text-gray-400">-</td>
                                <td class="p-3 text-right text-gray-400">-</td>
                                <td class="p-3 text-right font-mono">
                                    <span class="font-bold text-gray-900 dark:text-gray-100">
                                        {{ number_format($summary['saldo_awal'], 0, ',', '.') }}
                                    </span>
                                </td>
                            </tr>
                            @foreach ($rows as $index => $row)
                                <tr class="border-b border-gray-200 dark:border-gray-700 hover:bg-gray-50 dark:hover:bg-gray-800/50 transition-colors">
                                    <td class="p-3 text-gray-700 dark:text-gray-300">
                                        {{ \Carbon\Carbon::parse($row['tanggal'])->format('d/m/Y') }}
                                    </td>
                                    <td class="p-3 text-gray-700 dark:text-gray-300">
                                        {{ $row['keterangan'] }}
                                    </td>
                                    <td class="p-3 text-right font-mono">
                                        @if($row['debit'] > 0)
                                            <span class="text-green-600 dark:text-green-400 font-semibold">
                                                {{ number_format($row['debit'], 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="p-3 text-right font-mono">
                                        @if($row['kredit'] > 0)
                                            <span class="text-red-600 dark:text-red-400 font-semibold">
                                                {{ number_format($row['kredit'], 0, ',', '.') }}
                                            </span>
                                        @else
                                            <span class="text-gray-400">-</span>
                                        @endif
                                    </td>
                                    <td class="p-3 text-right font-mono">
                                        <span class="font-bold text-gray-900 dark:text-gray-100">
                                            {{ number_format($row['saldo'], 0, ',', '.') }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-100 dark:bg-gray-800">
                            <tr class="border-t-2 border-gray-300 dark:border-gray-600">
                                <td colspan="2" class="p-3 text-right font-bold text-gray-900 dark:text-gray-100">
                                    TOTAL:
                                </td>
                                <td class="p-3 text-right font-bold text-green-700 dark:text-green-400 font-mono">
                                    {{ number_format($summary['total_debit'], 0, ',', '.') }}
                                </td>
                                <td class="p-3 text-right font-bold text-red-700 dark:text-red-400 font-mono">
                                    {{ number_format($summary['total_kredit'], 0, ',', '.') }}
                                </td>
                                <td class="p-3 text-right font-bold text-purple-700 dark:text-purple-400 font-mono">
                                    {{ number_format($summary['saldo_akhir'], 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </x-filament::card>
        @endif

        @if(!count($rows) && $akun_id)
            <x-filament::card>
                <div class="text-center py-12">
                    <div class="text-gray-400 dark:text-gray-600 mb-4">
                        <svg class="w-16 h-16 mx-auto" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                        </svg>
                    </div>
                    <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        Tidak Ada Data Transaksi
                    </h3>
                    <p class="text-gray-500 dark:text-gray-400">
                        Tidak ada transaksi untuk akun yang dipilih pada periode tersebut.
                    </p>
                </div>
            </x-filament::card>
        @endif
    </div>
</x-filament-panels::page>
