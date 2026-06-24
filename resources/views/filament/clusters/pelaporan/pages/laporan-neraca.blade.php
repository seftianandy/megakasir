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
                    Neraca akan menampilkan posisi keuangan per tanggal yang dipilih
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

        {{-- Laporan Neraca --}}
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            {{-- AKTIVA (ASET) --}}
            <x-filament::card>
                <div class="mb-4 pb-3 border-b">
                    <h3 class="text-xl font-bold text-blue-800">📊 AKTIVA (ASET)</h3>
                    <p class="text-xs text-gray-600 mt-1">Per tanggal: {{ \Carbon\Carbon::parse($this->tanggal)->format('d F Y') }}</p>
                </div>

                <div class="space-y-4">
                    {{-- Aktiva Lancar --}}
                    <div class="bg-blue-50 rounded-lg p-4">
                        <h4 class="font-semibold text-blue-800 mb-3">Aktiva Lancar</h4>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-700">• Kas</span>
                                <span class="font-semibold">Rp {{ number_format($this->kas, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-700">• Piutang Dagang</span>
                                <span class="font-semibold">Rp {{ number_format($this->piutang, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-700">• Persediaan Barang</span>
                                <span class="font-semibold">Rp {{ number_format($this->persediaanBarang, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-blue-200">
                                <span class="font-bold text-blue-800">Total Aktiva Lancar</span>
                                <span class="font-bold text-blue-800">Rp {{ number_format($this->totalAktivaLancar, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Aktiva Tetap --}}
                    <div class="bg-blue-50 rounded-lg p-4">
                        <h4 class="font-semibold text-blue-800 mb-3">Aktiva Tetap</h4>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-700">• Peralatan & Aset Tetap</span>
                                <span class="font-semibold">Rp {{ number_format($this->aktivaTetap, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Total Aktiva --}}
                    <div class="bg-gradient-to-r from-blue-100 to-blue-200 rounded-lg p-4 border-2 border-blue-500">
                        <div class="flex justify-between items-center">
                            <span class="text-lg font-bold text-blue-900">TOTAL AKTIVA</span>
                            <span class="text-xl font-bold text-blue-900">
                                Rp {{ number_format($this->totalAktiva, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>
            </x-filament::card>

            {{-- PASSIVA (KEWAJIBAN + EKUITAS) --}}
            <x-filament::card>
                <div class="mb-4 pb-3 border-b">
                    <h3 class="text-xl font-bold text-green-800">📊 PASSIVA (KEWAJIBAN & EKUITAS)</h3>
                    <p class="text-xs text-gray-600 mt-1">Per tanggal: {{ \Carbon\Carbon::parse($this->tanggal)->format('d F Y') }}</p>
                </div>

                <div class="space-y-4">
                    {{-- Kewajiban --}}
                    <div class="bg-red-50 rounded-lg p-4">
                        <h4 class="font-semibold text-red-800 mb-3">Kewajiban (Liabilities)</h4>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-700">• Utang Dagang</span>
                                <span class="font-semibold">Rp {{ number_format($this->utang, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between pt-2 border-t border-red-200">
                                <span class="font-bold text-red-800">Total Kewajiban</span>
                                <span class="font-bold text-red-800">Rp {{ number_format($this->totalKewajiban, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Modal/Ekuitas --}}
                    <div class="bg-green-50 rounded-lg p-4">
                        <h4 class="font-semibold text-green-800 mb-3">Modal/Ekuitas (Equity)</h4>
                        <div class="space-y-2 text-sm">
                            <div class="flex justify-between">
                                <span class="text-gray-700">• Modal Awal</span>
                                <span class="font-semibold">Rp {{ number_format($this->modalAwal, 0, ',', '.') }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-gray-700">• Laba Ditahan</span>
                                <span class="font-semibold text-green-600">Rp {{ number_format($this->labaDitahan, 0, ',', '.') }}</span>
                            </div>
                            @if($this->penarikanModal > 0)
                                <div class="flex justify-between">
                                    <span class="text-gray-700">• Penarikan Modal</span>
                                    <span class="font-semibold text-red-600">-Rp {{ number_format($this->penarikanModal, 0, ',', '.') }}</span>
                                </div>
                            @endif
                            <div class="flex justify-between pt-2 border-t border-green-200">
                                <span class="font-bold text-green-800">Total Modal</span>
                                <span class="font-bold text-green-800">Rp {{ number_format($this->totalModal, 0, ',', '.') }}</span>
                            </div>
                        </div>
                    </div>

                    {{-- Total Passiva --}}
                    <div class="bg-gradient-to-r from-green-100 to-green-200 rounded-lg p-4 border-2 border-green-500">
                        <div class="flex justify-between items-center">
                            <span class="text-lg font-bold text-green-900">TOTAL PASSIVA</span>
                            <span class="text-xl font-bold text-green-900">
                                Rp {{ number_format($this->totalPassiva, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                </div>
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
                    <li>Neraca menggambarkan posisi keuangan pada <strong>tanggal tertentu</strong> (snapshot)</li>
                    <li>Prinsip dasar: <strong>AKTIVA = PASSIVA</strong> (Total Aset = Total Kewajiban + Modal)</li>
                    <li>Current Ratio yang baik adalah ≥ 1, menunjukkan kemampuan membayar kewajiban jangka pendek</li>
                    <li>Debt to Equity Ratio ≤ 100% menunjukkan leverage yang sehat</li>
                    <li>ROE menunjukkan efektivitas penggunaan modal pemilik untuk menghasilkan laba</li>
                </ul>
            </div>
        </x-filament::card>
    </div>
</x-filament-panels::page>
