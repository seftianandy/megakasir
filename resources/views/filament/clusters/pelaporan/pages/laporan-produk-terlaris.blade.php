<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Filter Form --}}
        <x-filament::card>
            <form wire:submit.prevent class="flex flex-wrap gap-4 items-end">
                <div class="flex flex-wrap gap-4 items-end">
                    <div class="flex-1 min-w-[200px]">
                        {{ $this->form }}
                    </div>
                </div>

                <div class="flex gap-2 mt-4">
                    <x-filament::button
                        wire:click="exportExcel"
                        icon="heroicon-o-arrow-down-tray"
                        color="success"
                    >
                        Export Excel
                    </x-filament::button>
                    {{-- <x-filament::button wire:click="exportPDF">
                        Export PDF
                    </x-filament::button> --}}
                </div>
            </form>
        </x-filament::card>

        {{-- Ringkasan --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <x-filament::card>
                <div class="text-sm text-gray-600">Total Produk Terjual</div>
                <div class="text-2xl font-bold text-primary-600">{{ number_format($this->totalProdukTerjual) }} Produk</div>
            </x-filament::card>

            <x-filament::card>
                <div class="text-sm text-gray-600">Total Qty Keseluruhan</div>
                <div class="text-2xl font-bold text-info-600">{{ number_format($this->totalQtyKeseluruhan) }} Unit</div>
            </x-filament::card>

            <x-filament::card>
                <div class="text-sm text-gray-600">Total Omzet Keseluruhan</div>
                <div class="text-2xl font-bold text-success-600">
                    Rp {{ number_format($this->totalOmzetKeseluruhan, 0, ',', '.') }}
                </div>
            </x-filament::card>
        </div>

        {{-- Tabel Produk Terlaris --}}
        <x-filament::card>
            <div class="mb-4">
                <h3 class="text-lg font-semibold">Daftar Produk Terlaris</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-sm table-auto border border-gray-200">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="p-3 border-b text-center" style="width: 60px">Rank</th>
                            <th class="p-3 border-b text-left">Kode Produk</th>
                            <th class="p-3 border-b text-left">Nama Produk</th>
                            <th class="p-3 border-b text-center">Jumlah<br>Transaksi</th>
                            <th class="p-3 border-b text-center">Total Qty<br>Terjual</th>
                            <th class="p-3 border-b text-right">Harga Rata-rata</th>
                            <th class="p-3 border-b text-right">Total Omzet</th>
                            <th class="p-3 border-b text-center">% Kontribusi<br>Omzet</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->produkTerlaris as $i => $item)
                            @php
                                $kontribusi = $this->totalOmzetKeseluruhan > 0
                                    ? ($item->total_omzet / $this->totalOmzetKeseluruhan) * 100
                                    : 0;
                            @endphp
                            <tr class="border-b hover:bg-gray-50 {{ $i < 3 ? 'bg-yellow-50' : '' }}">
                                <td class="p-3 text-center">
                                    @if($i === 0)
                                        <span class="text-2xl">🥇</span>
                                    @elseif($i === 1)
                                        <span class="text-2xl">🥈</span>
                                    @elseif($i === 2)
                                        <span class="text-2xl">🥉</span>
                                    @else
                                        <span class="font-bold text-gray-600">{{ $i + 1 }}</span>
                                    @endif
                                </td>
                                <td class="p-3 font-mono text-xs">{{ $item->kode_produk }}</td>
                                <td class="p-3">
                                    <div class="font-medium">{{ $item->nama_produk }}</div>
                                </td>
                                <td class="p-3 text-center">
                                    <span class="px-2 py-1 bg-blue-100 text-blue-700 rounded text-xs font-semibold">
                                        {{ number_format($item->jumlah_transaksi) }}×
                                    </span>
                                </td>
                                <td class="p-3 text-center font-bold text-primary-600">
                                    {{ number_format($item->total_qty) }}
                                </td>
                                <td class="p-3 text-right text-gray-600">
                                    Rp {{ number_format($item->harga_rata_rata, 0, ',', '.') }}
                                </td>
                                <td class="p-3 text-right font-bold text-success-600">
                                    Rp {{ number_format($item->total_omzet, 0, ',', '.') }}
                                </td>
                                <td class="p-3 text-center">
                                    <div class="flex items-center justify-center gap-2">
                                        <div class="w-24 bg-gray-200 rounded-full h-2">
                                            <div class="bg-success-500 h-2 rounded-full"
                                                 style="width: {{ min($kontribusi, 100) }}%"></div>
                                        </div>
                                        <span class="text-xs font-semibold text-gray-700">
                                            {{ number_format($kontribusi, 1) }}%
                                        </span>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-gray-500 p-4">Tidak ada data</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::card>

        {{-- Insight --}}
        @if($this->produkTerlaris->isNotEmpty())
            <x-filament::card>
                <div class="mb-3">
                    <h3 class="text-lg font-semibold">📊 Insight</h3>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                    @php
                        $top1 = $this->produkTerlaris->first();
                        $top3Omzet = $this->produkTerlaris->take(3)->sum('total_omzet');
                        $kontribusiTop3 = $this->totalOmzetKeseluruhan > 0
                            ? ($top3Omzet / $this->totalOmzetKeseluruhan) * 100
                            : 0;
                    @endphp

                    <div class="p-4 bg-yellow-50 rounded-lg border border-yellow-200">
                        <div class="font-semibold text-yellow-800 mb-1">🏆 Produk Terlaris #1</div>
                        <div class="text-yellow-900">
                            <strong>{{ $top1->nama_produk }}</strong> dengan
                            <strong>{{ number_format($top1->total_qty) }} unit</strong> terjual
                        </div>
                    </div>

                    <div class="p-4 bg-blue-50 rounded-lg border border-blue-200">
                        <div class="font-semibold text-blue-800 mb-1">📈 Top 3 Kontribusi</div>
                        <div class="text-blue-900">
                            Top 3 produk berkontribusi <strong>{{ number_format($kontribusiTop3, 1) }}%</strong>
                            dari total omzet
                        </div>
                    </div>
                </div>
            </x-filament::card>
        @endif
    </div>
</x-filament-panels::page>
