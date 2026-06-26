<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Filter Periode --}}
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

        {{-- Ringkasan Keuangan Utama --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <x-filament::card class="bg-gradient-to-br from-success-50 to-success-100 border-success-200">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-success-700 font-semibold">💰 Total Pemasukan</div>
                        <div class="text-3xl font-bold text-success-800 mt-1">
                            Rp {{ number_format($this->totalPemasukan, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="text-4xl opacity-20">📈</div>
                </div>
            </x-filament::card>

            <x-filament::card class="bg-gradient-to-br from-danger-50 to-danger-100 border-danger-200">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-danger-700 font-semibold">💸 Total Pengeluaran</div>
                        <div class="text-3xl font-bold text-danger-800 mt-1">
                            Rp {{ number_format($this->totalPengeluaran, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="text-4xl opacity-20">📉</div>
                </div>
            </x-filament::card>

            <x-filament::card class="bg-gradient-to-br from-blue-50 to-blue-100 border-blue-200">
                <div class="flex items-center justify-between">
                    <div>
                        <div class="text-sm text-blue-700 font-semibold">💵 Arus Kas Bersih</div>
                        <div class="text-3xl font-bold {{ $this->arusKasBersih >= 0 ? 'text-blue-800' : 'text-danger-800' }} mt-1">
                            Rp {{ number_format($this->arusKasBersih, 0, ',', '.') }}
                        </div>
                    </div>
                    <div class="text-4xl opacity-20">💼</div>
                </div>
            </x-filament::card>
        </div>

        {{-- Laporan Laba Rugi --}}
        <x-filament::card>
            <div class="mb-4 pb-4 border-b">
                <h3 class="text-xl font-bold">📊 Laporan Laba Rugi</h3>
                <p class="text-sm text-gray-600 mt-1">Periode: {{ $this->periodeLabel }}</p>
            </div>

            <div class="space-y-4">
                {{-- Pendapatan --}}
                <div class="bg-success-50 rounded-lg p-4">
                    <h4 class="font-semibold text-success-800 mb-3">PENDAPATAN</h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-700">Penjualan Tunai</span>
                            <span class="font-semibold">Rp {{ number_format($this->pemasukanPenjualan, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-700">Pembayaran Kasbon/Cicilan</span>
                            <span class="font-semibold">Rp {{ number_format($this->pemasukanKasbon, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-success-200">
                            <span class="font-bold text-success-800">Total Pendapatan</span>
                            <span class="font-bold text-success-800">Rp {{ number_format($this->totalPemasukan, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Harga Pokok Penjualan --}}
                <div class="bg-orange-50 rounded-lg p-4">
                    <h4 class="font-semibold text-orange-800 mb-3">HARGA POKOK PENJUALAN (HPP)</h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-700">Total HPP</span>
                            <span class="font-semibold">Rp {{ number_format($this->totalPemasukan - $this->labaKotor, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Laba Kotor --}}
                <div class="bg-blue-50 rounded-lg p-4">
                    <div class="flex justify-between">
                        <span class="font-bold text-blue-800">LABA KOTOR</span>
                        <span class="font-bold text-blue-800">Rp {{ number_format($this->labaKotor, 0, ',', '.') }}</span>
                    </div>
                </div>

                {{-- Beban Operasional --}}
                <div class="bg-danger-50 rounded-lg p-4">
                    <h4 class="font-semibold text-danger-800 mb-3">BEBAN OPERASIONAL</h4>
                    <div class="space-y-2 text-sm">
                        <div class="flex justify-between">
                            <span class="text-gray-700">Pembelian/Restok</span>
                            <span class="font-semibold">Rp {{ number_format($this->pengeluaranPembelian, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-gray-700">Pengeluaran Operasional</span>
                            <span class="font-semibold">Rp {{ number_format($this->pengeluaranOperasional, 0, ',', '.') }}</span>
                        </div>
                        <div class="flex justify-between pt-2 border-t border-danger-200">
                            <span class="font-bold text-danger-800">Total Beban</span>
                            {{-- <span class="font-bold text-danger-800">Rp {{ number_format($this->pengeluaranOperasional, 0, ',', '.') }}</span> --}}
                            <span class="font-bold text-danger-800">Rp {{ number_format($this->totalPengeluaran, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Laba Bersih --}}
                <div class="bg-gradient-to-r from-success-100 to-blue-100 rounded-lg p-6 border-2 {{ $this->labaBersih >= 0 ? 'border-success-500' : 'border-danger-500' }}">
                    <div class="flex justify-between items-center">
                        <span class="text-xl font-bold {{ $this->labaBersih >= 0 ? 'text-success-800' : 'text-danger-800' }}">
                            {{ $this->labaBersih >= 0 ? '🎉' : '⚠️' }} LABA BERSIH
                        </span>
                        <span class="text-2xl font-bold {{ $this->labaBersih >= 0 ? 'text-success-800' : 'text-danger-800' }}">
                            Rp {{ number_format($this->labaBersih, 0, ',', '.') }}
                        </span>
                    </div>
                    @if($this->labaBersih >= 0)
                        <p class="text-xs text-success-700 mt-2">✅ Bisnis menghasilkan profit pada periode ini</p>
                    @else
                        <p class="text-xs text-danger-700 mt-2">⚠️ Bisnis mengalami kerugian pada periode ini</p>
                    @endif
                </div>
            </div>
        </x-filament::card>

        {{-- Detail Transaksi Penjualan --}}
        <x-filament::card>
            <div class="mb-4">
                <h3 class="text-lg font-semibold">📋 Detail Transaksi Penjualan</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-sm table-auto border border-gray-200">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="p-2 border-b text-left">Tanggal</th>
                            <th class="p-2 border-b text-left">Nota</th>
                            <th class="p-2 border-b text-left">Kasir</th>
                            <th class="p-2 border-b text-left">Metode</th>
                            <th class="p-2 border-b text-right">Grand Total</th>
                            <th class="p-2 border-b text-right">Uang Bayar</th>
                            <th class="p-2 border-b text-right">Kembalian</th>
                            <th class="p-2 border-b text-center">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->transaksiPenjualan as $trx)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="p-2">{{ \Carbon\Carbon::parse($trx->tanggal_transaksi)->format('d/m/Y H:i') }}</td>
                                <td class="p-2 font-mono text-xs">{{ $trx->nota_transaksi }}</td>
                                <td class="p-2">{{ $trx->user->name }}</td>
                                <td class="p-2">{{ $trx->metodePembayaran->nama_metode ?? '-' }}</td>
                                <td class="p-2 text-right">Rp {{ number_format($trx->grand_total, 0, ',', '.') }}</td>
                                <td class="p-2 text-right font-semibold text-success-600">Rp {{ number_format($trx->total_bayar, 0, ',', '.') }}</td>
                                <td class="p-2 text-right font-semibold text-success-600">Rp {{ number_format($trx->kembalian, 0, ',', '.') }}</td>
                                <td class="p-2 text-center">
                                    <span class="text-xs px-2 py-1 rounded font-semibold
                                        {{ $trx->status_pembayaran === 'lunas' ? 'bg-success-100 text-success-700' : 'bg-yellow-100 text-yellow-700' }}">
                                        {{ strtoupper($trx->status_pembayaran) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-gray-500 p-4">Tidak ada transaksi</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::card>

        {{-- Detail Pembelian/Restok --}}
        <x-filament::card>
            <div class="mb-4">
                <h3 class="text-lg font-semibold">📦 Detail Pembelian/Restok</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full whitespace-nowrap text-sm table-auto border border-gray-200">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="p-2 border-b text-left">Tanggal</th>
                            <th class="p-2 border-b text-left">Produk</th>
                            {{-- <th class="p-2 border-b text-left">Supplier</th> --}}
                            <th class="p-2 border-b text-center">Qty</th>
                            <th class="p-2 border-b text-right">Harga Beli</th>
                            <th class="p-2 border-b text-right">Total</th>
                            {{-- <th class="p-2 border-b text-left">User</th> --}}
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->transaksiPembelian as $pembelian)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="p-2">{{ \Carbon\Carbon::parse($pembelian->tanggal_masuk)->format('d/m/Y H:i') }}</td>
                                <td class="p-2">{{ $pembelian->produk->nama_produk ?? '-' }}</td>
                                {{-- <td class="p-2">{{ $pembelian->supplier->name ?? '-' }}</td> --}}
                                <td class="p-2 text-center font-semibold">{{ number_format($pembelian->jumlah) }}</td>
                                <td class="p-2 text-right">Rp {{ number_format($pembelian->harga_beli, 0, ',', '.') }}</td>
                                <td class="p-2 text-right font-semibold text-danger-600">
                                    Rp {{ number_format($pembelian->jumlah * $pembelian->harga_beli, 0, ',', '.') }}
                                </td>
                                {{-- <td class="p-2">{{ $pembelian->user->name ?? '-' }}</td> --}}
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-gray-500 p-4">Tidak ada pembelian</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::card>

        {{-- Detail Pengeluaran Operasional --}}
        @if($this->transaksiPengeluaran->isNotEmpty())
            <x-filament::card>
                <div class="mb-4">
                    <h3 class="text-lg font-semibold">💰 Detail Pengeluaran Operasional</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full whitespace-nowrap text-sm table-auto border border-gray-200">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="p-2 border-b text-left">Tanggal</th>
                                <th class="p-2 border-b text-left">Kategori</th>
                                <th class="p-2 border-b text-left">Keterangan</th>
                                <th class="p-2 border-b text-right">Jumlah</th>
                                <th class="p-2 border-b text-left">User</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($this->transaksiPengeluaran as $pengeluaran)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="p-2">{{ \Carbon\Carbon::parse($pengeluaran->tanggal)->format('d/m/Y') }}</td>
                                    <td class="p-2">{{ $pengeluaran->kategori->nama ?? '-' }}</td>
                                    <td class="p-2">{{ $pengeluaran->keterangan }}</td>
                                    <td class="p-2 text-right font-semibold text-danger-600">
                                        Rp {{ number_format($pengeluaran->jumlah, 0, ',', '.') }}
                                    </td>
                                    <td class="p-2">{{ $pengeluaran->user->name ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::card>
        @endif

        {{-- Catatan Laporan --}}
        <x-filament::card>
            <div class="text-sm text-gray-600 space-y-2">
                <p><strong>📝 Catatan Laporan Keuangan:</strong></p>
                <ul class="list-disc ml-5 space-y-1">
                    <li>Laporan ini mencakup semua transaksi yang <strong>tidak dibatalkan</strong></li>
                    <li>Laba Kotor = Total Pendapatan - HPP</li>
                    <li>Laba Bersih = Laba Kotor - Beban Operasional</li>
                    <li>Arus Kas Bersih = Total Pemasukan - Total Pengeluaran</li>
                    <li>Pembayaran kasbon/cicilan dihitung sebagai pemasukan saat dibayar</li>
                </ul>
            </div>
        </x-filament::card>
    </div>
</x-filament-panels::page>
