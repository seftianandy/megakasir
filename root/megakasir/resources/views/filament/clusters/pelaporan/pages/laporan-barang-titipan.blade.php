<x-filament-panels::page>
    <div class="space-y-6">

        {{-- ── Filter ────────────────────────────────────────────────────── --}}
        <x-filament::card>
            <div class="space-y-4">
                {{ $this->form }}
                <p class="text-xs text-gray-500">Data diperbarui otomatis ketika filter diubah.</p>
            </div>
        </x-filament::card>

        {{-- ── Kartu ringkasan ─────────────────────────────────────────── --}}
        <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-7 gap-4">
            <x-filament::card class="col-span-1">
                <div class="text-xs text-gray-500">Total Periode</div>
                <div class="text-2xl font-bold text-primary-600">
                    {{ number_format($this->totalPenitipan) }}
                </div>
            </x-filament::card>

            <x-filament::card class="col-span-1">
                <div class="text-xs text-gray-500">Total Dititip</div>
                <div class="text-2xl font-bold text-gray-700">
                    {{ number_format($this->totalItemTitip) }}
                    <span class="text-sm font-normal">pcs</span>
                </div>
            </x-filament::card>

            <x-filament::card class="col-span-1">
                <div class="text-xs text-gray-500">Total Terjual</div>
                <div class="text-2xl font-bold text-success-600">
                    {{ number_format($this->totalItemTerjual) }}
                    <span class="text-sm font-normal">pcs</span>
                </div>
            </x-filament::card>

            <x-filament::card class="col-span-1">
                <div class="text-xs text-gray-500">Sisa Stok</div>
                <div class="text-2xl font-bold text-warning-600">
                    {{ number_format($this->totalItemSisa) }}
                    <span class="text-sm font-normal">pcs</span>
                </div>
            </x-filament::card>

            <x-filament::card class="col-span-1">
                <div class="text-xs text-gray-500">Total Omzet</div>
                <div class="text-xl font-bold text-blue-600">
                    Rp {{ number_format($this->totalOmzet, 0, ',', '.') }}
                </div>
            </x-filament::card>

            <x-filament::card class="col-span-1">
                <div class="text-xs text-gray-500">Keuntungan Toko</div>
                <div class="text-xl font-bold text-success-600">
                    Rp {{ number_format($this->totalKeuntunganToko, 0, ',', '.') }}
                </div>
            </x-filament::card>

            <x-filament::card class="col-span-1">
                <div class="text-xs text-gray-500">Hak Penjual</div>
                <div class="text-xl font-bold text-warning-600">
                    Rp {{ number_format($this->totalHakPenjual, 0, ',', '.') }}
                </div>
            </x-filament::card>
        </div>

        {{-- ── Ringkasan per penjual ────────────────────────────────────── --}}
        <x-filament::card>
            <div class="mb-4">
                <h3 class="text-lg font-semibold">Ringkasan per Penjual</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm whitespace-nowrap border border-gray-200">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="p-3 border-b text-left">#</th>
                            <th class="p-3 border-b text-left">Penjual</th>
                            <th class="p-3 border-b text-left">No. HP</th>
                            <th class="p-3 border-b text-center">Periode</th>
                            <th class="p-3 border-b text-right">Dititip</th>
                            <th class="p-3 border-b text-right">Terjual</th>
                            <th class="p-3 border-b text-right">Sisa</th>
                            <th class="p-3 border-b text-right">Omzet</th>
                            <th class="p-3 border-b text-right">Untung Toko</th>
                            <th class="p-3 border-b text-right">Hak Penjual</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->ringkasanPerPenjual as $i => $row)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="p-3 text-gray-500">{{ $i + 1 }}</td>
                                <td class="p-3 font-semibold">{{ $row['nama_penjual'] }}</td>
                                <td class="p-3 text-gray-500">{{ $row['no_hp'] }}</td>
                                <td class="p-3 text-center">
                                    <span class="px-2 py-0.5 rounded bg-gray-100 text-gray-700 text-xs font-medium">
                                        {{ $row['jumlah_periode'] }}x
                                    </span>
                                </td>
                                <td class="p-3 text-right">{{ number_format($row['total_titip']) }}</td>
                                <td class="p-3 text-right font-semibold text-success-600">{{ number_format($row['total_terjual']) }}</td>
                                <td class="p-3 text-right text-warning-600">{{ number_format($row['total_sisa']) }}</td>
                                <td class="p-3 text-right">Rp {{ number_format($row['total_omzet'], 0, ',', '.') }}</td>
                                <td class="p-3 text-right font-semibold text-success-600">
                                    Rp {{ number_format($row['total_keuntungan'], 0, ',', '.') }}
                                </td>
                                <td class="p-3 text-right text-warning-600">
                                    Rp {{ number_format($row['total_hak_penjual'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="10" class="text-center text-gray-500 p-6">
                                    Tidak ada data pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                    @if ($this->ringkasanPerPenjual->isNotEmpty())
                        <tfoot class="bg-gray-100 font-bold">
                            <tr>
                                <td colspan="4" class="p-3 text-right">TOTAL:</td>
                                <td class="p-3 text-right">{{ number_format($this->totalItemTitip) }}</td>
                                <td class="p-3 text-right text-success-600">{{ number_format($this->totalItemTerjual) }}</td>
                                <td class="p-3 text-right text-warning-600">{{ number_format($this->totalItemSisa) }}</td>
                                <td class="p-3 text-right">Rp {{ number_format($this->totalOmzet, 0, ',', '.') }}</td>
                                <td class="p-3 text-right text-success-600">Rp {{ number_format($this->totalKeuntunganToko, 0, ',', '.') }}</td>
                                <td class="p-3 text-right text-warning-600">Rp {{ number_format($this->totalHakPenjual, 0, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </x-filament::card>

        {{-- ── Detail per periode ───────────────────────────────────────── --}}
        <x-filament::card>
            <div class="mb-4">
                <h3 class="text-lg font-semibold">Detail per Periode</h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm whitespace-nowrap border border-gray-200">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="p-3 border-b text-left">Kode</th>
                            <th class="p-3 border-b text-left">Penjual</th>
                            <th class="p-3 border-b text-center">Tgl Titip</th>
                            <th class="p-3 border-b text-center">Tgl Selesai</th>
                            <th class="p-3 border-b text-center">Status</th>
                            <th class="p-3 border-b text-center">Jenis Produk</th>
                            <th class="p-3 border-b text-right">Dititip</th>
                            <th class="p-3 border-b text-right">Terjual</th>
                            <th class="p-3 border-b text-right">Sisa</th>
                            <th class="p-3 border-b text-right">Omzet</th>
                            <th class="p-3 border-b text-right">Untung Toko</th>
                            <th class="p-3 border-b text-right">Hak Penjual</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($this->detailPerPeriode as $row)
                            <tr class="border-b hover:bg-gray-50">
                                <td class="p-3 font-mono text-xs font-semibold">{{ $row['kode'] }}</td>
                                <td class="p-3">{{ $row['penjual'] }}</td>
                                <td class="p-3 text-center text-gray-600">{{ $row['tanggal_titip'] }}</td>
                                <td class="p-3 text-center text-gray-500">{{ $row['tanggal_selesai'] ?: '-' }}</td>
                                <td class="p-3 text-center">
                                    <span class="px-2 py-0.5 rounded text-xs font-semibold
                                        {{ $row['status'] === 'berjalan' ? 'bg-warning-100 text-warning-700' : '' }}
                                        {{ $row['status'] === 'selesai'  ? 'bg-success-100 text-success-700' : '' }}
                                        {{ $row['status'] === 'draft'    ? 'bg-gray-100 text-gray-600'       : '' }}">
                                        {{ $row['status_label'] }}
                                    </span>
                                </td>
                                <td class="p-3 text-center">{{ $row['jenis_produk'] }}</td>
                                <td class="p-3 text-right">{{ number_format($row['total_titip']) }}</td>
                                <td class="p-3 text-right font-semibold text-success-600">{{ number_format($row['total_terjual']) }}</td>
                                <td class="p-3 text-right text-warning-600">{{ number_format($row['total_sisa']) }}</td>
                                <td class="p-3 text-right">Rp {{ number_format($row['omzet'], 0, ',', '.') }}</td>
                                <td class="p-3 text-right font-semibold text-success-600">
                                    Rp {{ number_format($row['keuntungan_toko'], 0, ',', '.') }}
                                </td>
                                <td class="p-3 text-right text-warning-600">
                                    Rp {{ number_format($row['hak_penjual'], 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="text-center text-gray-500 p-6">
                                    Tidak ada data pada periode ini.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::card>

        {{-- ── Catatan ──────────────────────────────────────────────────── --}}
        <x-filament::card>
            <div class="text-sm text-gray-600 space-y-2">
                <p class="font-semibold">Catatan:</p>
                <ul class="list-disc ml-5 space-y-1">
                    <li>Omzet = Harga Jual × Jumlah Terjual</li>
                    <li>Keuntungan Toko = Keuntungan per item × Jumlah Terjual</li>
                    <li>Hak Penjual = Harga Jual − Keuntungan Toko (per item) × Jumlah Terjual</li>
                    <li>Sisa barang yang belum terjual tidak masuk hitungan hak penjual sampai periode diselesaikan.</li>
                    <li>Filter berdasarkan <strong>tanggal titip</strong>, bukan tanggal selesai.</li>
                </ul>
            </div>
        </x-filament::card>

    </div>
</x-filament-panels::page>
