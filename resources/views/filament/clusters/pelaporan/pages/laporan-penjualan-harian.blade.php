@php
    use App\Filament\Clusters\Pelaporan\Pages\DetailTransaksiPage;
@endphp

<x-filament-panels::page>
    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div class="w-full max-w-xs">
                {{ $this->form }}
            </div>

            <div class="space-x-2">
                <x-filament::button wire:click="exportExcel" icon="heroicon-o-arrow-down-tray">
                    Export Excel
                </x-filament::button>
                {{-- <x-filament::button wire:click="exportPDF" icon="heroicon-o-document">
                    Export PDF
                </x-filament::button> --}}
            </div>
        </div>

        <x-filament::card>
            <div class="mb-4">
                <p><strong>Total Penjualan:</strong> Rp{{ number_format($this->totalPenjualan, 0, ',', '.') }}</p>
                <p><strong>Total Item Terjual:</strong> {{ $this->totalItemTerjual }} item</p>
            </div>

            <div class="overflow-auto">
                <table class="w-full whitespace-nowrap text-sm table-auto border border-gray-200">
                    <thead class="bg-gray-100 text-left">
                        <tr>
                            <th class="p-2 border-b" style="text-align: center;">#</th>
                            <th class="p-2 border-b">Waktu</th>
                            <th class="p-2 border-b">Kasir</th>
                            <th class="p-2 border-b">Item</th>
                            <th class="p-2 border-b text-right">Total</th>
                            <th class="p-2 border-b"></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->transaksis as $i => $trx)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="p-2" style="text-align: center;">{{ $this->transaksis->firstItem() + $i }}</td>
                                <td class="p-2">{{ $trx->created_at->format('H:i') }}</td>
                                <td class="p-2">{{ $trx->user->name }}</td>
                                <td class="p-2">
                                    <ul class="list-disc ml-4">
                                        @foreach ($trx->detailTransaksi as $item)
                                            <li>{{ $item->produk->nama_produk }} x {{ $item->jumlah }} @ {{ $item->harga_satuan }}</li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td class="p-2 text-right">Rp{{ number_format($trx->total_setelah_diskon, 0, ',', '.') }}</td>
                                <td class="p-2 text-center">

                                    <x-filament::button
                                        tag="a"
                                        :href="DetailTransaksiPage::getUrl(['id' => $trx->id])"
                                        icon="heroicon-o-eye"
                                        size="sm"
                                    >
                                        Detail
                                    </x-filament::button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="p-4 text-center text-gray-500">Tidak ada transaksi.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-6">
                {{ $this->transaksis->links() }}
            </div>
        </x-filament::card>
    </div>
</x-filament-panels::page>
