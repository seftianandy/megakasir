<div class="space-y-4 p-4">
    {{-- Header Info --}}
    <div class="grid grid-cols-2 gap-4 pb-4 border-b">
        <div>
            <div class="text-sm text-gray-600 dark:text-gray-400">Periode</div>
            <div class="font-bold text-lg">{{ $record->nama_periode }}</div>
        </div>
        <div>
            <div class="text-sm text-gray-600 dark:text-gray-400">Tanggal</div>
            <div class="font-semibold">
                {{ \Carbon\Carbon::parse($record->tanggal_awal)->format('d/m/Y') }} -
                {{ \Carbon\Carbon::parse($record->tanggal_akhir)->format('d/m/Y') }}
            </div>
        </div>
        <div>
            <div class="text-sm text-gray-600 dark:text-gray-400">Status</div>
            <div>
                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-semibold
                    {{ $record->status === 'final' ? 'bg-green-100 text-green-800' : 'bg-yellow-100 text-yellow-800' }}">
                    {{ strtoupper($record->status) }}
                </span>
            </div>
        </div>
        <div>
            <div class="text-sm text-gray-600 dark:text-gray-400">Dibuat Oleh</div>
            <div class="font-semibold">{{ $record->user->name ?? '-' }}</div>
            <div class="text-xs text-gray-500">{{ $record->created_at->format('d/m/Y H:i') }}</div>
        </div>
        <div class="col-span-2">
            <div class="text-sm text-gray-600 dark:text-gray-400">Metode Jurnal Penutup</div>
            <div class="font-semibold">{{ $record->nama_metode }}</div>
        </div>
    </div>

    {{-- Summary Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
        <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-3">
            <div class="text-xs text-gray-600 dark:text-gray-400 uppercase">Penjualan</div>
            <div class="text-lg font-bold text-blue-600 dark:text-blue-400">
                Rp {{ number_format($record->total_penjualan, 0, ',', '.') }}
            </div>
        </div>

        <div class="bg-orange-50 dark:bg-orange-900/20 rounded-lg p-3">
            <div class="text-xs text-gray-600 dark:text-gray-400 uppercase">HPP</div>
            <div class="text-lg font-bold text-orange-600 dark:text-orange-400">
                Rp {{ number_format($record->total_hpp, 0, ',', '.') }}
            </div>
        </div>

        <div class="bg-green-50 dark:bg-green-900/20 rounded-lg p-3">
            <div class="text-xs text-gray-600 dark:text-gray-400 uppercase">Laba Kotor</div>
            <div class="text-lg font-bold text-green-600 dark:text-green-400">
                Rp {{ number_format($record->laba_kotor, 0, ',', '.') }}
            </div>
            <div class="text-xs text-gray-500">{{ number_format($record->margin_laba_kotor, 2) }}%</div>
        </div>

        <div class="bg-purple-50 dark:bg-purple-900/20 rounded-lg p-3">
            <div class="text-xs text-gray-600 dark:text-gray-400 uppercase">Laba Bersih</div>
            <div class="text-lg font-bold {{ $record->laba_bersih >= 0 ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                Rp {{ number_format($record->laba_bersih, 0, ',', '.') }}
            </div>
            <div class="text-xs text-gray-500">{{ number_format($record->margin_laba_bersih, 2) }}%</div>
        </div>
    </div>

    {{-- Detail Table --}}
    <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
        <h3 class="font-semibold mb-3">Rincian Laba Rugi</h3>

        <table class="w-full text-sm">
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                <tr class="bg-blue-100 dark:bg-blue-900/40">
                    <td class="py-2 px-3 font-semibold" colspan="2">PENDAPATAN</td>
                </tr>
                <tr>
                    <td class="py-2 px-3 pl-6">Penjualan</td>
                    <td class="py-2 px-3 text-right font-mono">
                        Rp {{ number_format($record->total_penjualan, 0, ',', '.') }}
                    </td>
                </tr>
                <tr>
                    <td class="py-2 px-3 pl-6">Pendapatan Lain</td>
                    <td class="py-2 px-3 text-right font-mono">
                        Rp {{ number_format($record->total_pendapatan_lain, 0, ',', '.') }}
                    </td>
                </tr>
                <tr class="bg-gray-100 dark:bg-gray-700 font-semibold">
                    <td class="py-2 px-3">Total Pendapatan</td>
                    <td class="py-2 px-3 text-right font-mono">
                        Rp {{ number_format($record->total_penjualan + $record->total_pendapatan_lain, 0, ',', '.') }}
                    </td>
                </tr>

                <tr class="bg-orange-100 dark:bg-orange-900/40">
                    <td class="py-2 px-3 font-semibold" colspan="2">HARGA POKOK PENJUALAN</td>
                </tr>
                <tr>
                    <td class="py-2 px-3 pl-6">HPP</td>
                    <td class="py-2 px-3 text-right font-mono">
                        Rp {{ number_format($record->total_hpp, 0, ',', '.') }}
                    </td>
                </tr>

                <tr class="bg-green-100 dark:bg-green-900/40 font-semibold">
                    <td class="py-2 px-3">LABA KOTOR</td>
                    <td class="py-2 px-3 text-right font-mono text-green-700 dark:text-green-400">
                        Rp {{ number_format($record->laba_kotor, 0, ',', '.') }}
                    </td>
                </tr>

                <tr class="bg-red-100 dark:bg-red-900/40">
                    <td class="py-2 px-3 font-semibold" colspan="2">BEBAN OPERASIONAL</td>
                </tr>
                <tr>
                    <td class="py-2 px-3 pl-6">Beban Operasional</td>
                    <td class="py-2 px-3 text-right font-mono">
                        Rp {{ number_format($record->total_beban_operasional, 0, ',', '.') }}
                    </td>
                </tr>
                <tr>
                    <td class="py-2 px-3 pl-6">Beban Lainnya</td>
                    <td class="py-2 px-3 text-right font-mono">
                        Rp {{ number_format($record->total_beban_lainnya, 0, ',', '.') }}
                    </td>
                </tr>
                <tr class="bg-gray-100 dark:bg-gray-700 font-semibold">
                    <td class="py-2 px-3">Total Beban</td>
                    <td class="py-2 px-3 text-right font-mono">
                        Rp {{ number_format($record->total_beban_operasional + $record->total_beban_lainnya, 0, ',', '.') }}
                    </td>
                </tr>

                <tr class="bg-purple-200 dark:bg-purple-900/60 font-bold text-base">
                    <td class="py-3 px-3">LABA BERSIH</td>
                    <td class="py-3 px-3 text-right font-mono {{ $record->laba_bersih >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-700 dark:text-red-400' }}">
                        Rp {{ number_format($record->laba_bersih, 0, ',', '.') }}
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    {{-- Catatan --}}
    @if($record->catatan)
        <div class="bg-yellow-50 dark:bg-yellow-900/20 rounded-lg p-4">
            <div class="text-sm font-semibold text-yellow-900 dark:text-yellow-100 mb-1">Catatan:</div>
            <div class="text-sm text-yellow-800 dark:text-yellow-200">{{ $record->catatan }}</div>
        </div>
    @endif

    {{-- Jurnal Reference --}}
    @if($record->jurnalUmum)
        <div class="bg-gray-100 dark:bg-gray-800 rounded-lg p-4">
            <div class="text-sm font-semibold mb-2">Jurnal Penutup</div>
            <div class="text-sm text-gray-600 dark:text-gray-400">
                Keterangan: {{ $record->jurnalUmum->keterangan }}
            </div>
            <div class="text-xs text-gray-500 mt-1">
                ID Jurnal: #{{ $record->jurnalUmum->id }}
            </div>
        </div>
    @endif
</div>
