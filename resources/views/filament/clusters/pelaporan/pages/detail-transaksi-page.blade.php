@php
    use App\Filament\Clusters\Pelaporan\Pages\LaporanPenjualanHarian;
@endphp

<x-filament-panels::page>
    <div class="space-y-4">
        <div class="text-xl font-bold">Detail Transaksi</div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div><strong>Nota:</strong> {{ $transaksi->nota_transaksi }}</div>
            <div><strong>Tanggal:</strong> {{ $transaksi->created_at->format('d M Y H:i') }}</div>
            <div><strong>Total Barang:</strong> {{ $transaksi->detailTransaksi->sum('jumlah') }} item</div>
            <div><strong>Kasir:</strong> {{ $transaksi->user->name ?? '-' }}</div>
            <div><strong>Total:</strong> Rp {{ number_format($transaksi->total_setelah_diskon, 0, ',', '.') }}</div>
            <div><strong>Metode Pembayaran:</strong> {{ $transaksi->metodePembayaran->nama_metode ?? '-' }}</div>
            <div><strong>Total Bayar:</strong> Rp {{ number_format($transaksi->total_bayar, 0, ',', '.') }}</div>
            <div><strong>Diskon:</strong> {{ $transaksi->diskon }}%</div>
            <div><strong>Kembalian:</strong> Rp {{ number_format($transaksi->total_bayar - $transaksi->total_setelah_diskon, 0, ',', '.') }}</div>
        </div>

        <div class="mt-6">
            <h3 class="text-lg font-semibold mb-2">Daftar Barang</h3>
            <div class="overflow-auto rounded-lg border">
                <table class="w-full divide-y divide-gray-200 text-sm">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-4 py-2 text-left">#</th>
                            <th class="px-4 py-2 text-left">Produk</th>
                            <th class="px-4 py-2 text-left">Harga</th>
                            <th class="px-4 py-2 text-left">Jumlah</th>
                            <th class="px-4 py-2 text-left">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-100">
                        @forelse($transaksi->detailTransaksi as $i => $item)
                            <tr>
                                <td class="px-4 py-2">{{ $i + 1 }}</td>
                                <td class="px-4 py-2">{{ $item->produk->nama_produk ?? '-' }}</td>
                                <td class="px-4 py-2">Rp {{ number_format($item->harga_satuan, 0, ',', '.') }}</td>
                                <td class="px-4 py-2">{{ $item->jumlah }}</td>
                                <td class="px-4 py-2">Rp {{ number_format($item->total_harga, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center px-4 py-2">Tidak ada item</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

        </div>

        <div class="mt-6">
            <x-filament::button
            tag="a"
            :href="LaporanPenjualanHarian::getUrl()"
            icon="heroicon-o-arrow-left">
                Kembali ke Laporan Transaksi
            </x-filament::button>
        </div>
    </div>
</x-filament-panels::page>
