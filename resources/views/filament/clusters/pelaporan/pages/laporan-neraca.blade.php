<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Filter Tanggal --}}
        <x-filament::card>
            <div class="space-y-4">
                {{-- Input tanggal --}}
                <div>
                    {{ $this->form }}
                </div>

                {{-- Keterangan --}}
                <div class="text-xs text-gray-500">
                    Neraca Komparatif menampilkan posisi keuangan pada <strong>tanggal mulai</strong> dan <strong>tanggal akhir</strong> periode yang dipilih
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

        {{-- Status Neraca --}}
        @if($this->neracaBalance)
            <x-filament::card class="bg-green-50 border-green-200">
                <div class="flex items-center gap-3">
                    <div class="text-3xl">✅</div>
                    <div>
                        <div class="font-bold text-green-800">Neraca Seimbang (Balance)</div>
                        <div class="text-sm text-green-700">Total Aktiva = Total Passiva</div>
                    </div>
                </div>
            </x-filament::card>
        @else
            <x-filament::card class="bg-red-50 border-red-200">
                <div class="flex items-center gap-3">
                    <div class="text-3xl">⚠️</div>
                    <div>
                        <div class="font-bold text-red-800">Neraca Tidak Seimbang</div>
                        <div class="text-sm text-red-700">
                            Selisih: Rp {{ number_format(abs($this->selisih), 0, ',', '.') }}
                            ({{ $this->selisih > 0 ? 'Aktiva lebih besar' : 'Passiva lebih besar' }})
                        </div>
                    </div>
                </div>
            </x-filament::card>
        @endif

        {{-- Laporan Neraca Komparatif --}}
        @php
            $awal = $this->awal;
            $akhir = $this->akhir;
            $rp = fn ($v) => 'Rp ' . number_format((float) $v, 0, ',', '.');
            // Laba ditahan murni (tanpa laba berjalan, agar tidak dobel)
            $ldMurniAwal = $awal['laba_ditahan'] - $awal['laba_berjalan'];
            $ldMurniAkhir = $akhir['laba_ditahan'] - $akhir['laba_berjalan'];
            $lblMulai = \Carbon\Carbon::parse($this->tanggalMulai)->format('d M Y');
            $lblAkhir = \Carbon\Carbon::parse($this->tanggalAkhir)->format('d M Y');
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- ASET --}}
            <x-filament::card>
                <div class="mb-4 pb-3 border-b">
                    <h3 class="text-xl font-bold text-blue-800">📊 ASET</h3>
                    <p class="text-xs text-gray-600 mt-1">Posisi per {{ $lblMulai }} dan {{ $lblAkhir }}</p>
                </div>

                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-gray-500">
                            <th class="text-left font-medium py-1">Uraian</th>
                            <th class="text-right font-medium py-1">Per {{ $lblMulai }}</th>
                            <th class="text-right font-medium py-1">Per {{ $lblAkhir }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td class="pt-3 pb-1 font-semibold text-blue-800" colspan="3">Aset Lancar</td></tr>
                        <tr>
                            <td class="py-1 pl-3 text-gray-700">Kas</td>
                            <td class="py-1 text-right">{{ $rp($awal['kas']) }}</td>
                            <td class="py-1 text-right font-medium">{{ $rp($akhir['kas']) }}</td>
                        </tr>
                        <tr>
                            <td class="py-1 pl-3 text-gray-700">Piutang Dagang</td>
                            <td class="py-1 text-right">{{ $rp($awal['piutang']) }}</td>
                            <td class="py-1 text-right font-medium">{{ $rp($akhir['piutang']) }}</td>
                        </tr>
                        <tr>
                            <td class="py-1 pl-3 text-gray-700">Persediaan Barang</td>
                            <td class="py-1 text-right">{{ $rp($awal['persediaan_barang']) }}</td>
                            <td class="py-1 text-right font-medium">{{ $rp($akhir['persediaan_barang']) }}</td>
                        </tr>
                        <tr class="border-t border-blue-200 font-bold text-blue-800">
                            <td class="py-1">Total Aset Lancar</td>
                            <td class="py-1 text-right">{{ $rp($awal['total_aktiva_lancar']) }}</td>
                            <td class="py-1 text-right">{{ $rp($akhir['total_aktiva_lancar']) }}</td>
                        </tr>
                        <tr><td class="pt-3 pb-1 font-semibold text-blue-800" colspan="3">Aset Tetap</td></tr>
                        <tr>
                            <td class="py-1 pl-3 text-gray-700">Peralatan & Aset Tetap</td>
                            <td class="py-1 text-right">{{ $rp($awal['aktiva_tetap']) }}</td>
                            <td class="py-1 text-right font-medium">{{ $rp($akhir['aktiva_tetap']) }}</td>
                        </tr>
                        <tr class="border-t-2 border-blue-500 bg-blue-50 font-bold text-blue-900">
                            <td class="py-2">TOTAL ASET</td>
                            <td class="py-2 text-right">{{ $rp($awal['total_aktiva']) }}</td>
                            <td class="py-2 text-right text-base">{{ $rp($akhir['total_aktiva']) }}</td>
                        </tr>
                    </tbody>
                </table>
            </x-filament::card>

            {{-- LIABILITAS & EKUITAS --}}
            <x-filament::card>
                <div class="mb-4 pb-3 border-b">
                    <h3 class="text-xl font-bold text-green-800">📊 LIABILITAS & EKUITAS</h3>
                    <p class="text-xs text-gray-600 mt-1">Posisi per {{ $lblMulai }} dan {{ $lblAkhir }}</p>
                </div>

                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b text-gray-500">
                            <th class="text-left font-medium py-1">Uraian</th>
                            <th class="text-right font-medium py-1">Per {{ $lblMulai }}</th>
                            <th class="text-right font-medium py-1">Per {{ $lblAkhir }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr><td class="pt-3 pb-1 font-semibold text-red-800" colspan="3">Liabilitas</td></tr>
                        <tr>
                            <td class="py-1 pl-3 text-gray-700">Utang Dagang</td>
                            <td class="py-1 text-right">{{ $rp($awal['utang']) }}</td>
                            <td class="py-1 text-right font-medium">{{ $rp($akhir['utang']) }}</td>
                        </tr>
                        <tr class="border-t border-red-200 font-bold text-red-800">
                            <td class="py-1">Total Liabilitas</td>
                            <td class="py-1 text-right">{{ $rp($awal['total_kewajiban']) }}</td>
                            <td class="py-1 text-right">{{ $rp($akhir['total_kewajiban']) }}</td>
                        </tr>
                        <tr><td class="pt-3 pb-1 font-semibold text-green-800" colspan="3">Ekuitas</td></tr>
                        <tr>
                            <td class="py-1 pl-3 text-gray-700">Modal Pemilik</td>
                            <td class="py-1 text-right">{{ $rp($awal['modal_awal']) }}</td>
                            <td class="py-1 text-right font-medium">{{ $rp($akhir['modal_awal']) }}</td>
                        </tr>
                        <tr>
                            <td class="py-1 pl-3 text-gray-700">Laba Ditahan</td>
                            <td class="py-1 text-right">{{ $rp($ldMurniAwal) }}</td>
                            <td class="py-1 text-right font-medium">{{ $rp($ldMurniAkhir) }}</td>
                        </tr>
                        <tr>
                            <td class="py-1 pl-3 text-gray-700">Laba Tahun Berjalan</td>
                            <td class="py-1 text-right text-green-600">{{ $rp($awal['laba_berjalan']) }}</td>
                            <td class="py-1 text-right font-medium text-green-600">{{ $rp($akhir['laba_berjalan']) }}</td>
                        </tr>
                        @if($awal['penarikan_modal'] > 0 || $akhir['penarikan_modal'] > 0)
                            <tr>
                                <td class="py-1 pl-3 text-gray-700">Penarikan Modal</td>
                                <td class="py-1 text-right text-red-600">-{{ $rp($awal['penarikan_modal']) }}</td>
                                <td class="py-1 text-right text-red-600">-{{ $rp($akhir['penarikan_modal']) }}</td>
                            </tr>
                        @endif
                        <tr class="border-t border-green-200 font-bold text-green-800">
                            <td class="py-1">Total Ekuitas</td>
                            <td class="py-1 text-right">{{ $rp($awal['total_modal']) }}</td>
                            <td class="py-1 text-right">{{ $rp($akhir['total_modal']) }}</td>
                        </tr>
                        <tr class="border-t-2 border-green-500 bg-green-50 font-bold text-green-900">
                            <td class="py-2">TOTAL LIABILITAS & EKUITAS</td>
                            <td class="py-2 text-right">{{ $rp($awal['total_passiva']) }}</td>
                            <td class="py-2 text-right text-base">{{ $rp($akhir['total_passiva']) }}</td>
                        </tr>
                    </tbody>
                </table>
            </x-filament::card>
        </div>

        {{-- Penjelasan Neraca --}}
        <x-filament::card>
            <div class="mb-3">
                <h3 class="text-lg font-semibold">📖 Penjelasan Komponen Neraca</h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
                <div class="space-y-3">
                    <div class="bg-blue-50 p-3 rounded">
                        <h4 class="font-semibold text-blue-800 mb-1">AKTIVA (Aset)</h4>
                        <ul class="list-disc ml-5 text-gray-700 space-y-1">
                            <li><strong>Kas:</strong> Saldo uang tunai dari penjualan dikurangi pengeluaran</li>
                            <li><strong>Piutang:</strong> Tagihan dari penjualan kasbon/cicilan yang belum dibayar</li>
                            <li><strong>Persediaan:</strong> Nilai stok barang yang tersedia (dihitung dari HPP)</li>
                        </ul>
                    </div>
                </div>
                <div class="space-y-3">
                    <div class="bg-green-50 p-3 rounded">
                        <h4 class="font-semibold text-green-800 mb-1">PASSIVA (Kewajiban & Modal)</h4>
                        <ul class="list-disc ml-5 text-gray-700 space-y-1">
                            <li><strong>Utang:</strong> Kewajiban yang harus dibayar ke pihak lain</li>
                            <li><strong>Modal Awal:</strong> Investasi awal pemilik usaha</li>
                            <li><strong>Laba Ditahan:</strong> Akumulasi laba yang tidak diambil pemilik</li>
                        </ul>
                    </div>
                </div>
            </div>
        </x-filament::card>

        {{-- Rasio Keuangan --}}
        <x-filament::card>
            <div class="mb-4">
                <h3 class="text-lg font-semibold">📈 Analisis Rasio Keuangan</h3>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                @php
                    $currentRatio = $this->totalKewajiban > 0
                        ? ($this->totalAktivaLancar / $this->totalKewajiban)
                        : 0;
                    $debtToEquity = $this->totalModal > 0
                        ? ($this->totalKewajiban / $this->totalModal) * 100
                        : 0;
                    $roe = $this->totalModal > 0
                        ? ($this->labaDitahan / $this->totalModal) * 100
                        : 0;
                @endphp

                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="text-sm text-gray-600 mb-1">Current Ratio</div>
                    <div class="text-2xl font-bold {{ $currentRatio >= 1 ? 'text-green-600' : 'text-red-600' }}">
                        {{ $this->totalKewajiban > 0 ? number_format($currentRatio, 2) : '∞' }}
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        {{ $currentRatio >= 1 ? '✅ Likuiditas Baik' : '⚠️ Likuiditas Rendah' }}
                    </div>
                </div>

                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="text-sm text-gray-600 mb-1">Debt to Equity Ratio</div>
                    <div class="text-2xl font-bold {{ $debtToEquity <= 100 ? 'text-green-600' : 'text-orange-600' }}">
                        {{ number_format($debtToEquity, 2) }}%
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        {{ $debtToEquity <= 100 ? '✅ Leverage Sehat' : '⚠️ Leverage Tinggi' }}
                    </div>
                </div>

                <div class="bg-gray-50 p-4 rounded-lg">
                    <div class="text-sm text-gray-600 mb-1">Return on Equity (ROE)</div>
                    <div class="text-2xl font-bold {{ $roe >= 15 ? 'text-green-600' : 'text-orange-600' }}">
                        {{ number_format($roe, 2) }}%
                    </div>
                    <div class="text-xs text-gray-500 mt-1">
                        {{ $roe >= 15 ? '✅ Profitabilitas Baik' : 'ℹ️ Profitabilitas Standar' }}
                    </div>
                </div>
            </div>
        </x-filament::card>

        {{-- Catatan --}}
        <x-filament::card>
            <div class="text-sm p-3 text-gray-600 space-y-2">
                <p><strong>📝 Catatan Laporan Neraca:</strong></p>
                <ul class="list-disc ml-5 space-y-1">
                    <li>Neraca Komparatif menampilkan posisi keuangan pada <strong>dua tanggal</strong> (awal & akhir periode) untuk perbandingan</li>
                    <li>Prinsip dasar: <strong>AKTIVA = PASSIVA</strong> (Total Aset = Total Kewajiban + Modal)</li>
                    <li>Current Ratio yang baik adalah ≥ 1, menunjukkan kemampuan membayar kewajiban jangka pendek</li>
                    <li>Debt to Equity Ratio ≤ 100% menunjukkan leverage yang sehat</li>
                    <li>ROE menunjukkan efektivitas penggunaan modal pemilik untuk menghasilkan laba</li>
                </ul>
            </div>
        </x-filament::card>
    </div>
</x-filament-panels::page>
