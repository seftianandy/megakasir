<x-filament-panels::page>
    <div class="space-y-6">

        {{-- Ringkasan --}}
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 w-full">
            <x-filament::card>
                <div class="text-sm text-gray-600">Mendekati Kadaluarsa (≤ 30 hari)</div>
                <div class="text-2xl font-bold text-warning-600">
                    {{ number_format($this->totalMendekati) }}
                </div>
            </x-filament::card>

            <x-filament::card>
                <div class="text-sm text-gray-600">Sudah Kadaluarsa</div>
                <div class="text-2xl font-bold text-danger-600">
                    {{ number_format($this->totalSudah) }}
                </div>
            </x-filament::card>
        </div>

        {{-- Filter & Aksi --}}
        <x-filament::card>
            <div class="flex flex-wrap items-end gap-3 justify-between">
                <div class="flex flex-wrap items-end gap-3">
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-400">Status</label>
                        <select wire:model.live="filter"
                            class="text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-primary-500">
                            <option value="semua">Semua</option>
                            <option value="mendekati">🟡 Mendekati Kadaluarsa</option>
                            <option value="sudah">🔴 Sudah Kadaluarsa</option>
                        </select>
                    </div>
                    <div class="flex flex-col gap-1">
                        <label class="text-xs font-medium text-gray-600 dark:text-gray-400">Cari Produk</label>
                        <input type="text" wire:model.live.debounce.300ms="search" placeholder="Nama / kode produk..."
                            class="text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-primary-500" />
                    </div>
                </div>

                <x-filament::button wire:click="exportExcel" icon="heroicon-o-arrow-down-tray" color="gray">
                    Download Laporan
                </x-filament::button>
            </div>
        </x-filament::card>

        {{-- Tabel --}}
        <x-filament::card>
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-sm table-auto border border-gray-200">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="p-3 border-b text-left">#</th>
                            <th class="p-3 border-b text-left">Produk</th>
                            <th class="p-3 border-b text-left">Supplier</th>
                            <th class="p-3 border-b text-left">No. Nota</th>
                            <th class="p-3 border-b text-center">Tgl Kadaluarsa</th>
                            <th class="p-3 border-b text-center">Sisa Stok</th>
                            <th class="p-3 border-b text-center">Status</th>
                            <th class="p-3 border-b text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($this->items as $i => $item)
                            @php
                                $hari = $item->sisa_hari_kadaluarsa;
                                $isLewat = $hari !== null && $hari < 0;
                                $isMendekati = $hari !== null && $hari >= 0 && $hari <= 30;
                            @endphp
                            <tr class="border-b hover:bg-gray-50 {{ $isLewat ? 'bg-red-50' : ($isMendekati ? 'bg-yellow-50' : '') }}">
                                <td class="p-3">{{ $this->items->firstItem() + $i }}</td>
                                <td class="p-3">
                                    <div class="font-medium">{{ $item->produk?->nama_produk ?? '—' }}</div>
                                    @if($item->produk?->kode_produk)
                                        <div class="text-xs text-gray-500 font-mono">{{ $item->produk->kode_produk }}</div>
                                    @endif
                                </td>
                                <td class="p-3 text-gray-600">{{ $item->produk?->supplier?->name ?? '—' }}</td>
                                <td class="p-3 text-gray-600 font-mono text-xs">{{ $item->notaPembelian?->no_nota ?? '—' }}</td>
                                <td class="p-3 text-center">{{ \Carbon\Carbon::parse($item->tanggal_kadaluarsa)->format('d M Y') }}</td>
                                <td class="p-3 text-center font-semibold">{{ $this->formatJumlahProduk($item->produk, (int) $item->sisa_terkecil) }}</td>
                                <td class="p-3 text-center">
                                    @if($isLewat)
                                        <span class="px-2 py-1 bg-red-100 text-red-700 rounded text-xs font-semibold">
                                            {{ $this->statusHariLabel($item) }}
                                        </span>
                                    @else
                                        <span class="px-2 py-1 bg-yellow-100 text-yellow-700 rounded text-xs font-semibold">
                                            {{ $this->statusHariLabel($item) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="p-3 text-center">
                                    <a href="{{ $this->tambahStokKeluarUrl($item) }}"
                                        class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-lg bg-primary-600 text-white text-xs font-semibold hover:bg-primary-700 transition-colors">
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                        </svg>
                                        Tambah Stok Keluar
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-gray-500 p-4">Tidak ada produk kadaluarsa / mendekati kadaluarsa.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-6 flex justify-end">
                    {{ $this->items->links() }}
                </div>
            </div>
        </x-filament::card>
    </div>
</x-filament-panels::page>
