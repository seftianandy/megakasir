@php
    use App\Filament\Clusters\Pelaporan\Pages\DetailTransaksiPage;
@endphp

<x-filament-panels::page>
    <div class="space-y-4">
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

        {{-- Ringkasan --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-filament::card>
                <div class="text-sm text-gray-600">Total Transaksi</div>
                <div class="text-2xl font-bold text-primary-600">{{ $this->totalTransaksi }}</div>
            </x-filament::card>

            <x-filament::card>
                <div class="text-sm text-gray-600">Total Penjualan</div>
                <div class="text-2xl font-bold text-success-600">Rp {{ number_format($this->totalPenjualan, 0, ',', '.') }}</div>
            </x-filament::card>

            <x-filament::card>
                <div class="text-sm text-gray-600">Total Item Terjual</div>
                <div class="text-2xl font-bold text-info-600">{{ $this->totalItemTerjual }} item</div>
            </x-filament::card>

            <x-filament::card>
                <div class="space-y-1">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Lunas:</span>
                        <span class="font-semibold text-success-600">{{ $this->totalLunas }}</span>
                    </div>
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Kasbon/Cicilan:</span>
                        <span class="font-semibold text-warning-600">{{ $this->totalKasbon }}</span>
                    </div>
                    <div class="flex justify-between text-sm pt-1 border-t">
                        <span class="text-gray-600">Kurang Bayar:</span>
                        <span class="font-semibold text-danger-600">Rp {{ number_format($this->totalSisaPembayaran, 0, ',', '.') }}</span>
                    </div>
                </div>
            </x-filament::card>
        </div>

        <x-filament::card>
            <div class="overflow-auto">
                <table class="w-full whitespace-nowrap text-sm table-auto border border-gray-200">
                    <thead class="bg-gray-100 text-left">
                        <tr>
                            <th class="p-2 border-b text-center">#</th>
                            <th class="p-2 border-b">Nota</th>
                            <th class="p-2 border-b">Waktu</th>
                            <th class="p-2 border-b">Kasir</th>
                            <th class="p-2 border-b">Pelanggan</th>
                            <th class="p-2 border-b">Item</th>
                            <th class="p-2 border-b text-right">Grand Total</th>
                            <th class="p-2 border-b text-center">Status</th>
                            <th class="p-2 border-b text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->transaksis as $i => $trx)
                            @php
                                $isBatal = $trx->status_transaksi === 'batal';
                            @endphp

                            <tr class="border-b hover:bg-gray-50 {{ $trx->status_transaksi === 'batal' ? 'bg-danger-50' : ($trx->status_transaksi === 'refund' ? 'bg-orange-50' : '') }}">
                                <td class="p-2 text-center align-top" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">{{ $this->transaksis->firstItem() + $i }}</td>
                                <td class="p-2 align-top">
                                    <div class="font-semibold" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">{{ $trx->nota_transaksi }}</div>
                                    @if($trx->status_transaksi)
                                        <span class="text-xs px-2 py-0.5 rounded
                                            {{ $trx->status_transaksi === 'batal' ? 'text-danger-600' : '' }}">
                                            {{ strtoupper($trx->status_transaksi) }}
                                        </span>
                                    @endif
                                </td>
                                <td class="p-2 align-top" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">{{ \Carbon\Carbon::parse($trx->tanggal_transaksi)->format('H:i') }}</td>
                                <td class="p-2 align-top" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">{{ $trx->user->name }}</td>
                                <td class="p-2 align-top" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">
                                    {{ $trx->pelanggan->nama_pelanggan ?? 'Umum' }}
                                </td>
                                <td class="p-2 align-top">
                                    <ul class="list-disc ml-4 text-xs space-y-0.5">
                                        @foreach ($trx->detailTransaksi as $item)
                                            <li style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">
                                                {{ $item->nama_produk }}
                                                <span class="text-gray-600" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">
                                                    x {{ $item->jumlah }} {{ $item->nama_satuan }}
                                                    @ Rp{{ number_format($item->harga_satuan, 0, ',', '.') }}
                                                </span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </td>
                                <td class="p-2 text-right align-top">
                                    <div class="font-semibold" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">Rp {{ number_format($trx->grand_total, 0, ',', '.') }}</div>
                                    @if($trx->total_diskon > 0)
                                        <div class="text-xs text-gray-600" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">Diskon: Rp{{ number_format($trx->total_diskon, 0, ',', '.') }}</div>
                                    @endif
                                </td>
                                <td class="p-2 text-center align-top">
                                    <span class="text-xs px-2 py-1 rounded font-semibold
                                        {{ $trx->status_pembayaran === 'lunas' ? 'bg-green-100 text-green-700' : '' }}
                                        {{ $trx->status_pembayaran === 'kasbon' ? 'bg-yellow-100 text-yellow-700' : '' }}
                                        {{ $trx->status_pembayaran === 'cicilan' ? 'bg-orange-100 text-orange-700' : '' }}"
                                        style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">
                                        {{ strtoupper($trx->status_pembayaran) }}
                                    </span>
                                    @if(in_array($trx->status_pembayaran, ['kasbon', 'cicilan']) && $trx->sisa_pembayaran > 0)
                                        <div class="text-xs text-danger-600 mt-1" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">
                                            Kurang: Rp{{ number_format($trx->sisa_pembayaran, 0, ',', '.') }}
                                        </div>
                                    @endif
                                </td>
                                <td class="p-2 text-center align-top">
                                    <div class="flex gap-1 justify-center">
                                        <x-filament::button
                                            tag="a"
                                            :href="DetailTransaksiPage::getUrl(['id' => $trx->id])"
                                            icon="heroicon-o-eye"
                                            size="sm"
                                            color="info"
                                            tooltip="Detail Transaksi"
                                        >
                                        </x-filament::button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="p-4 text-center text-gray-500">Tidak ada transaksi.</td>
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
