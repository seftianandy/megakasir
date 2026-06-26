<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Filter --}}
        <x-filament::card>
            <div class="space-y-4">
                {{-- Input tanggal --}}
                <div>
                    {{ $this->form }}
                </div>

                {{-- Keterangan --}}
                <div class="text-xs text-gray-500">
                    Data akan diperbarui otomatis ketika tanggal diubah.
                </div>

                {{-- Tombol Export --}}
                <div class="flex gap-2 justify-start">
                    <x-filament::button
                        wire:click="exportExcel"
                        icon="heroicon-o-arrow-down-tray"
                        color="gray"
                    >
                        Download Laporan
                    </x-filament::button>
                    {{-- <x-filament::button wire:click="exportPDF">
                        Export PDF
                    </x-filament::button> --}}
                </div>
            </div>
        </x-filament::card>

        {{-- Ringkasan Keuntungan --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-filament::card>
                <div class="text-sm text-gray-600">Total Transaksi</div>
                <div class="text-2xl font-bold text-primary-600">{{ number_format($this->totalTransaksi) }}</div>
            </x-filament::card>

            <x-filament::card>
                <div class="text-sm text-gray-600">Total Penjualan</div>
                <div class="text-2xl font-bold text-blue-600">
                    Rp {{ number_format($this->totalPenjualan, 0, ',', '.') }}
                </div>
            </x-filament::card>

            <x-filament::card>
                <div class="text-sm text-gray-600">Total HPP</div>
                <div class="text-2xl font-bold text-orange-600">
                    Rp {{ number_format($this->totalHpp, 0, ',', '.') }}
                </div>
            </x-filament::card>

            <x-filament::card>
                <div class="text-sm text-gray-600">Laba Kotor</div>
                <div class="text-2xl font-bold text-success-600">
                    Rp {{ number_format($this->totalLabaKotor, 0, ',', '.') }}
                </div>
                <div class="text-xs text-gray-500 mt-1">
                    Margin: {{ number_format($this->marginRataRata, 2) }}%
                </div>
            </x-filament::card>
        </div>

        {{-- Tabel Keuntungan Per Produk --}}
        <x-filament::card>
            <div class="mb-4">
                <h3 class="text-lg font-semibold">Keuntungan Per Produk</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-sm table-auto border border-gray-200">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="p-3 border-b text-left">#</th>
                            <th class="p-3 border-b text-left">Kode Produk</th>
                            <th class="p-3 border-b text-left">Nama Produk</th>
                            <th class="p-3 border-b text-center">Qty Terjual</th>
                            <th class="p-3 border-b text-right">Total Penjualan</th>
                            <th class="p-3 border-b text-right">Total HPP</th>
                            <th class="p-3 border-b text-right">Laba Kotor</th>
                            <th class="p-3 border-b text-right">Margin (%)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->keuntunganPerProduk as $i => $item)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="p-3">{{ $i + 1 }}</td>
                                <td class="p-3 font-mono text-xs">{{ $item['kode_produk'] }}</td>
                                <td class="p-3">
                                    <div class="font-medium">{{ $item['nama_produk'] }}</div>
                                </td>
                                <td class="p-3 text-center font-semibold">{{ number_format($item['total_qty']) }}</td>
                                <td class="p-3 text-right">Rp {{ number_format($item['total_penjualan'], 0, ',', '.') }}</td>
                                <td class="p-3 text-right text-orange-600">Rp {{ number_format($item['total_hpp'], 0, ',', '.') }}</td>
                                <td class="p-3 text-right font-bold {{ $item['laba_kotor'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                                    Rp {{ number_format($item['laba_kotor'], 0, ',', '.') }}
                                </td>
                                <td class="p-3 text-right">
                                    <span class="px-2 py-1 rounded text-xs font-semibold
                                        {{ $item['margin_rata'] >= 30 ? 'bg-green-100 text-green-700' : '' }}
                                        {{ $item['margin_rata'] >= 15 && $item['margin_rata'] < 30 ? 'bg-yellow-100 text-yellow-700' : '' }}
                                        {{ $item['margin_rata'] < 15 ? 'bg-red-100 text-red-700' : '' }}">
                                        {{ number_format($item['margin_rata'], 2) }}%
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-gray-500 p-4">Tidak ada data</td>
                            </tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-gray-100 font-bold">
                        <tr>
                            <td colspan="4" class="p-3 text-right">TOTAL:</td>
                            <td class="p-3 text-right">Rp {{ number_format($this->totalPenjualan, 0, ',', '.') }}</td>
                            <td class="p-3 text-right text-orange-600">Rp {{ number_format($this->totalHpp, 0, ',', '.') }}</td>
                            <td class="p-3 text-right text-green-600">Rp {{ number_format($this->totalLabaKotor, 0, ',', '.') }}</td>
                            <td class="p-3 text-right">{{ number_format($this->marginRataRata, 2) }}%</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </x-filament::card>

        {{-- Catatan --}}
        <x-filament::card>
            <div class="text-sm text-gray-600 space-y-2">
                <p><strong>Catatan:</strong></p>
                <ul class="list-disc ml-5 space-y-1">
                    <li>HPP (Harga Pokok Penjualan) dihitung berdasarkan metode FIFO</li>
                    <li>Laba Kotor = Total Penjualan - Total HPP</li>
                    <li>Margin (%) = (Laba Kotor / Total Penjualan) × 100</li>
                    <li>Transaksi yang dibatalkan tidak dihitung dalam laporan ini</li>
                </ul>
            </div>
        </x-filament::card>
    </div>
</x-filament-panels::page>
