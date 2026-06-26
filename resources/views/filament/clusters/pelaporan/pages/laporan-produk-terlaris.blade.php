<x-filament-panels::page>
    <div class="space-y-6">

        {{-- ======================== FILTER ======================== --}}
        <x-filament::card>
            <form wire:submit.prevent>
                {{ $this->form }}
            </form>
        </x-filament::card>

        {{-- ============================================================
             MODE: PRODUK TERLARIS
        ============================================================ --}}
        @if($this->mode === 'terlaris')

            {{-- Ringkasan --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-filament::card>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Total Produk Terjual</div>
                    <div class="text-2xl font-bold text-primary-600">{{ number_format($this->totalProdukTerjual) }} Produk</div>
                    <div class="text-xs text-gray-400 mt-1">{{ $this->namaSupplierActive }}</div>
                </x-filament::card>
                <x-filament::card>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Total Qty Keseluruhan</div>
                    <div class="text-2xl font-bold text-info-600">{{ number_format($this->totalQtyKeseluruhan) }} Unit</div>
                </x-filament::card>
                <x-filament::card>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Total Omzet Keseluruhan</div>
                    <div class="text-2xl font-bold text-success-600">
                        Rp {{ number_format($this->totalOmzetKeseluruhan, 0, ',', '.') }}
                    </div>
                </x-filament::card>
            </div>

            {{-- Tabel --}}
            <x-filament::card>
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-semibold">🔥 Produk Terlaris — {{ $this->namaSupplierActive }}</h3>
                    <x-filament::button wire:click="exportExcel" icon="heroicon-o-arrow-down-tray" color="gray" size="sm">
                        Download Laporan
                    </x-filament::button>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full whitespace-nowrap text-sm table-auto border border-gray-200 dark:border-gray-700">
                        <thead class="bg-gray-100 dark:bg-gray-800">
                            <tr>
                                <th class="p-3 border-b text-center" style="width:60px">Rank</th>
                                <th class="p-3 border-b text-left">Kode</th>
                                <th class="p-3 border-b text-left">Nama Produk</th>
                                <th class="p-3 border-b text-center">Transaksi</th>
                                <th class="p-3 border-b text-center">Total Qty</th>
                                <th class="p-3 border-b text-right">Harga Rata-rata</th>
                                <th class="p-3 border-b text-right">Total Omzet</th>
                                <th class="p-3 border-b text-center">% Omzet</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($this->produkTerlaris as $i => $item)
                                @php
                                    $kontribusi = $this->totalOmzetKeseluruhan > 0
                                        ? ($item->total_omzet / $this->totalOmzetKeseluruhan) * 100 : 0;
                                @endphp
                                <tr class="border-b hover:bg-gray-50 dark:hover:bg-gray-800/50 {{ $i < 3 ? 'bg-yellow-50 dark:bg-yellow-900/10' : '' }}">
                                    <td class="p-3 text-center">
                                        @if($i === 0) <span class="text-2xl">🥇</span>
                                        @elseif($i === 1) <span class="text-2xl">🥈</span>
                                        @elseif($i === 2) <span class="text-2xl">🥉</span>
                                        @else <span class="font-bold text-gray-500">{{ $i + 1 }}</span>
                                        @endif
                                    </td>
                                    <td class="p-3 font-mono text-xs text-gray-500">{{ $item->kode_produk }}</td>
                                    <td class="p-3 font-medium">{{ $item->nama_produk }}</td>
                                    <td class="p-3 text-center">
                                        <span class="px-2 py-1 bg-blue-100 text-blue-700 dark:bg-blue-900/30 dark:text-blue-300 rounded text-xs font-semibold">
                                            {{ number_format($item->jumlah_transaksi) }}×
                                        </span>
                                    </td>
                                    <td class="p-3 text-center font-bold text-primary-600">{{ number_format($item->total_qty) }}</td>
                                    <td class="p-3 text-right text-gray-500">Rp {{ number_format($item->harga_rata_rata, 0, ',', '.') }}</td>
                                    <td class="p-3 text-right font-bold text-success-600">Rp {{ number_format($item->total_omzet, 0, ',', '.') }}</td>
                                    <td class="p-3 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <div class="w-20 bg-gray-200 dark:bg-gray-700 rounded-full h-2">
                                                <div class="bg-success-500 h-2 rounded-full" style="width:{{ min($kontribusi, 100) }}%"></div>
                                            </div>
                                            <span class="text-xs font-semibold text-gray-600 dark:text-gray-300">{{ number_format($kontribusi, 1) }}%</span>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="8" class="text-center text-gray-400 p-6">Tidak ada data penjualan pada periode ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </x-filament::card>

            {{-- Insight terlaris --}}
            @if($this->produkTerlaris->isNotEmpty())
                <x-filament::card>
                    <h3 class="text-lg font-semibold mb-3">📊 Insight</h3>
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                        @php
                            $top1 = $this->produkTerlaris->first();
                            $top3Omzet = $this->produkTerlaris->take(3)->sum('total_omzet');
                            $kontribusiTop3 = $this->totalOmzetKeseluruhan > 0
                                ? ($top3Omzet / $this->totalOmzetKeseluruhan) * 100 : 0;
                        @endphp
                        <div class="p-4 bg-yellow-50 dark:bg-yellow-900/20 rounded-lg border border-yellow-200 dark:border-yellow-800">
                            <div class="font-semibold text-yellow-800 dark:text-yellow-300 mb-1">🏆 Produk Terlaris #1</div>
                            <div class="text-yellow-900 dark:text-yellow-200">
                                <strong>{{ $top1->nama_produk }}</strong> dengan
                                <strong>{{ number_format($top1->total_qty) }} unit</strong> terjual
                            </div>
                        </div>
                        <div class="p-4 bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800">
                            <div class="font-semibold text-blue-800 dark:text-blue-300 mb-1">📈 Top 3 Kontribusi</div>
                            <div class="text-blue-900 dark:text-blue-200">
                                Top 3 produk berkontribusi <strong>{{ number_format($kontribusiTop3, 1) }}%</strong> dari total omzet
                            </div>
                        </div>
                    </div>
                </x-filament::card>
            @endif

        {{-- ============================================================
             MODE: PRODUK JARANG TERJUAL
        ============================================================ --}}
        @elseif($this->mode === 'jarang')

            @php $jarangList = $this->produkJarangTerjual; @endphp

            {{-- Ringkasan --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-filament::card>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Produk Jarang Terjual</div>
                    <div class="text-2xl font-bold text-amber-600">{{ number_format($this->totalJarang) }} Produk</div>
                    <div class="text-xs text-gray-400 mt-1">{{ $this->namaSupplierActive }}</div>
                </x-filament::card>
                <x-filament::card>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Total Terjual (Periode)</div>
                    <div class="text-2xl font-bold text-gray-700 dark:text-gray-200">
                        {{ number_format($jarangList->sum('total_qty')) }} Unit
                    </div>
                </x-filament::card>
                <x-filament::card>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Produk Perlu Evaluasi Restok</div>
                    <div class="text-2xl font-bold text-red-600">
                        {{ $jarangList->filter(fn($i) => ($i->analisa['level'] ?? '') === 'danger')->count() }} Produk
                    </div>
                    <div class="text-xs text-gray-400 mt-1">Stok berlebih vs permintaan</div>
                </x-filament::card>
            </div>

            {{-- Tabel + Export --}}
            <x-filament::card>
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-lg font-semibold">📉 Produk Jarang Terjual — {{ $this->namaSupplierActive }}</h3>
                        <p class="text-xs text-gray-400 mt-0.5">
                            Produk yang terjual di bawah rata-rata pada periode ini. Anjuran restok berdasarkan histori 90 hari.
                        </p>
                    </div>
                    <x-filament::button wire:click="exportExcelJarang" icon="heroicon-o-arrow-down-tray" color="gray" size="sm">
                        Download Laporan
                    </x-filament::button>
                </div>

                @if($jarangList->isEmpty())
                    <div class="text-center text-gray-400 py-8">Tidak ada produk jarang terjual pada periode &amp; filter ini.</div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm border border-gray-200 dark:border-gray-700" style="min-width: 900px">
                            <thead style="background-color: #d97706; color: #ffffff;">
                                <tr>
                                    <th class="p-3 text-center" style="width:50px; border-bottom: 1px solid #b45309;">No</th>
                                    <th class="p-3 text-left border-b border-amber-700">Kode</th>
                                    <th class="p-3 text-left border-b border-amber-700">Nama Produk</th>
                                    <th class="p-3 text-left border-b border-amber-700">Supplier</th>
                                    <th class="p-3 text-center border-b border-amber-700">Terjual<br><span class="text-xs font-normal">(periode)</span></th>
                                    <th class="p-3 text-center border-b border-amber-700">Rata-rata<br><span class="text-xs font-normal">/hari</span></th>
                                    <th class="p-3 text-center border-b border-amber-700">Proyeksi<br><span class="text-xs font-normal">30 hari</span></th>
                                    <th class="p-3 text-center border-b border-amber-700">Stok<br><span class="text-xs font-normal">saat ini</span></th>
                                    <th class="p-3 text-center border-b border-amber-700">Biasa<br><span class="text-xs font-normal">restok/order</span></th>
                                    <th class="p-3 text-center border-b border-amber-700">Anjuran<br><span class="text-xs font-normal">restok</span></th>
                                    <th class="p-3 text-center border-b border-amber-700">Est. Habis</th>
                                    <th class="p-3 text-left border-b border-amber-700" style="min-width:280px">Analisa & Rekomendasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($jarangList as $i => $item)
                                    @php
                                        $isKritis = ($item->analisa['level'] ?? '') === 'danger';
                                        $rowBg = $isKritis
                                            ? ($i % 2 === 0 ? 'bg-red-50 dark:bg-red-900/10' : 'bg-red-100/60 dark:bg-red-900/20')
                                            : ($i % 2 === 0 ? 'bg-white dark:bg-gray-900' : 'bg-amber-50/50 dark:bg-amber-900/5');
                                    @endphp
                                    <tr class="border-b dark:border-gray-700 hover:bg-amber-50 dark:hover:bg-amber-900/10 {{ $rowBg }}">
                                        <td class="p-3 text-center text-gray-500 font-medium">{{ $i + 1 }}</td>
                                        <td class="p-3 font-mono text-xs text-gray-500 whitespace-nowrap">{{ $item->kode_produk ?? '-' }}</td>
                                        <td class="p-3 font-medium text-gray-800 dark:text-gray-100">
                                            {{ $item->nama_produk }}
                                            @if($isKritis)
                                                <span class="ml-1 text-xs px-1.5 py-0.5 bg-red-100 text-red-700 dark:bg-red-900/40 dark:text-red-300 rounded">Kritis</span>
                                            @endif
                                        </td>
                                        <td class="p-3 text-xs text-gray-500 whitespace-nowrap">{{ $item->supplier_name }}</td>
                                        <td class="p-3 text-center font-bold text-amber-700 dark:text-amber-400">
                                            {{ number_format($item->total_qty) }}
                                            <div class="text-xs font-normal text-gray-400">{{ $item->satuan }}</div>
                                        </td>
                                        <td class="p-3 text-center text-gray-600 dark:text-gray-300">
                                            {{ $item->rata_jual_per_hari }}
                                            <div class="text-xs text-gray-400">{{ $item->satuan }}/hr</div>
                                        </td>
                                        <td class="p-3 text-center text-blue-600 dark:text-blue-400 font-medium">
                                            {{ number_format($item->proyeksi_jual_30_hari) }}
                                            <div class="text-xs font-normal text-gray-400">{{ $item->satuan }}</div>
                                        </td>
                                        <td class="p-3 text-center font-bold {{ $item->stok_saat_ini > 0 ? 'text-gray-700 dark:text-gray-200' : 'text-gray-400' }}">
                                            {{ number_format($item->stok_saat_ini) }}
                                            <div class="text-xs font-normal text-gray-400">{{ $item->satuan }}</div>
                                        </td>
                                        <td class="p-3 text-center text-gray-500">
                                            @if($item->rata_restok_per_kali > 0)
                                                {{ number_format($item->rata_restok_per_kali) }}
                                                <div class="text-xs text-gray-400">{{ $item->satuan }}</div>
                                            @else
                                                <span class="text-gray-300">—</span>
                                            @endif
                                        </td>
                                        <td class="p-3 text-center">
                                            @if($item->batas_aman_restok > 0)
                                                <span class="font-bold {{ $isKritis ? 'text-red-600 dark:text-red-400' : 'text-amber-600 dark:text-amber-400' }}">
                                                    {{ number_format($item->batas_aman_restok) }}
                                                </span>
                                                <div class="text-xs text-gray-400">{{ $item->satuan }}/order</div>
                                            @else
                                                <span class="text-xs text-gray-400">—</span>
                                            @endif
                                        </td>
                                        <td class="p-3 text-center text-xs {{ $item->perkiraan_habis_days !== null && $item->perkiraan_habis_days > 60 ? 'text-red-600 dark:text-red-400 font-semibold' : 'text-gray-500' }}">
                                            @if($item->perkiraan_habis_days !== null)
                                                ±{{ $item->perkiraan_habis_days }} hari
                                            @else
                                                —
                                            @endif
                                        </td>
                                        <td class="p-3">
                                            {{-- Analisa --}}
                                            @foreach($item->analisa['pesan'] as $p)
                                                <p class="text-xs text-gray-600 dark:text-gray-400 mb-0.5">• {{ $p }}</p>
                                            @endforeach
                                            {{-- Rekomendasi --}}
                                            @foreach($item->analisa['rekomendasi'] as $r)
                                                <p class="text-xs font-medium text-amber-700 dark:text-amber-400 mt-1">{{ $r }}</p>
                                            @endforeach
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::card>

        {{-- ============================================================
             MODE: PRODUK TIDAK LAKU
        ============================================================ --}}
        @elseif($this->mode === 'tidak_laku')

            @php $tidakLakuList = $this->produkTidakLaku; @endphp

            {{-- Ringkasan --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <x-filament::card>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Produk Tidak Laku</div>
                    <div class="text-2xl font-bold text-red-600">{{ number_format($this->totalTidakLaku) }} Produk</div>
                    <div class="text-xs text-gray-400 mt-1">{{ $this->namaSupplierActive }}</div>
                </x-filament::card>
                <x-filament::card>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Total Stok Tertahan</div>
                    <div class="text-2xl font-bold text-orange-600">
                        {{ number_format($tidakLakuList->sum('stok_saat_ini')) }} Unit
                    </div>
                    <div class="text-xs text-gray-400 mt-1">Stok tidak bergerak pada periode ini</div>
                </x-filament::card>
                <x-filament::card>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Masih Ada Stok</div>
                    <div class="text-2xl font-bold text-gray-700 dark:text-gray-200">
                        {{ $tidakLakuList->filter(fn($i) => $i->stok_saat_ini > 0)->count() }} Produk
                    </div>
                    <div class="text-xs text-gray-400 mt-1">Perlu promosi / evaluasi</div>
                </x-filament::card>
            </div>

            {{-- Tabel + Export --}}
            <x-filament::card>
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h3 class="text-lg font-semibold">⚠️ Produk Tidak Laku — {{ $this->namaSupplierActive }}</h3>
                        <p class="text-xs text-gray-400 mt-0.5">
                            Produk aktif yang tidak terjual sama sekali pada periode ini. Anjuran bersifat informatif.
                        </p>
                    </div>
                    <x-filament::button wire:click="exportExcelTidakLaku" icon="heroicon-o-arrow-down-tray" color="gray" size="sm">
                        Download Laporan
                    </x-filament::button>
                </div>

                @if($tidakLakuList->isEmpty())
                    <div class="text-center text-gray-400 py-8">
                        🎉 Semua produk terjual pada periode ini. Tidak ada produk tidak laku.
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm border border-gray-200 dark:border-gray-700" style="min-width: 800px">
                            <thead style="background-color: #dc2626; color: #ffffff;">
                                <tr>
                                    <th class="p-3 text-center" style="width:50px; border-bottom: 1px solid #b91c1c;">No</th>
                                    <th class="p-3 text-left border-b border-red-700">Kode</th>
                                    <th class="p-3 text-left border-b border-red-700">Nama Produk</th>
                                    <th class="p-3 text-left border-b border-red-700">Supplier</th>
                                    <th class="p-3 text-center border-b border-red-700">Harga Jual</th>
                                    <th class="p-3 text-center border-b border-red-700">Stok<br><span class="text-xs font-normal">saat ini</span></th>
                                    <th class="p-3 text-center border-b border-red-700">Biasa<br><span class="text-xs font-normal">restok/order</span></th>
                                    <th class="p-3 text-center border-b border-red-700">Frekuensi Restok<br><span class="text-xs font-normal">(90 hari)</span></th>
                                    <th class="p-3 text-center border-b border-red-700">Anjuran<br><span class="text-xs font-normal">restok</span></th>
                                    <th class="p-3 text-left border-b border-red-700" style="min-width:300px">Analisa & Rekomendasi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($tidakLakuList as $i => $item)
                                    @php
                                        $rowBg = $i % 2 === 0
                                            ? 'bg-white dark:bg-gray-900'
                                            : 'bg-red-50/50 dark:bg-red-900/5';
                                    @endphp
                                    <tr class="border-b dark:border-gray-700 hover:bg-red-50 dark:hover:bg-red-900/10 {{ $rowBg }}">
                                        <td class="p-3 text-center text-gray-500 font-medium">{{ $i + 1 }}</td>
                                        <td class="p-3 font-mono text-xs text-gray-500 whitespace-nowrap">{{ $item->kode_produk ?? '-' }}</td>
                                        <td class="p-3 font-medium text-gray-800 dark:text-gray-100">{{ $item->nama_produk }}</td>
                                        <td class="p-3 text-xs text-gray-500 whitespace-nowrap">{{ $item->supplier_name }}</td>
                                        <td class="p-3 text-center text-gray-600 dark:text-gray-300 whitespace-nowrap">
                                            Rp {{ number_format($item->harga_rata_rata, 0, ',', '.') }}
                                        </td>
                                        <td class="p-3 text-center font-bold {{ $item->stok_saat_ini > 0 ? 'text-orange-600 dark:text-orange-400' : 'text-gray-400' }}">
                                            {{ number_format($item->stok_saat_ini) }}
                                            <div class="text-xs font-normal text-gray-400">{{ $item->satuan }}</div>
                                        </td>
                                        <td class="p-3 text-center text-gray-500">
                                            @if($item->rata_restok_per_kali > 0)
                                                {{ number_format($item->rata_restok_per_kali) }}
                                                <div class="text-xs text-gray-400">{{ $item->satuan }}</div>
                                            @else
                                                <span class="text-gray-300">—</span>
                                            @endif
                                        </td>
                                        <td class="p-3 text-center text-gray-500">
                                            @if($item->jumlah_restok_90_hari > 0)
                                                {{ $item->jumlah_restok_90_hari }}×
                                            @else
                                                <span class="text-gray-300">—</span>
                                            @endif
                                        </td>
                                        <td class="p-3 text-center">
                                            <span class="font-bold text-red-600 dark:text-red-400 text-sm">STOP</span>
                                            <div class="text-xs text-gray-400">sampai stok habis</div>
                                        </td>
                                        <td class="p-3">
                                            @foreach($item->analisa['pesan'] as $p)
                                                <p class="text-xs text-gray-600 dark:text-gray-400 mb-0.5">• {{ $p }}</p>
                                            @endforeach
                                            @foreach($item->analisa['rekomendasi'] as $r)
                                                <p class="text-xs font-medium text-red-700 dark:text-red-400 mt-1">{{ $r }}</p>
                                            @endforeach
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-filament::card>

        @endif

    </div>
</x-filament-panels::page>
