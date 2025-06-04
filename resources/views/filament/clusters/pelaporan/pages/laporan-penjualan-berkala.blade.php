<x-filament-panels::page>
    <div class="space-y-4">
        <form wire:submit.prevent>
            {{ $this->form }}
        </form>

        <div class="flex justify-between items-center">
            <x-filament::button wire:click="exportExcel" icon="heroicon-o-arrow-down-tray">
                Export Excel
            </x-filament::button>
        </div>

        <x-filament::card>
            <div class="mb-4">
                <p><strong>Total Penjualan:</strong> Rp {{ number_format($this->totalPenjualan, 0, ',', '.') }}</p>
                <p><strong>Total Item Terjual:</strong> {{ $this->totalItemTerjual }} item</p>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-sm table-auto border border-gray-200">
                    <thead class="bg-gray-100 text-left">
                        <tr>
                            <th class="p-2">Nota</th>
                            <th class="p-2">Kasir</th>
                            <th class="p-2">Item</th>
                            <th class="p-2">Harga</th>
                            <th class="p-2">Jumlah</th>
                            <th class="p-2">Subtotal</th>
                            <th class="p-2">Total</th>
                            <th class="p-2">Tanggal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->transaksis as $trx)
                            @foreach ($trx->detailTransaksi as $item)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="p-2">{{ $trx->nota_transaksi }}</td>
                                    <td class="p-2">{{ $trx->user->name ?? '-' }}</td>
                                    <td class="p-2">{{ $item->produk->nama_produk ?? '-' }}</td>
                                    <td class="p-2">Rp {{ number_format($item->harga_satuan) }}</td>
                                    <td class="p-2">{{ $item->jumlah }}</td>
                                    <td class="p-2">Rp {{ number_format($item->jumlah * $item->harga_satuan) }}</td>
                                    <td class="p-2">Rp {{ number_format($trx->total_setelah_diskon) }}</td>
                                    <td class="p-2">{{ $trx->created_at->format('Y-m-d') }}</td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-gray-500">Tidak ada data</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::card>
    </div>

    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/jquery.dataTables.min.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script>
        $(document).ready(function () {
            $('#laporanTable').DataTable();
        });
    </script>
</x-filament-panels::page>
