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

        @if($this->tab === 'stok_tersedia')
            {{-- Ringkasan Stok Tersedia --}}
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 w-full">
                <x-filament::card>
                    <div class="text-sm text-gray-600">Total Produk</div>
                    <div class="text-2xl font-bold text-primary-600">
                        {{ number_format($this->totalProduk) }}
                    </div>
                </x-filament::card>

                <x-filament::card>
                    <div class="text-sm text-gray-600">Total Nilai Stok</div>
                    <div class="text-2xl font-bold text-success-600">
                        Rp {{ number_format($this->totalNilaiStok, 0, ',', '.') }}
                    </div>
                </x-filament::card>

                <x-filament::card>
                    <div class="text-sm text-gray-600">Stok Habis</div>
                    <div class="text-2xl font-bold text-danger-600">
                        {{ number_format($this->stokHabis) }}
                    </div>
                </x-filament::card>

                <x-filament::card>
                    <div class="text-sm text-gray-600">Stok Menipis</div>
                    <div class="text-2xl font-bold text-warning-600">
                        {{ number_format($this->stokMenipis) }}
                    </div>
                </x-filament::card>
            </div>

            {{-- Tabel Stok Tersedia --}}
            <x-filament::card>
                <div class="mb-4">
                    <h3 class="text-lg font-semibold">Daftar Stok Produk</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full whitespace-nowrap text-sm table-auto border border-gray-200">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="p-3 border-b text-left">#</th>
                                <th class="p-3 border-b text-left">Kode</th>
                                <th class="p-3 border-b text-left">Nama Produk</th>
                                <th class="p-3 border-b text-left">Kategori</th>
                                <th class="p-3 border-b text-center">Stok</th>
                                <th class="p-3 border-b text-center">Min. Stok</th>
                                <th class="p-3 border-b text-right">Harga Beli</th>
                                <th class="p-3 border-b text-right">Nilai Stok</th>
                                <th class="p-3 border-b text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->stokTersedia as $i => $produk)
                                @php
                                    $nilaiStok = $produk->stok * $produk->harga_beli;
                                    $statusStok = $produk->stok == 0 ? 'habis' :
                                                 ($produk->stok < $produk->stok_minimum ? 'menipis' : 'aman');
                                @endphp
                                <tr class="border-b hover:bg-gray-50
                                    {{ $statusStok === 'habis' ? 'bg-red-50' : '' }}
                                    {{ $statusStok === 'menipis' ? 'bg-yellow-50' : '' }}">
                                    <td class="p-3">{{ $i + 1 }}</td>
                                    <td class="p-3 font-mono text-xs">{{ $produk->kode_produk }}</td>
                                    <td class="p-3">
                                        <div class="font-medium">{{ $produk->nama_produk }}</div>
                                        @if($produk->barcode)
                                            <div class="text-xs text-gray-500">{{ $produk->barcode }}</div>
                                        @endif
                                    </td>
                                    <td class="p-3">{{ $produk->kategoriProduk->nama_kategori ?? '-' }}</td>
                                    <td class="p-3 text-center">
                                        <span class="font-bold {{ $statusStok === 'habis' ? 'text-red-600' : ($statusStok === 'menipis' ? 'text-yellow-600' : 'text-green-600') }}">
                                            {{ number_format($produk->stok) }}
                                        </span>
                                        {{ $produk->satuan->nama_satuan ?? '' }}
                                    </td>
                                    <td class="p-3 text-center text-gray-600">
                                        {{ number_format($produk->stok_minimum) }}
                                    </td>
                                    <td class="p-3 text-right">
                                        Rp {{ number_format($produk->harga_beli, 0, ',', '.') }}
                                    </td>
                                    <td class="p-3 text-right font-semibold">
                                        Rp {{ number_format($nilaiStok, 0, ',', '.') }}
                                    </td>
                                    <td class="p-3 text-center">
                                        @if($statusStok === 'habis')
                                            <span class="px-2 py-1 bg-red-100 text-red-700 rounded text-xs font-semibold">
                                                HABIS
                                            </span>
                                        @elseif($statusStok === 'menipis')
                                            <span class="px-2 py-1 bg-yellow-100 text-yellow-700 rounded text-xs font-semibold">
                                                MENIPIS
                                            </span>
                                        @else
                                            <span class="px-2 py-1 bg-green-100 text-green-700 rounded text-xs font-semibold">
                                                AMAN
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center text-gray-500 p-4">Tidak ada data</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="mt-6 flex justify-end">
                        {{ $this->stokTersedia->links() }}
                    </div>
                </div>
            </x-filament::card>

        @else
            {{-- Ringkasan Mutasi Stok --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 w-full">
                <x-filament::card>
                    <div class="text-sm text-gray-600">Total Mutasi</div>
                    <div class="text-2xl font-bold text-primary-600">
                        {{ number_format($this->mutasiStok->count()) }}
                    </div>
                </x-filament::card>

                <x-filament::card>
                    <div class="text-sm text-gray-600">Total Stok Masuk</div>
                    <div class="text-2xl font-bold text-success-600">
                        {{ number_format($this->totalMasuk) }} Unit
                    </div>
                </x-filament::card>

                <x-filament::card>
                    <div class="text-sm text-gray-600">Total Stok Keluar</div>
                    <div class="text-2xl font-bold text-danger-600">
                        {{ number_format($this->totalKeluar) }} Unit
                    </div>
                </x-filament::card>
            </div>

            {{-- Tabel Mutasi Stok --}}
            <x-filament::card>
                <div class="mb-4">
                    <h3 class="text-lg font-semibold">Riwayat Mutasi Stok</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full whitespace-nowrap text-sm table-auto border border-gray-200">
                        <thead class="bg-gray-100">
                            <tr>
                                <th class="p-3 border-b text-left">#</th>
                                <th class="p-3 border-b text-left">Tanggal</th>
                                <th class="p-3 border-b text-center">Jenis</th>
                                <th class="p-3 border-b text-left">Kode</th>
                                <th class="p-3 border-b text-left">Produk</th>
                                <th class="p-3 border-b text-center">Jumlah</th>
                                <th class="p-3 border-b text-left">Keterangan</th>
                                <th class="p-3 border-b text-left">User</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->mutasiStok as $i => $mutasi)
                                <tr class="border-b hover:bg-gray-50">
                                    <td class="p-3">{{ $i + 1 }}</td>
                                    <td class="p-3">
                                        {{ \Carbon\Carbon::parse($mutasi['tanggal'])->format('d/m/Y H:i') }}
                                    </td>
                                    <td class="p-3 text-center">
                                        @if($mutasi['jenis'] === 'Masuk')
                                            <span class="px-2 py-1 bg-green-100 text-green-700 rounded text-xs font-semibold">
                                                ↓ MASUK
                                            </span>
                                        @else
                                            <span class="px-2 py-1 bg-red-100 text-red-700 rounded text-xs font-semibold">
                                                ↑ KELUAR
                                            </span>
                                        @endif
                                    </td>
                                    <td class="p-3 font-mono text-xs">{{ $mutasi['kode_produk'] }}</td>
                                    <td class="p-3">{{ $mutasi['produk'] }}</td>
                                    <td class="p-3 text-center">
                                        <span class="font-bold {{ $mutasi['jenis'] === 'Masuk' ? 'text-green-600' : 'text-red-600' }}">
                                            {{ $mutasi['jenis'] === 'Masuk' ? '+' : '-' }}{{ number_format($mutasi['jumlah']) }}
                                        </span>
                                        {{ $mutasi['satuan'] }}
                                    </td>
                                    <td class="p-3 text-xs text-gray-600">{{ $mutasi['keterangan'] }}</td>
                                    <td class="p-3">{{ $mutasi['user'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center text-gray-500 p-4">Tidak ada data</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    <div class="mt-6 flex justify-end">
                        {{ $this->mutasiStok->links() }}
                    </div>
                </div>
            </x-filament::card>
        @endif
    </div>
</x-filament-panels::page>
