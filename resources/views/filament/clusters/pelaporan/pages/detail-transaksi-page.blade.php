@php
    use App\Filament\Clusters\Pelaporan\Pages\LaporanPenjualanHarian;
@endphp

<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Header dengan Aksi --}}
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-2xl font-bold">Detail Transaksi</h2>
                <p class="text-sm text-gray-600">Nota: {{ $transaksi->nota_transaksi }}</p>
            </div>

            <div class="flex flex-wrap gap-2">
                <x-filament::button
                    wire:click="cetakStruk"
                    icon="heroicon-o-printer"
                    color="gray"
                    size="sm"
                >
                    Cetak Nota
                </x-filament::button>

                <x-filament::button
                    wire:click="cetakInvoice"
                    icon="heroicon-o-document-text"
                    color="primary"
                    size="sm"
                >
                    Cetak Invoice
                </x-filament::button>
            </div>
        </div>

        {{-- Status Badge --}}
        @if($transaksi->status_transaksi)
            <x-filament::card>
                <div class="flex items-center gap-3">
                    <span class="text-sm font-semibold">Status Transaksi:</span>
                    <span class="px-3 py-1 rounded-full text-sm font-bold
                        {{ $transaksi->status_transaksi === 'batal' ? 'bg-red-100 text-red-700' : '' }}
                        {{ $transaksi->status_transaksi === 'refund' ? 'bg-orange-100 text-orange-700' : '' }}
                        {{ !$transaksi->status_transaksi ? 'bg-green-100 text-green-700' : '' }}">
                        {{ $transaksi->status_transaksi ? strtoupper($transaksi->status_transaksi) : 'NORMAL' }}
                    </span>
                </div>
            </x-filament::card>
        @endif

        {{-- Keterangan: transaksi tidak bisa dibatalkan karena masih ada tanggungan kasbon --}}
        @if($transaksi->status_transaksi !== 'batal' && $transaksi->isKasbon())
            <x-filament::card
                style="
                    border: 1px solid #fcd34d;
                    background-color: #fffbeb;
                "
            >
                <div class="flex items-start gap-3">
                    <x-filament::icon
                        icon="heroicon-o-exclamation-triangle"
                        class="w-5 h-5 flex-shrink-0 mt-0.5"
                        style="color: #d97706;"
                    />

                    <p
                        class="text-sm"
                        style="color: #92400e;"
                    >
                        Transaksi ini tidak dapat dibatalkan karena masih terdapat tanggungan (kasbon) sebesar
                        <strong>Rp {{ number_format($transaksi->sisa_pembayaran, 0, ',', '.') }}</strong>
                        yang belum lunas.
                        Selesaikan pembayaran terlebih dahulu sebelum transaksi dapat dibatalkan.
                    </p>
                </div>
            </x-filament::card>
        @endif

        {{-- Info Transaksi --}}
        <x-filament::card>
            <div class="mb-4">
                <h3 class="text-lg font-semibold">Informasi Transaksi</h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-sm">
                <div>
                    <span class="text-gray-600">Tanggal & Waktu:</span>
                    <div class="font-semibold">{{ \Carbon\Carbon::parse($transaksi->tanggal_transaksi)->format('d M Y H:i') }}</div>
                </div>
                <div>
                    <span class="text-gray-600">Kasir:</span>
                    <div class="font-semibold">{{ $transaksi->user->name ?? '-' }}</div>
                </div>
                <div>
                    <span class="text-gray-600">Shift Kerja:</span>
                    <div class="font-semibold">{{ $transaksi->shiftKerja->nama_shift ?? '-' }}</div>
                </div>
                <div>
                    <span class="text-gray-600">Pelanggan:</span>
                    <div class="font-semibold">{{ $transaksi->pelanggan->nama_pelanggan ?? 'Umum' }}</div>
                </div>
                <div>
                    <span class="text-gray-600">Metode Pembayaran:</span>
                    <div class="font-semibold">{{ $transaksi->metodePembayaran->nama_metode ?? '-' }}</div>
                </div>
                <div>
                    <span class="text-gray-600">Status Pembayaran:</span>
                    <div>
                        <span class="px-2 py-1 rounded text-xs font-bold
                            {{ $transaksi->status_pembayaran === 'lunas' ? 'bg-green-100 text-green-700' : '' }}
                            {{ $transaksi->status_pembayaran === 'kasbon' ? 'bg-yellow-100 text-yellow-700' : '' }}
                            {{ $transaksi->status_pembayaran === 'cicilan' ? 'bg-orange-100 text-orange-700' : '' }}">
                            {{ strtoupper($transaksi->status_pembayaran) }}
                        </span>
                    </div>
                </div>
            </div>
        </x-filament::card>

        {{-- Daftar Barang --}}
        <x-filament::card>
            <div class="mb-4">
                <h3 class="text-lg font-semibold">Daftar Barang</h3>
            </div>
            <div class="overflow-auto rounded-lg border">
                <table class="w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-4 py-3 text-left">#</th>
                            <th class="px-4 py-3 text-left">Produk</th>
                            <th class="px-4 py-3 text-right">Harga Satuan</th>
                            <th class="px-4 py-3 text-center">Qty</th>
                            <th class="px-4 py-3 text-right">Subtotal</th>
                            <th class="px-4 py-3 text-right">Diskon</th>
                            <th class="px-4 py-3 text-right">Total</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse($transaksi->detailTransaksi as $i => $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-3">{{ $i + 1 }}</td>
                                <td class="px-4 py-3">
                                    <div class="font-medium">{{ $item->nama_produk ?? '-' }}</div>
                                    <div class="text-xs text-gray-500">{{ $item->kode_produk }}</div>
                                </td>
                                <td class="px-4 py-3 text-right">Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-center">
                                    <span class="font-semibold">{{ $item->jumlah }}</span> {{ $item->nama_satuan }}
                                </td>
                                <td class="px-4 py-3 text-right">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-red-600">
                                    @if($item->total_diskon > 0)
                                        -Rp {{ number_format($item->total_diskon, 0, ',', '.') }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right font-semibold">Rp {{ number_format($item->total_akhir, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center px-4 py-3">Tidak ada item</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::card>

        {{-- Ringkasan Pembayaran --}}
        <x-filament::card>
            <div class="mb-4">
                <h3 class="text-lg font-semibold">Ringkasan Pembayaran</h3>
            </div>
            <div class="space-y-2 max-w-md ml-auto">
                <div class="flex justify-between text-sm">
                    <span class="text-gray-600">Subtotal:</span>
                    <span class="font-semibold">Rp {{ number_format($transaksi->subtotal, 0, ',', '.') }}</span>
                </div>

                @if($transaksi->total_diskon_produk > 0)
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Diskon Produk:</span>
                        <span class="font-semibold text-red-600">-Rp {{ number_format($transaksi->total_diskon_produk, 0, ',', '.') }}</span>
                    </div>
                @endif

                @if($transaksi->total_diskon_kode > 0)
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">
                            Diskon Kode
                            @if($transaksi->kodeDiskon)
                                ({{ $transaksi->kodeDiskon->kode }})
                            @endif
                            :
                        </span>
                        <span class="font-semibold text-red-600">-Rp {{ number_format($transaksi->total_diskon_kode, 0, ',', '.') }}</span>
                    </div>
                @endif

                @if($transaksi->total_diskon > 0)
                    <div class="flex justify-between text-sm border-t pt-2">
                        <span class="text-gray-600">Total Diskon:</span>
                        <span class="font-semibold text-red-600">-Rp {{ number_format($transaksi->total_diskon, 0, ',', '.') }}</span>
                    </div>
                @endif

                <div class="flex justify-between text-sm">
                    <span class="text-gray-600">Total Akhir:</span>
                    <span class="font-semibold">Rp {{ number_format($transaksi->subtotal - $transaksi->total_diskon, 0, ',', '.') }}</span>
                </div>

                @if($transaksi->nilai_pajak > 0)
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">
                            PPN {{ $transaksi->pajakPpn ? $transaksi->pajakPpn->persen : 11 }}%:
                        </span>
                        <span class="font-semibold text-green-600">+Rp {{ number_format($transaksi->nilai_pajak, 0, ',', '.') }}</span>
                    </div>
                @endif

                <div class="flex justify-between text-lg font-bold border-t-2 pt-2">
                    <span>GRAND TOTAL:</span>
                    <span class="text-primary-600">Rp {{ number_format($transaksi->grand_total, 0, ',', '.') }}</span>
                </div>

                <div class="border-t pt-2 space-y-1">
                    <div class="flex justify-between text-sm">
                        <span class="text-gray-600">Uang Dibayarkan:</span>
                        <span class="font-semibold">Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}</span>
                    </div>

                    @if($transaksi->status_pembayaran === 'lunas')
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Kembalian:</span>
                            <span class="font-semibold text-green-600">Rp {{ number_format($transaksi->kembalian, 0, ',', '.') }}</span>
                        </div>
                    @else
                        <div class="flex justify-between text-sm">
                            <span class="text-gray-600">Kurang Pembayaran:</span>
                            <span class="font-semibold" style="color: #dc2626;">
                                Rp {{ number_format($transaksi->sisa_pembayaran, 0, ',', '.') }}
                            </span>
                        </div>
                    @endif
                </div>
            </div>
        </x-filament::card>

        {{-- History Pembayaran (jika kasbon/cicilan) --}}
        @if(in_array($transaksi->status_pembayaran, ['kasbon', 'cicilan']) && $transaksi->pembayaranKasbon->count() > 0)
            <x-filament::card>
                <div class="mb-4">
                    <h3 class="text-lg font-semibold">Riwayat Pembayaran</h3>
                </div>
                <div class="overflow-auto rounded-lg border">
                    <table class="w-full divide-y divide-gray-200 text-sm">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="px-4 py-3 text-left">#</th>
                                <th class="px-4 py-3 text-left">Tanggal</th>
                                <th class="px-4 py-3 text-right">Jumlah Bayar</th>
                                <th class="px-4 py-3 text-left">Metode</th>
                                <th class="px-4 py-3 text-left">Kasir</th>
                                <th class="px-4 py-3 text-left">Catatan</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-100">
                            @foreach($transaksi->pembayaranKasbon as $i => $bayar)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-3">{{ $i + 1 }}</td>
                                    <td class="px-4 py-3">{{ \Carbon\Carbon::parse($bayar->tanggal_bayar)->format('d M Y H:i') }}</td>
                                    <td class="px-4 py-3 text-right font-semibold">Rp {{ number_format($bayar->jumlah_bayar, 0, ',', '.') }}</td>
                                    <td class="px-4 py-3">{{ $bayar->metodePembayaran->nama_metode ?? '-' }}</td>
                                    <td class="px-4 py-3">{{ $bayar->user->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-gray-600">{{ $bayar->catatan ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </x-filament::card>
        @endif

        {{-- Tombol Kembali --}}
        <div class="flex justify-between items-center">
            <x-filament::button
                tag="a"
                :href="LaporanPenjualanHarian::getUrl()"
                icon="heroicon-o-arrow-left"
                color="gray"
            >
                Kembali ke Laporan
            </x-filament::button>

            <div class="text-sm text-gray-500">
                <strong>Total Item:</strong> {{ $transaksi->detailTransaksi->sum('jumlah') }} item
            </div>
        </div>
    </div>
</x-filament-panels::page>
