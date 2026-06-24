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

        {{-- Statistik Ringkasan --}}
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <x-filament::card>
                <div class="text-sm text-gray-600">Total Transaksi</div>
                <div class="text-2xl font-bold text-primary-600">{{ $this->totalTransaksi }}</div>
                <div class="text-xs text-gray-500 mt-1">
                    <span class="text-red-600">Batal: {{ $this->totalBatal }}</span>
                </div>
            </x-filament::card>

            <x-filament::card>
                <div class="text-sm text-gray-600">Total Penjualan</div>
                <div class="text-2xl font-bold text-success-600">
                    Rp {{ number_format($this->totalPenjualan, 0, ',', '.') }}
                </div>
                <div class="text-xs text-gray-500 mt-1">
                    Diskon: Rp {{ number_format($this->totalDiskon, 0, ',', '.') }}
                </div>
            </x-filament::card>

            <x-filament::card>
                <div class="text-sm text-gray-600">Total Item Terjual</div>
                <div class="text-2xl font-bold text-info-600">{{ $this->totalItemTerjual }} item</div>
                <div class="text-xs text-gray-500 mt-1">
                    Pajak: Rp {{ number_format($this->totalPajak, 0, ',', '.') }}
                </div>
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
                        <span class="text-gray-600">Sisa Bayar:</span>
                        <span class="font-semibold text-danger-600 text-xs">
                            Rp {{ number_format($this->totalSisaPembayaran, 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            </x-filament::card>
        </div>

        {{-- Tabel Transaksi --}}
        <x-filament::card>
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-sm table-auto border border-gray-200">
                    <thead class="bg-gray-100 text-left">
                        <tr>
                            <th class="p-2 border-b">Tanggal</th>
                            <th class="p-2 border-b">Nota</th>
                            <th class="p-2 border-b">Kasir</th>
                            <th class="p-2 border-b">Pelanggan</th>
                            <th class="p-2 border-b">Item</th>
                            <th class="p-2 border-b text-right">Subtotal</th>
                            <th class="p-2 border-b text-right">Diskon</th>
                            <th class="p-2 border-b text-right">PPN</th>
                            <th class="p-2 border-b text-right">Grand Total</th>
                            <th class="p-2 border-b text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->transaksis as $i => $trx)
                            @php
                                $isBatal = $trx->status_transaksi === 'batal';
                            @endphp

                            <tr class="border-b hover:bg-gray-50 {{ $trx->status_transaksi === 'batal' ? 'bg-danger-50' : ($trx->status_transaksi === 'refund' ? 'bg-orange-50' : '') }}">
                                <td class="p-2 align-top" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">{{ \Carbon\Carbon::parse($trx->tanggal_transaksi)->format('H:i') }}</td>
                                <td class="p-2 align-top">
                                    <div class="font-semibold" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">{{ $trx->nota_transaksi }}</div>
                                    @if($trx->status_transaksi)
                                        <span class="text-xs px-2 py-0.5 rounded
                                            {{ $trx->status_transaksi === 'batal' ? 'text-danger-600' : '' }}">
                                            {{ strtoupper($trx->status_transaksi) }}
                                        </span>
                                    @endif
                                </td>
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
                                <td class="p-2 text-right align-top" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">
                                    Rp {{ number_format($trx->subtotal, 0, ',', '.') }}
                                </td>
                                <td class="p-2 text-right align-top" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">
                                    Rp {{ number_format($trx->total_diskon, 0, ',', '.') }}
                                </td>
                                <td class="p-2 text-right align-top" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">
                                    Rp {{ number_format($trx->total_pajak, 0, ',', '.') }}
                                </td>
                                <td class="p-2 text-right align-top">
                                    <div class="font-semibold" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">Rp {{ number_format($trx->grand_total, 0, ',', '.') }}</div>
                                </td>
                                <td class="p-2 text-center align-top">
                                    <span class="text-xs px-2 py-1 rounded font-semibold
                                        {{ $trx->status_pembayaran === 'lunas' ? 'bg-success-100 text-success-700' : '' }}
                                        {{ $trx->status_pembayaran === 'kasbon' ? 'bg-warning-100 text-warning-700' : '' }}
                                        {{ $trx->status_pembayaran === 'cicilan' ? 'bg-danger-100 text-danger-700' : '' }}"
                                        style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">
                                        {{ strtoupper($trx->status_pembayaran) }}
                                    </span>
                                    @if(in_array($trx->status_pembayaran, ['kasbon', 'cicilan']) && $trx->sisa_pembayaran > 0)
                                        <div class="text-xs text-danger-600 mt-1" style="{{ $isBatal ? 'text-decoration: line-through;' : '' }}">
                                            Kurang: Rp{{ number_format($trx->sisa_pembayaran, 0, ',', '.') }}
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="p-4 text-center text-gray-500">
                                    Tidak ada data transaksi untuk periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
                <div class="mt-6 flex justify-end">
                    {{ $this->transaksis->links() }}
                </div>
            </div>
        </x-filament::card>
    </div>
</x-filament-panels::page>
