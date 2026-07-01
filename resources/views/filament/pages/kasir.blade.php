<x-filament-panels::page>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-3">
        {{-- KOLOM KIRI: INPUT PRODUK & CART --}}
        <div class="md:col-span-2 space-y-6">

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                {{-- Card Kiri: Pelanggan --}}
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4 space-y-3">
                    <label class="block text-xs font-medium font-semibold mb-2">Pelanggan / Member</label>
                    <div class="flex gap-2" wire:ignore>
                        <select
                            class="pelanggan-select flex-1 w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                            @foreach ($pelanggans as $pelanggan)
                                <option value="{{ $pelanggan->id }}">{{ $pelanggan->nama }}</option>
                            @endforeach
                        </select>

                        <x-filament::button color="gray" x-on:click="location.reload()">
                            <x-filament::icon icon="carbon-renew" class="h-5 w-5" />
                        </x-filament::button>

                        <x-filament::button wire:click="tambahPelanggan" color="gray" icon="heroicon-s-user-plus">
                            Data Member
                        </x-filament::button>
                    </div>
                </div>

                {{-- Card Kanan: Control Center --}}
                <div x-data class="bg-white dark:bg-gray-800 rounded-lg shadow p-4 space-y-3">
                    <label class="block text-xs font-medium mb-2">
                        Pusat Kontrol
                    </label>
                    <div class="flex gap-3">
                        {{-- Beranda --}}
                        <x-filament::button class="text-xs w-full" color="primary" icon="heroicon-o-home"
                            x-on:click="window.location.href='{{ url('/admin') }}'">
                            Beranda
                        </x-filament::button>

                        {{-- Pengaturan --}}
                        <x-filament::button class="text-xs w-full" color="primary" icon="heroicon-o-cog-6-tooth"
                            x-on:click="window.location.href='{{ url('/admin/pengaturan/pengaturan-toko') }}'">
                            Pengaturan
                        </x-filament::button>

                        {{-- Full Screen --}}
                        <x-filament::button class="text-xs w-full" color="primary" icon="fluentui-arrow-expand-24"
                            x-on:click="
                                if (!document.fullscreenElement) {
                                    document.documentElement.requestFullscreen();
                                } else {
                                    document.exitFullscreen();
                                }
                            ">
                            LP <kbd>[F11]</kbd>
                        </x-filament::button>
                    </div>
                </div>
            </div>

            {{-- CARD: INPUT PRODUK --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-6">
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4">
                    {{-- Pilih Produk --}}
                    <div class="{{ $gunakanOpsiPilihanProduk ? 'md:col-span-5' : 'md:col-span-7' }}">
                        <label class="block text-sm font-medium mb-2">Produk</label>

                        @if ($gunakanOpsiPilihanProduk)
                            <div wire:ignore>
                                <select
                                    class="produk-select w-full rounded-lg px-2 py-1 border-gray-300 dark:border-gray-700 dark:bg-gray-900"
                                    id="produkId">
                                    <option value="">-- Pilih Produk --</option>
                                    @foreach (\App\Models\Produk::where('is_active', true)->orderBy('nama_produk')->get() as $p)
                                        <option value="{{ $p->id }}">
                                            @if ($p->barcode)
                                                {{ $p->barcode }} -
                                            @endif
                                            {{ $p->nama_produk }}
                                            - Stok: {{ $p->stok }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @else
                            <div>
                                <input
                                    type="text"
                                    id="barcodeProduk"
                                    wire:model="barcodeProduk"
                                    wire:keydown.enter.prevent="handleBarcodeProduk"
                                    autocomplete="off"
                                    autocapitalize="off"
                                    spellcheck="false"
                                    placeholder="Scan atau ketik barcode lalu tekan Enter"
                                    class="w-full rounded-lg px-3 py-2 border-gray-300 dark:border-gray-700 dark:bg-gray-900" />
                                <p class="text-xs text-gray-500 mt-2">
                                    Mode barcode only aktif. Arahkan scanner ke barcode produk, lalu item akan otomatis masuk ke keranjang.
                                </p>
                            </div>
                        @endif
                    </div>

                    {{-- Pilih Satuan (Jika ada opsi) --}}
                    @if (!empty($opsiSatuan) && count($opsiSatuan) > 1)
                        <div class="md:col-span-3">
                            <label class="block text-sm font-medium mb-2">
                                Pilih Pembelian
                            </label>
                            <select wire:model.live="selectedSatuan"
                                class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900">
                                <option value="">-- Pilih Pembelian --</option>
                                @foreach ($opsiSatuan as $opsi)
                                    <option value="{{ $opsi['value'] }}">
                                        {{ $opsi['label'] }}
                                        @if (isset($opsi['isi']))
                                            - {{ $opsi['isi'] }}
                                        @endif
                                    </option>
                                @endforeach
                            </select>

                            {{-- Info Harga --}}
                            @if ($selectedProduk && $selectedSatuan)
                                @php
                                    $aktifSatuan = $selectedSatuan ?? ($opsiSatuan[0]['value'] ?? null);
                                    $hargaInfo = collect($opsiSatuan)->firstWhere('value', $aktifSatuan);
                                @endphp
                                @if ($hargaInfo)
                                    <p class="text-xs text-gray-500 mt-1">
                                        Harga: Rp {{ number_format($hargaInfo['harga'], 0, ',', '.') }}
                                    </p>
                                @endif
                            @endif
                        </div>
                    @endif

                    {{-- Jumlah --}}
                    <div
                        class="{{ !empty($opsiSatuan) && count($opsiSatuan) > 1 ? 'md:col-span-2' : ($gunakanOpsiPilihanProduk ? 'md:col-span-5' : 'md:col-span-3') }}">
                        <label class="block text-sm font-medium mb-2">Qty</label>
                        <input type="number" wire:model="jumlah" min="1"
                            class="w-full text-xs border-gray-300 dark:border-gray-700 dark:bg-gray-900"
                            style="margin-top: .35rem;">
                    </div>

                    {{-- Preview Produk Terpilih --}}
                    @if ($selectedProduk)
                        <div
                            class="md:col-span-2 flex p-3 bg-blue-50 dark:bg-gray-700/50 border border-blue-200
                                    dark:border-gray-600 rounded-lg">
                            <div class="flex items-center gap-3">
                                {{-- ✅ Pakai ['gambar'] bukan ->gambar --}}
                                @if (!empty($selectedProduk['gambar']))
                                    <img src="{{ asset('storage/' . $selectedProduk['gambar']) }}"
                                    alt="{{ $selectedProduk['nama_produk'] }}"
                                    style="width:48px;height:48px;border-radius:6px;object-fit:cover;flex-shrink:0;">
                                @else
                                    <div class="w-12 h-12 rounded flex items-center justify-center">
                                        <x-filament::avatar src="{{ asset('images/default-product.png') }}" alt="Default"
                                            size="lg" />
                                    </div>
                                @endif
                                <div class="flex-1 min-w-0">
                                    {{-- ✅ Semua pakai array syntax --}}
                                    <h4 class="font-semibold text-sm text-gray-900 dark:text-gray-100 truncate">
                                        {{ $selectedProduk['nama_produk'] ?? '' }}
                                    </h4>

                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        Stok:
                                        {{ $selectedProduk['stok_display'] ??
                                            ($selectedProduk['stok'] ?? 0) .
                                                ' ' .
                                                ($selectedProduk['nama_satuan_terkecil'] ?? ($selectedProduk['nama_satuan'] ?? '')) }}
                                    </p>

                                    @if (!empty($selectedProduk['has_diskon_kuantitas']))
                                        <p class="text-xs text-green-600 dark:text-green-400 mt-0.5">
                                            <i class="fas fa-tag"></i> Diskon kuantitas tersedia
                                        </p>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    {{-- Tombol Tambah --}}
                    <div class="md:col-span-2 flex items-end">
                        <button wire:click="tambahKeKeranjang" wire:loading.attr="disabled"
                            class="w-full bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 rounded-lg font-medium">
                            <span wire:loading.remove wire:target="tambahKeKeranjang">
                                <i class="fas fa-plus mr-2"></i> Tambah
                            </span>
                            <span wire:loading wire:target="tambahKeKeranjang">
                                <i class="fas fa-spinner fa-spin mr-2"></i> Loading...
                            </span>
                        </button>
                    </div>
                </div>
            </div>

            {{-- CARD: KERANJANG BELANJA --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow">
                <div class="p-4 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center">
                    <h3 class="text-lg font-semibold">
                        Keranjang Belanja
                        <span class="text-sm text-gray-500">({{ $totalItemDanQty ?? '0 (0)' }})</span>
                    </h3>
                    @if (!empty($cart))
                        <x-filament::button class="mt-3" color="danger" size="xs" outlined
                            x-on:click="$dispatch('open-modal', { id: 'confirmResetKeranjang' })">
                            Kosongkan
                        </x-filament::button>
                    @endif
                </div>

                <div class="p-4">
                    @if (empty($cart))
                        <div class="flex items-center justify-center gap-3 text-gray-400 dark:text-gray-500" style="min-height: 384px;">
                            <x-heroicon-o-shopping-cart class="h-8 w-8 opacity-40 flex-shrink-0" />
                            <p class="text-sm">Keranjang masih kosong</p>
                        </div>
                    @else
                        <div class="space-y-3 max-h-96 overflow-y-auto">
                            @foreach (array_reverse($cart, true) as $index => $item)
                                <div wire:key="cart-item-{{ $index }}-{{ $item['produk_id'] }}-{{ $item['tipe_satuan'] }}"
                                    class="border border-gray-200 dark:border-gray-700 rounded-lg p-3 hover:shadow-md transition">
                                    <div class="flex items-center gap-6 py-3">
                                        {{-- Gambar --}}
                                        @if ($item['gambar'])
                                            <img src="{{ $item['gambar'] }}" alt="{{ $item['nama'] }}"
                                            style="width:48px;height:48px;border-radius:6px;object-fit:cover;flex-shrink:0;">
                                        @else
                                            <div class="w-12 h-12 rounded flex items-center justify-center">
                                                <x-filament::avatar src="{{ asset('images/default-product.png') }}"
                                                    alt="Default" size="lg" />
                                            </div>
                                        @endif

                                        {{-- Info Produk + Rincian --}}
                                        <div class="flex-1">
                                            <h4 class="font-semibold text-sm">{{ $item['nama'] }}</h4>
                                            <p class="text-xs text-gray-500">
                                                {{ $item['nama_satuan'] }}
                                                @if ($item['tipe_satuan'] !== 'standar')
                                                    <span
                                                        class="text-blue-600">({{ ucfirst($item['tipe_satuan']) }})</span>
                                                @endif
                                            </p>
                                            <p class="text-xs text-gray-600 dark:text-gray-400 mt-1">
                                                Rp {{ number_format($item['harga_satuan'], 0, ',', '.') }}
                                                × {{ $item['jumlah'] }}
                                                = Rp {{ number_format($item['subtotal'], 0, ',', '.') }}
                                            </p>
                                            @if ($item['diskon_qty'] > 0)
                                                <p class="text-xs text-green-600 dark:text-green-400">
                                                    <i class="fas fa-tag"></i>
                                                    Diskon: -Rp {{ number_format($item['diskon_qty'], 0, ',', '.') }}
                                                </p>
                                            @endif
                                        </div>

                                        {{-- Input Jumlah --}}
                                        <div class="flex items-center gap-1">
                                            <x-filament::button
                                                wire:click="updateJumlah({{ $index }}, {{ $cart[$index]['jumlah'] - 1 }})"
                                                color="gray" class="text-sm px-2">
                                                <strong>➖</strong>
                                            </x-filament::button>

                                            <x-filament::input.wrapper class="w-16">
                                                <x-filament::input type="number"
                                                    wire:model.blur="cart.{{ $index }}.jumlah"
                                                    wire:change="updateJumlah({{ $index }}, $event.target.value)"
                                                    min="1" class="text-center text-sm px-1" />
                                            </x-filament::input.wrapper>

                                            <x-filament::button
                                                wire:click="updateJumlah({{ $index }}, {{ $cart[$index]['jumlah'] + 1 }})"
                                                color="gray" class="text-sm px-2">
                                                <strong>➕</strong>
                                            </x-filament::button>
                                        </div>

                                        {{-- Total & Hapus --}}
                                        <div class="flex items-center gap-3">
                                            <p
                                                class="font-bold text-primary-600 text-lg px-2 min-w-[100px] text-right">
                                                Rp {{ number_format($item['total'], 0, ',', '.') }}
                                            </p>

                                            <x-filament::button wire:click="hapusItem({{ $index }})"
                                                color="danger" icon="heroicon-o-trash" />
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- KOLOM KANAN: SUMMARY & PEMBAYARAN --}}
        <div class="space-y-6">

            {{-- CARD: KODE DISKON --}}
            {{-- @if (!empty($cart)) --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <h3 class="text-sm font-semibold mb-4">Kode Diskon (Opsional)</h3>

                <div class="flex gap-2">
                    <input type="text" wire:model="kodeDiskon" placeholder="Masukkan kode diskon"
                        class="flex-1 rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm uppercase"
                        @if ($kodeDiskonValid) disabled @endif>

                    @if ($kodeDiskonValid)
                        <x-filament::button wire:click="hapusKodeDiskon" color="danger"
                            style="margin-bottom: .2rem; margin-left: 1rem;">
                            <x-filament::icon icon="heroicon-c-archive-box-x-mark" class="h-5 w-5" />
                        </x-filament::button>
                    @else
                        <button wire:click="validateKodeDiskon" wire:loading.attr="disabled"
                            class="px-4 py-2 bg-primary-600 hover:bg-primary-700 text-white rounded-lg text-sm disabled:opacity-50">
                            <span wire:loading.remove wire:target="validateKodeDiskon">
                                Pakai
                            </span>
                            <span wire:loading wire:target="validateKodeDiskon">
                                <i class="fas fa-spinner fa-spin"></i>
                            </span>
                        </button>
                    @endif
                </div>

                @if ($kodeDiskonValid)
                    <div
                        class="mt-2 p-2 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded text-xs">
                        <p class="text-green-800 dark:text-green-200 font-semibold">
                            <i class="fas fa-check-circle"></i> {{ $kodeDiskonValid->nama_diskon }}
                        </p>
                        <p class="text-green-600 dark:text-green-300">
                            Diskon:
                            @if ($kodeDiskonValid->tipe_diskon === 'persen')
                                {{ $kodeDiskonValid->nilai_diskon }}%
                            @else
                                Rp {{ number_format($kodeDiskonValid->nilai_diskon, 0, ',', '.') }}
                            @endif
                        </p>
                    </div>
                @endif

                <p class="mt-6 flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                    <x-filament::icon
                        icon="carbon-information"
                        class="h-4 w-4"
                    />

                    <span>
                        Masukkan kode diskon manual atau pilih dari daftar diskon yang tersedia.
                    </span>
                </p>

                <x-filament::button class="mt-3" color="primary" size="xs" outlined
                    x-on:click="$dispatch('open-modal', { id: 'modalPilihDiskon' })">
                    Pilih dari daftar diskon
                </x-filament::button>
            </div>

            {{-- CARD: SHIFT & PPN --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4 space-y-3">
                {{-- Pilih Shift --}}
                <div wire:ignore>
                    <label class="block text-sm font-medium mb-2">Shift Kerja</label>
                    <select
                        class="shift-select w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                        @foreach ($shifts as $shift)
                            <option value="{{ $shift->id }}" @selected((string) $shift->id === (string) $shiftId)>
                                {{ $shift->nama_lengkap }}
                            </option>
                        @endforeach
                    </select>
                </div>

                {{-- Tanggal Transaksi --}}
                <div>
                    <label class="block text-sm font-medium mb-2">
                        Tanggal Transaksi
                        @if($tanggal_transaksi && $tanggal_transaksi !== now()->toDateString())
                            <span class="ml-1 text-xs font-semibold px-1.5 py-0.5 bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300 rounded">
                                Backdate
                            </span>
                        @endif
                    </label>
                    <input
                        type="date"
                        wire:model.live="tanggal_transaksi"
                        max="{{ now()->toDateString() }}"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm focus:ring-primary-500 focus:border-primary-500"
                    >
                    @if($tanggal_transaksi && $tanggal_transaksi !== now()->toDateString())
                        <div class="flex items-center justify-between mt-1">
                            <p class="text-xs text-amber-600 dark:text-amber-400">
                                ⚠️ Transaksi akan dicatat pada {{ \Carbon\Carbon::parse($tanggal_transaksi)->translatedFormat('d M Y') }}
                            </p>
                            <button
                                type="button"
                                wire:click="$set('tanggal_transaksi', '{{ now()->toDateString() }}')"
                                class="text-xs text-gray-400 hover:text-gray-600 dark:hover:text-gray-200 underline ml-2"
                            >
                                Reset ke hari ini
                            </button>
                        </div>
                    @else
                        <p class="text-xs text-gray-400 mt-1">Default: hari ini. Ubah untuk transaksi backdate.</p>
                    @endif
                </div>

                {{-- Checkbox PPN --}}
                @if ($pajakPpn)
                    <div class="flex items-center gap-2">
                        <input type="checkbox" wire:model.live="gunakan_ppn" id="gunakan_ppn"
                            class="rounded border-gray-300 text-primary-600 focus:ring-primary-500">
                        <label for="gunakan_ppn" class="text-sm cursor-pointer">
                            Gunakan {{ $pajakPpn->nama }} ({{ $pajakPpn->persen }}%)
                        </label>
                    </div>
                @endif
            </div>

            {{-- CARD: SUMMARY TOTAL --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4">
                <h3 class="text-sm font-semibold mb-3 border-b pb-2">Ringkasan Pembayaran</h3>

                <div class="space-y-2 text-sm">
                    {{-- Subtotal --}}
                    <div class="flex justify-between">
                        <span class="text-gray-600 dark:text-gray-400">Subtotal</span>
                        <span class="font-medium">
                            Rp {{ number_format($subtotal ?? 0, 0, ',', '.') }}
                        </span>
                    </div>

                    {{-- Diskon Produk --}}
                    @if (($total_diskon_produk ?? 0) > 0)
                        <div class="flex justify-between text-green-600 dark:text-green-400">
                            <span>Diskon Kuantitas</span>
                            <span>-Rp {{ number_format($total_diskon_produk, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    {{-- Diskon Kode --}}
                    {{-- @if (($total_diskon_kode ?? 0) > 0)
                        <div class="flex justify-between text-green-600 dark:text-green-400">
                            <span>Diskon Kode ({{ $kodeDiskonValid->kode }})</span>
                            <span>-Rp {{ number_format($total_diskon_kode, 0, ',', '.') }}</span>
                        </div>
                    @endif --}}

                    @if ($kodeDiskonValid)
                        <div class="flex justify-between text-green-600 dark:text-green-400">
                            <span>Diskon Kode ({{ $kodeDiskonValid->kode }})</span>
                            <span>- Rp {{ number_format($total_diskon_kode, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    {{-- Total Diskon --}}
                    @if (($total_diskon ?? 0) > 0)
                        <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-700">
                            <span class="font-medium">Total Diskon</span>
                            <span class="font-medium text-green-600 dark:text-green-400">
                                -Rp {{ number_format($total_diskon, 0, ',', '.') }}
                            </span>
                        </div>
                    @endif

                    {{-- Total Akhir (Sebelum Pajak) --}}
                    <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-700">
                        <span class="font-medium">Total Akhir</span>
                        <span class="font-semibold">
                            Rp {{ number_format($total_akhir ?? 0, 0, ',', '.') }}
                        </span>
                    </div>

                    {{-- Pajak PPN --}}
                    @if (($nilai_pajak ?? 0) > 0)
                        <div class="flex justify-between text-orange-600 dark:text-orange-400">
                            <span>{{ $pajakPpn->nama }}</span>
                            <span>+Rp {{ number_format($nilai_pajak, 0, ',', '.') }}</span>
                        </div>
                    @endif

                    {{-- Grand Total --}}
                    <div class="flex justify-between pt-3 border-t-2 border-gray-300 dark:border-gray-600">
                        <span class="text-lg font-bold">GRAND TOTAL</span>
                        <span class="text-lg font-bold text-primary-600">
                            Rp {{ number_format($grand_total ?? 0, 0, ',', '.') }}
                        </span>
                        <input type="hidden" id="grandTotal" value="{{ $grand_total }}">
                    </div>

                    {{-- Preview Laba --}}
                    {{-- @if (($total_laba_kotor ?? 0) > 0)
                            <div class="mt-3 p-2 bg-blue-50 dark:bg-blue-900/20 rounded text-xs">
                                <div class="flex justify-between text-blue-700 dark:text-blue-300">
                                    <span>Estimasi Laba Kotor</span>
                                    <span class="font-semibold">
                                        Rp {{ number_format($total_laba_kotor, 0, ',', '.') }}
                                    </span>
                                </div>
                                <div class="flex justify-between text-blue-600 dark:text-blue-400 mt-1">
                                    <span>Margin</span>
                                    <span>{{ number_format($margin_rata_rata ?? 0, 2) }}%</span>
                                </div>
                            </div>
                        @endif --}}
                </div>
            </div>

            {{-- CARD: PEMBAYARAN --}}
            <div class="bg-white dark:bg-gray-800 rounded-lg shadow p-4"
                x-data="{
                    showCashButtons: {{ ($metodePembayarans->firstWhere('id', $metodePembayaranId)?->is_cash ?? false) ? 'true' : 'false' }},
                    setCashAmount(amount) {
                        const input = document.getElementById('input-uang');
                        if (!input) return;

                        input.value = amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
                        input.dispatchEvent(new Event('input', { bubbles: true }));
                        input.focus();
                    }
                }"
                x-on:toggle-cash-buttons.window="showCashButtons = $event.detail.show">
                <h3 class="text-sm font-semibold mb-3">Pembayaran</h3>

                <div class="space-y-3 mt-2">
                    {{-- Status Pembayaran --}}
                    <div>
                        <label class="block text-sm font-medium mb-2">
                            Status Pembayaran <span style="color: red;">*</span>
                        </label>
                        <div class="space-y-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" wire:model.live="statusPembayaran" value="lunas"
                                    class="text-primary-600 focus:ring-primary-500">
                                <span class="text-sm">Lunas</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="radio" wire:model.live="statusPembayaran" value="kasbon"
                                    class="text-primary-600 focus:ring-primary-500">
                                <span class="text-sm">Kasbon/Hutang</span>
                            </label>
                        </div>
                    </div>

                    {{-- Metode Pembayaran --}}
                    <div wire:ignore>
                        <label class="block text-sm font-medium mb-2">
                            Metode Pembayaran <span style="color: red;">*</span>
                        </label>
                        <select id="metodePembayaranId"
                            class="metode-pembayaran w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm">
                            <option value="">-- Pilih Metode --</option>
                            @forelse($metodePembayarans as $metode)
                                <option value="{{ $metode->id }}"
                                    isCash="{{ $metode->is_cash ? 'true' : 'false' }}"
                                    @selected((string) $metode->id === (string) $metodePembayaranId)>
                                    {{ $metode->nama_metode }}
                                </option>
                            @empty
                                <option value="" disabled>Tidak ada metode pembayaran</option>
                            @endforelse
                        </select>
                    </div>

                    {{-- Quick Cash Buttons --}}
                    <div x-cloak x-show="showCashButtons" x-transition.opacity.duration.150ms>
                        <label class="block text-sm font-medium mb-2">Nominal Cepat</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button"
                                class="rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 px-3 py-2 text-sm font-semibold hover:bg-gray-100 dark:hover:bg-gray-800"
                                x-on:click="setCashAmount(5000)">
                                Rp 5.000
                            </button>
                            <button type="button"
                                class="rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 px-3 py-2 text-sm font-semibold hover:bg-gray-100 dark:hover:bg-gray-800"
                                x-on:click="setCashAmount(10000)">
                                Rp 10.000
                            </button>
                            <button type="button"
                                class="rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 px-3 py-2 text-sm font-semibold hover:bg-gray-100 dark:hover:bg-gray-800"
                                x-on:click="setCashAmount(20000)">
                                Rp 20.000
                            </button>
                            <button type="button"
                                class="rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 px-3 py-2 text-sm font-semibold hover:bg-gray-100 dark:hover:bg-gray-800"
                                x-on:click="setCashAmount(50000)">
                                Rp 50.000
                            </button>
                            <button type="button"
                                class="rounded-lg border border-gray-300 dark:border-gray-700 bg-gray-50 dark:bg-gray-900 px-3 py-2 text-sm font-semibold hover:bg-gray-100 dark:hover:bg-gray-800"
                                x-on:click="setCashAmount(100000)">
                                Rp 100.000
                            </button>
                        </div>
                    </div>

                    {{-- Uang Dibayar --}}
                    <div>
                        <label class="block text-sm font-medium mb-2">
                            @if ($statusPembayaran === 'lunas')
                                Uang Dibayar
                            @else
                                Uang Muka / Cicilan
                            @endif
                        </label>
                        <input type="text" placeholder="0" id="input-uang"
                            x-on:input="
                                    let val = $el.value.replace(/\D/g,'')
                                    $el.value = val.replace(/\B(?=(\d{3})+(?!\d))/g, '.')
                                    $wire.set('uangDibayar', parseInt(val || 0))
                                "
                            class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-lg px-3 py-2" />
                    </div>

                    {{-- Kembalian / Sisa --}}
                    @if ($uangDibayar > 0)
                        <div
                            class="p-4 rounded-lg
                                {{ $statusPembayaran === 'lunas' ? 'bg-green-50 dark:bg-green-900/20' : 'bg-orange-50 dark:bg-orange-900/20' }}">
                            {{-- Label --}}
                            <span class="text-sm font-medium">
                                {{ $statusPembayaran === 'lunas' ? 'Kembalian' : 'Kurang Bayar' }}
                            </span>
                            <div class="flex flex-col items-end space-y-1">
                                {{-- Nominal --}}
                                <span
                                    class="
                                        text-3xl md:text-4xl font-black tracking-wide text-right break-all
                                        {{ $statusPembayaran === 'lunas'
                                            ? 'text-green-700 dark:text-green-300'
                                            : 'text-orange-700 dark:text-orange-300' }}">
                                    Rp
                                    {{ number_format($statusPembayaran === 'lunas' ? $kembalian ?? 0 : $sisa_pembayaran ?? 0, 0, ',', '.') }}
                                </span>
                            </div>
                        </div>
                    @endif

                    {{-- Tombol Proses --}}
                    <div class="pt-3">
                        <x-filament::button class="font-semibold font-lg" color="warning" size="lg"
                            class="w-full" {{-- wire:click="prosesBayarDanSimpan" --}}
                            wire:click="$dispatch('open-modal', { id: 'previewPembayaran' })"
                            wire:loading.attr="disabled">
                            Bayar
                        </x-filament::button>
                    </div>
                </div>
            </div>
            {{-- @endif --}}
        </div>
    </div>

    {{-- MODAL: DATA PELANGGAN/MEMBER --}}
    <x-filament::modal id="showModalTambahPelanggan" width="2xl">
        <x-slot name="heading">Data Member</x-slot>
        <x-slot name="description">
            Isi data member baru untuk menambahkannya ke daftar member. Setelah data tersimpan, harap klik
            <strong>tombol refresh 🔄</strong> untuk memperbarui daftar member.
        </x-slot>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="nama">Nama Member <span style="color: red">*</span></label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model.defer="pelangganBaru.nama" id="nama" required />
                </x-filament::input.wrapper>
                @error('pelangganBaru.nama')
                    <div class="text-sm" style="color: red">{{ $message }}</div>
                @enderror
            </div>
            <div>
                <label for="telepon">Telepon</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model.defer="pelangganBaru.telepon" placeholder="Opsional" id="telepon" />
                </x-filament::input.wrapper>
            </div>
        </div>

        <div>
            <label for="alamat">Alamat</label>
            <textarea wire:model.defer="pelangganBaru.alamat" placeholder="Opsional" id="alamat" rows="3"
                    class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm focus:ring-primary-500 focus:border-primary-500"></textarea>
        </div>

        <div>
            <x-filament::button wire:click="simpanPelanggan" color="primary"
                class="w-full">Simpan</x-filament::button>
        </div>

        <div class="border rounded-md p-4" style="margin-top: 2rem;">
            <h3 class="text-lg font-semibold mb-2">Daftar Member</h3>
            <p class="text-sm text-gray-500 mb-4">Klik icon pensil untuk mengubah data member dan masukkan kata kunci
                pencarian data lalu tekan <strong>ENTER</strong>.</p>
            <div class="mb-4">
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model.lazy="searchPelanggan"
                        placeholder="Cari berdasarkan nama, telepon atau alamat" />
                </x-filament::input.wrapper>
            </div>

            @php
                $pelanggans = $this->daftarPelanggan();
            @endphp

            <table class="w-full text-sm">
                <thead>
                    <tr>
                        <th class="text-left">Nama</th>
                        <th class="text-left">Detail</th>
                        <th class="text-right">Saldo Kasbon</th>
                        <th class="text-left"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pelanggans as $pelanggan)
                        <tr class="border-t">
                            <td>{{ $pelanggan->nama }}</td>
                            <td>
                                No. Telp : <i>{{ $pelanggan->telepon ?: '-' }}</i><br>
                                <i>{{ $pelanggan->alamat ?: '-' }}</i>
                            </td>
                            <td class="text-right">
                                @if ($pelanggan->saldo_kasbon > 0)
                                    <span class="font-semibold text-danger-600 dark:text-danger-400">
                                        Rp {{ number_format($pelanggan->saldo_kasbon, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-gray-400">Rp 0</span>
                                @endif
                            </td>
                            <td class="flex items-center justify-end space-x-2">
                                @if ($pelanggan->id != 1)
                                    <a href="{{ url('/admin/master/pelanggans/' . $pelanggan->id) }}"
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-primary-600 hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-primary-900/20 transition"
                                        title="Bayar Kasbon">
                                        <x-heroicon-s-banknotes class="w-4 h-4" />
                                    </a>
                                    <x-filament::icon-button icon="heroicon-s-pencil"
                                        wire:click="editPelanggan({{ $pelanggan->id }})"
                                        style="margin-right: .4rem;" />
                                    <x-filament::icon-button icon="heroicon-s-trash" color="danger"
                                        x-on:click="
                                            if (confirm('Yakin ingin menghapus member ini?')) {
                                                $wire.hapusPelanggan({{ $pelanggan->id }});
                                            }
                                        " />
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-gray-500 py-4">Tidak ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <style>
                /* Modal member pagination */
                .mk-member-pagination p {
                    padding-right: 1.5rem;
                }
                .mk-member-pagination nav a,
                .mk-member-pagination nav button,
                .mk-member-pagination nav [wire\:click*="gotoPage"],
                .mk-member-pagination nav [wire\:click*="previousPage"],
                .mk-member-pagination nav [wire\:click*="nextPage"] {
                    min-width: 32px;
                    height: 32px;

                    display: inline-flex !important;
                    align-items: center;
                    justify-content: center;

                    border-radius: 6px;
                    border: 1px solid var(--mk-outline-variant);

                    background: var(--mk-surface-container-lowest);
                    color: var(--mk-on-surface);

                    text-decoration: none;
                    font-size: 13px;
                    font-weight: 500;
                }
                .mk-member-pagination nav [aria-current="page"] * {
                    background: var(--mk-primary) !important;
                    color: var(--mk-on-primary) !important;
                    border-color: var(--mk-primary) !important;
                }
            </style>
            <div class="mt-6 mk-member-pagination">
                {{ $pelanggans->links() }}
            </div>
        </div>

        {{-- <x-slot name="footer">
            <x-filament::button wire:click="simpanPelanggan" color="primary"
                class="w-full">Simpan</x-filament::button>
        </x-slot> --}}
    </x-filament::modal>

    <x-filament::modal id="modalPilihDiskon" width="lg">
        <x-slot name="heading">
            Pilih Kode Diskon
        </x-slot>

        <x-slot name="description">
            Klik salah satu kode diskon untuk mengisi otomatis ke kolom kode diskon.
            Diskon akan diterapkan setelah menekan tombol <strong>Pakai</strong>.
        </x-slot>

        <div class="space-y-2 max-h-72 overflow-y-auto">
            @forelse($daftarKodeDiskon as $diskon)
                <button wire:click="pilihKodeDiskon('{{ $diskon->kode }}')"
                    x-on:click="$dispatch('close-modal', { id: 'modalPilihDiskon' })"
                    class="relative w-full text-left rounded-xl p-1
                        hover:shadow-lg transition-all duration-200 border">
                    <div class="bg-transparent rounded-lg p-3 backdrop-blur-sm">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-xs text-gray-500 space-y-0.5">
                                    <span>
                                        <strong>{{ $diskon->nama_diskon }}</strong> (Kode: {{ $diskon->kode }})
                                    </span>

                                    <span class="block">
                                        @if ($diskon->tanggal_berakhir)
                                            Berlaku sampai {{ $diskon->tanggal_berakhir->format('d M Y') }}
                                        @else
                                            Berlaku tanpa batas waktu
                                        @endif
                                    </span>

                                    <span class="block">
                                        @if ($diskon->syarat_minimum_pembelian > 0)
                                            Min. pembelian Rp
                                            {{ number_format($diskon->syarat_minimum_pembelian, 0, ',', '.') }}
                                        @else
                                            Tanpa minimum pembelian
                                        @endif
                                    </span>

                                    @if ($diskon->keterangan)
                                        <span class="block italic text-gray-400">
                                            {{ $diskon->keterangan }}
                                        </span>
                                    @endif
                                </p>
                            </div>

                            <span class="text-md font-medium text-green-600">
                                @if ($diskon->tipe_diskon === 'persen')
                                    {{ $diskon->nilai_diskon }}%
                                @else
                                    Rp {{ number_format($diskon->nilai_diskon, 0, ',', '.') }}
                                @endif

                                @if ($diskon->tipe_diskon === 'persen' && $diskon->nilai_diskon >= 30)
                                    <x-filament::badge size="sm" color="danger">
                                        HOT
                                    </x-filament::badge>
                                @endif
                            </span>
                        </div>
                    </div>
                </button>
            @empty
                <p class="text-xs text-gray-500 text-center py-4">
                    Tidak ada kode diskon aktif
                </p>
            @endforelse
        </div>

        <x-slot name="footer">
            <x-filament::button color="gray" outlined
                x-on:click="$dispatch('close-modal', { id: 'modalPilihDiskon' })">
                Tutup
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    <x-filament::modal id="previewPembayaran" width="lg" close-on-click-away close-on-escape>
        <div class="space-y-4">
            <h2 class="text-lg font-bold text-center text-success-600">
                RINGKASAN PEMBAYARAN
            </h2>

            <div class="space-y-2 text-sm">
                {{-- Subtotal --}}
                <div class="flex justify-between">
                    <span class="text-gray-600 dark:text-gray-400">Subtotal</span>
                    <span class="font-medium text-gray-600 dark:text-gray-400">
                        Rp {{ number_format($subtotal ?? 0, 0, ',', '.') }}
                    </span>
                </div>

                {{-- Diskon Produk --}}
                @if (($total_diskon_produk ?? 0) > 0)
                    <div class="flex justify-between text-green-600 dark:text-green-400">
                        <span>Diskon Kuantitas</span>
                        <span>-Rp {{ number_format($total_diskon_produk, 0, ',', '.') }}</span>
                    </div>
                @endif

                {{-- Diskon Kode --}}
                @if ($kodeDiskonValid && ($total_diskon_kode ?? 0) > 0)
                    <div class="flex justify-between text-green-600 dark:text-green-400">
                        <span>Diskon Kode ({{ $kodeDiskonValid->kode }})</span>
                        <span>-Rp {{ number_format($total_diskon_kode, 0, ',', '.') }}</span>
                    </div>
                @endif

                {{-- Total Diskon --}}
                @if (!empty($total_diskon) && $total_diskon > 0)
                    <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-700">
                        <span class="font-medium">Total Diskon</span>
                        <span class="font-medium text-green-600 dark:text-green-400">
                            -Rp {{ number_format($total_diskon ?? 0, 0, ',', '.') }}
                        </span>
                    </div>
                @endif

                {{-- Total Akhir (Sebelum Pajak) --}}
                <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-700">
                    <span class="font-medium">Total Akhir</span>
                    <span class="font-semibold">
                        Rp {{ number_format($total_akhir ?? 0, 0, ',', '.') }}
                    </span>
                </div>

                {{-- Pajak PPN --}}
                @if (($nilai_pajak ?? 0) > 0)
                    <div class="flex justify-between text-orange-600 dark:text-orange-400">
                        <span>{{ $pajakPpn->nama }}</span>
                        <span>+Rp {{ number_format($nilai_pajak, 0, ',', '.') }}</span>
                    </div>
                @endif

                {{-- Grand Total --}}
                <div class="flex justify-between pt-3 border-t-2 border-gray-300 dark:border-gray-600">
                    <span class="text-lg font-bold">GRAND TOTAL</span>
                    <span class="text-lg font-bold text-primary-600">
                        Rp {{ number_format($grand_total ?? 0, 0, ',', '.') }}
                    </span>
                </div>

                {{-- Uang Dibayarkan --}}
                <div class="flex justify-between">
                    <span>Uang Dibayarkan</span>
                    <span class="font-medium text-gray-600 dark:text-gray-400">Rp
                        {{ number_format((float) ($this->uangDibayar ?? 0), 0, ',', '.') }}</span>
                </div>

                @if ($uangDibayar > 0)
                    <div
                        class="flex justify-between text-md font-semibold pt-2 border-t border-gray-200 dark:border-gray-700">
                        {{-- Label --}}
                        <span
                            class="
                            text-sm font-medium
                            {{ $statusPembayaran === 'lunas' ? 'text-dark-600 dark:text-dark-400' : 'text-danger-600 dark:text-danger-300' }}
                        ">
                            {{ $statusPembayaran === 'lunas' ? 'Kembalian' : 'Kurang Bayar' }}
                        </span>
                        <div class="flex flex-col items-end space-y-1">
                            {{-- Nominal --}}
                            <span
                                class="
                                text-2xl md:text-3xl font-black tracking-wide text-right break-all
                                {{ $statusPembayaran === 'lunas'
                                    ? 'text-primary-600 dark:text-primary-400'
                                    : 'text-danger-600 dark:text-danger-300' }}
                            ">
                                Rp
                                {{ number_format($statusPembayaran === 'lunas' ? $kembalian ?? 0 : $sisa_pembayaran ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                @endif
            </div>

            <div class="pt-4">
                {{-- Baris pertama: 2 tombol kiri-kanan --}}
                <div class="flex gap-3">
                    <x-filament::button class="w-full font-semibold font-lg" color="primary"
                        wire:click="prosesBayarDanSimpan">
                        Simpan & Kembali
                    </x-filament::button>

                    <x-filament::button class="w-full font-semibold font-lg" color="primary"
                        icon="heroicon-o-printer" wire:click="prosesBayarDanCetak">
                        Simpan & Cetak Struk
                    </x-filament::button>
                </div>

                {{-- Baris kedua: tombol kembali full width --}}
                <div class="mt-3">
                    <x-filament::button color="gray" class="w-full"
                        x-on:click="
                            window.dispatchEvent(
                                new CustomEvent('close-modal', { detail: { id: 'previewPembayaran' } })
                            )
                        ">
                        Kembali
                    </x-filament::button>
                </div>
            </div>
        </div>
    </x-filament::modal>

    <x-filament::modal id="confirmResetKeranjang" width="md" alignment="center">
        <x-slot name="heading">
            Kosongkan Keranjang Belanja
        </x-slot>

        <p class="text-sm text-gray-500 dark:text-gray-400">
            Apakah Anda yakin ingin mengosongkan semua produk dari keranjang belanja?
        </p>

        <x-slot name="footer">
            <div class="flex justify-end gap-3 w-full">
                <x-filament::button color="gray" outlined x-on:click="$dispatch('close-modal', { id: 'confirmResetKeranjang' })">
                    Batal
                </x-filament::button>

                <x-filament::button color="danger" wire:click="resetKeranjang" x-on:click="$dispatch('close-modal', { id: 'confirmResetKeranjang' })">
                    Ya, Kosongkan
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>


    {{-- TomSelect CSS & JS --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" />
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>

    <script>
        // ============================================
        // BLUETOOTH PRINTER CLASS
        // ============================================
        class BluetoothPrinter {
            constructor() {
                this.device = null;
                this.server = null;
                this.characteristic = null;
                // Standard Bluetooth Serial Port Profile UUIDs
                this.serviceUUID = '000018f0-0000-1000-8000-00805f9b34fb';
                this.characteristicUUID = '00002af1-0000-1000-8000-00805f9b34fb';
            }

            async connect() {
                try {
                    // Jika sudah terkoneksi, gunakan koneksi yang ada
                    if (this.device && this.device.gatt.connected && this.characteristic) {
                        return true;
                    }

                    // Jika device ada tapi terputus, coba reconnect tanpa picker
                    if (this.device && !this.device.gatt.connected) {
                        try {
                            console.log('Reconnecting to:', this.device.name);
                            this.server = await this.device.gatt.connect();
                            const service = await this.server.getPrimaryService(this.serviceUUID);
                            this.characteristic = await service.getCharacteristic(this.characteristicUUID);
                            console.log('Bluetooth printer reconnected:', this.device.name);
                            return true;
                        } catch (e) {
                            console.log('Reconnect failed, retrying with picker:', e.message);
                            this.device = null;
                            this.characteristic = null;
                        }
                    }

                    // Coba gunakan device yang sudah diberi izin sebelumnya (tanpa picker)
                    if (navigator.bluetooth.getDevices) {
                        try {
                            const permittedDevices = await navigator.bluetooth.getDevices();
                            if (permittedDevices.length > 0) {
                                const savedName = localStorage.getItem('bt_printer_name');
                                const target = savedName
                                    ? (permittedDevices.find(d => d.name === savedName) || permittedDevices[0])
                                    : permittedDevices[0];

                                console.log('Auto-connecting to permitted device:', target.name);
                                this.device = target;
                                this.server = await this.device.gatt.connect();
                                const service = await this.server.getPrimaryService(this.serviceUUID);
                                this.characteristic = await service.getCharacteristic(this.characteristicUUID);
                                console.log('Bluetooth printer auto-connected:', this.device.name);
                                return true;
                            }
                        } catch (e) {
                            console.log('Auto-connect failed, showing picker:', e.message);
                            this.device = null;
                            this.characteristic = null;
                        }
                    }

                    // Tampilkan picker — pilih device baru
                    this.device = await navigator.bluetooth.requestDevice({
                        acceptAllDevices: true,
                        optionalServices: [this.serviceUUID]
                    });

                    this.server = await this.device.gatt.connect();
                    const service = await this.server.getPrimaryService(this.serviceUUID);
                    this.characteristic = await service.getCharacteristic(this.characteristicUUID);

                    // Simpan nama device agar bisa auto-connect berikutnya
                    localStorage.setItem('bt_printer_name', this.device.name);

                    console.log('Bluetooth printer connected:', this.device.name);
                    return true;
                } catch (error) {
                    console.error('Bluetooth connection error:', error);

                    // Jika gagal dengan UUID default, coba alternatif
                    if (error.message && error.message.includes('No Services matching')) {
                        try {
                            // Alternatif UUID untuk printer thermal
                            const altServiceUUID = '0000ff00-0000-1000-8000-00805f9b34fb';
                            const altCharUUID = '0000ff02-0000-1000-8000-00805f9b34fb';

                            this.device = await navigator.bluetooth.requestDevice({
                                acceptAllDevices: true,
                                optionalServices: [altServiceUUID]
                            });

                            this.server = await this.device.gatt.connect();
                            const service = await this.server.getPrimaryService(altServiceUUID);
                            this.characteristic = await service.getCharacteristic(altCharUUID);

                            localStorage.setItem('bt_printer_name', this.device.name);
                            console.log('Bluetooth printer connected (alt UUID):', this.device.name);
                            return true;
                        } catch (altError) {
                            console.error('Alt Bluetooth connection error:', altError);
                            throw altError;
                        }
                    }
                    throw error;
                }
            }

            async disconnect() {
                if (this.device && this.device.gatt.connected) {
                    await this.device.gatt.disconnect();
                }
                this.characteristic = null;
                this.server = null;
            }

            // Kirim data ke printer dalam chunks (BLE max ~20 bytes per write)
            async sendData(data) {
                if (!this.characteristic) {
                    throw new Error('Printer belum terkoneksi');
                }

                const CHUNK_SIZE = 100; // Ukuran chunk yang aman untuk BLE
                for (let i = 0; i < data.length; i += CHUNK_SIZE) {
                    const chunk = data.slice(i, i + CHUNK_SIZE);
                    await this.characteristic.writeValueWithoutResponse(chunk);
                    // Delay kecil antar chunk untuk stabilitas
                    await new Promise(resolve => setTimeout(resolve, 50));
                }
            }

            // ============================================
            // ESC/POS Command Helpers
            // ============================================
            encodeText(text) {
                const encoder = new TextEncoder();
                return encoder.encode(text);
            }

            // ESC/POS: Initialize printer
            get cmdInit() {
                return new Uint8Array([0x1B, 0x40]);
            }

            // ESC/POS: Center alignment
            get cmdCenter() {
                return new Uint8Array([0x1B, 0x61, 0x01]);
            }

            // ESC/POS: Left alignment
            get cmdLeft() {
                return new Uint8Array([0x1B, 0x61, 0x00]);
            }

            // ESC/POS: Bold ON
            get cmdBoldOn() {
                return new Uint8Array([0x1B, 0x45, 0x01]);
            }

            // ESC/POS: Bold OFF
            get cmdBoldOff() {
                return new Uint8Array([0x1B, 0x45, 0x00]);
            }

            // ESC/POS: Line feed
            cmdFeed(lines = 1) {
                return new Uint8Array([0x1B, 0x64, lines]);
            }

            // ESC/POS: Cut paper
            get cmdCut() {
                return new Uint8Array([0x1D, 0x56, 0x00]);
            }

            // Gabungkan array Uint8Array
            concatArrays(...arrays) {
                const totalLength = arrays.reduce((sum, arr) => sum + arr.length, 0);
                const result = new Uint8Array(totalLength);
                let offset = 0;
                for (const arr of arrays) {
                    result.set(arr, offset);
                    offset += arr.length;
                }
                return result;
            }

            // Format angka ke Rupiah
            formatRupiah(number) {
                return 'Rp' + number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            }

            // Buat baris teks dengan padding
            padLine(left, right, width = 32) {
                const space = width - left.length - right.length;
                if (space < 1) return left + ' ' + right + '\n';
                return left + ' '.repeat(space) + right + '\n';
            }

            // ============================================
            // Generate Receipt dari JSON data
            // ============================================
            generateReceipt(data) {
                const W = 32; // Lebar karakter printer thermal 58mm
                const SEP_EQUAL = '='.repeat(W) + '\n';
                const SEP_DASH = '-'.repeat(W) + '\n';

                let receipt = [];

                // INITIALIZE
                receipt.push(this.cmdInit);

                // HEADER TOKO (Center)
                receipt.push(this.cmdCenter);
                receipt.push(this.cmdBoldOn);
                receipt.push(this.encodeText(data.toko.nama_toko.toUpperCase() + '\n'));
                receipt.push(this.cmdBoldOff);
                receipt.push(this.encodeText(data.toko.alamat + '\n'));
                receipt.push(this.encodeText('Telp: ' + data.toko.telepon + '\n'));
                receipt.push(this.encodeText(data.transaksi.tanggal_transaksi + '\n'));
                receipt.push(this.encodeText(SEP_EQUAL));
                receipt.push(this.cmdFeed(1));

                // INFO TRANSAKSI (Left)
                receipt.push(this.cmdLeft);
                receipt.push(this.encodeText('Kode: ' + data.transaksi.nota_transaksi + '\n'));
                receipt.push(this.encodeText('Kasir: ' + data.transaksi.kasir + '\n'));

                if (data.transaksi.pelanggan) {
                    receipt.push(this.encodeText('Pelanggan: ' + data.transaksi.pelanggan + '\n'));
                }

                receipt.push(this.encodeText('Status: ' + data.transaksi.status_pembayaran + '\n'));
                receipt.push(this.encodeText(SEP_DASH));

                // DETAIL BARANG
                for (const item of data.items) {
                    receipt.push(this.encodeText(item.nama_produk + '\n'));

                    const qtyStr = item.jumlah + ' ' + item.nama_satuan;
                    const hargaStr = this.formatRupiah(item.harga_satuan);
                    const subtotalStr = this.formatRupiah(item.subtotal);
                    receipt.push(this.encodeText(qtyStr + ' x ' + hargaStr + '\n'));
                    receipt.push(this.cmdLeft);
                    receipt.push(this.encodeText(this.padLine('', subtotalStr, W)));

                    if (item.total_diskon > 0) {
                        receipt.push(this.encodeText('  Diskon: -' + this.formatRupiah(item.total_diskon) + '\n'));
                    }
                }

                // RINGKASAN
                receipt.push(this.encodeText(SEP_EQUAL));
                receipt.push(this.encodeText(this.padLine('Subtotal', this.formatRupiah(data.ringkasan.subtotal), W)));

                if (data.ringkasan.total_diskon_produk > 0) {
                    receipt.push(this.encodeText(this.padLine('Diskon Produk', '-' + this.formatRupiah(data.ringkasan.total_diskon_produk), W)));
                }

                if (data.ringkasan.total_diskon_kode > 0) {
                    let kodeLabel = 'Diskon Kode';
                    if (data.ringkasan.kode_diskon) {
                        kodeLabel += ' (' + data.ringkasan.kode_diskon + ')';
                    }
                    receipt.push(this.encodeText(this.padLine(kodeLabel, '-' + this.formatRupiah(data.ringkasan.total_diskon_kode), W)));
                }

                if (data.ringkasan.total_diskon > 0) {
                    receipt.push(this.encodeText(this.padLine('Total Diskon', '-' + this.formatRupiah(data.ringkasan.total_diskon), W)));
                }

                receipt.push(this.encodeText(SEP_DASH));
                receipt.push(this.encodeText(this.padLine('Total Akhir', this.formatRupiah(data.ringkasan.total_akhir), W)));

                if (data.ringkasan.nilai_pajak > 0) {
                    const ppnLabel = 'PPN ' + data.ringkasan.persen_pajak + '%';
                    receipt.push(this.encodeText(this.padLine(ppnLabel, '+' + this.formatRupiah(data.ringkasan.nilai_pajak), W)));
                }

                // GRAND TOTAL
                receipt.push(this.cmdBoldOn);
                receipt.push(this.encodeText(this.padLine('GRAND TOTAL', this.formatRupiah(data.ringkasan.grand_total), W)));
                receipt.push(this.cmdBoldOff);

                receipt.push(this.encodeText(SEP_DASH));
                receipt.push(this.encodeText(this.padLine('Uang Bayar', this.formatRupiah(data.ringkasan.total_bayar), W)));

                if (data.ringkasan.status_pembayaran === 'lunas') {
                    receipt.push(this.encodeText(this.padLine('Kembalian', this.formatRupiah(data.ringkasan.kembalian), W)));
                } else {
                    receipt.push(this.encodeText(this.padLine('Sisa Bayar', this.formatRupiah(data.ringkasan.sisa_pembayaran), W)));
                }

                receipt.push(this.encodeText(this.padLine('Metode', data.ringkasan.metode_pembayaran, W)));

                // FOOTER
                receipt.push(this.cmdFeed(1));
                receipt.push(this.cmdCenter);
                receipt.push(this.encodeText(SEP_EQUAL));
                receipt.push(this.encodeText('~ Terima Kasih ~\n'));
                receipt.push(this.encodeText('Barang yang sudah dibeli\n'));
                receipt.push(this.encodeText('tidak dapat dikembalikan.\n'));
                receipt.push(this.cmdFeed(30));
                receipt.push(this.cmdCut);

                // Gabungkan semua
                return this.concatArrays(...receipt);
            }

            // ============================================
            // Print receipt dari JSON data
            // ============================================
            async printReceipt(data) {
                const connected = await this.connect();
                if (!connected) {
                    throw new Error('Gagal menghubungkan ke printer Bluetooth');
                }

                const receiptData = this.generateReceipt(data);
                await this.sendData(receiptData);
            }

            // Test print
            async testPrint() {
                const connected = await this.connect();
                if (!connected) {
                    throw new Error('Gagal menghubungkan ke printer Bluetooth');
                }

                const testData = this.concatArrays(
                    this.cmdInit,
                    this.cmdCenter,
                    this.cmdBoldOn,
                    this.encodeText('=== TEST PRINT ===\n'),
                    this.cmdBoldOff,
                    this.encodeText('Bluetooth Printer OK\n'),
                    this.encodeText(new Date().toLocaleString('id-ID') + '\n'),
                    this.encodeText('Printer: ' + (this.device?.name || 'Unknown') + '\n'),
                    this.cmdFeed(3),
                    this.cmdCut
                );

                await this.sendData(testData);
            }
        }

        // Global instance printer Bluetooth
        // Guard: jangan reset instance saat Livewire re-render (device akan hilang)
        if (!window.bluetoothPrinter) {
            window.bluetoothPrinter = new BluetoothPrinter();
        }

        document.addEventListener('DOMContentLoaded', function() {
            const focusProdukInput = () => {
                setTimeout(() => {
                    const barcodeInput = document.getElementById('barcodeProduk');
                    if (barcodeInput) {
                        barcodeInput.focus();
                        return;
                    }

                    if (window.produkTomSelect) {
                        window.produkTomSelect.focus();
                        return;
                    }

                    const produkSelect = document.querySelector('.produk-select');
                    if (produkSelect) {
                        produkSelect.focus();
                    }
                }, 150);
            };

            // === TomSelect Produk ===
            const produkSelect = document.querySelector('.produk-select');
            if (produkSelect) {
                const tomSelect = new TomSelect(produkSelect, {
                    create: false,
                    sortField: {
                        field: 'text',
                        direction: 'asc'
                    },
                    onChange(value) {
                        @this.set('produkId', value || null);
                    }
                });

                // 💡 Simpan ke global agar bisa diakses dari event Livewire
                window.produkTomSelect = tomSelect;

                produkSelect.addEventListener('keydown', function(e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        @this.call('tambahKeKeranjang');
                    }
                });
            }

            focusProdukInput();

            document.addEventListener('reset-produk-select', () => {
                if (window.produkTomSelect) {
                    window.produkTomSelect.clear();
                }
            });

            // === TomSelect untuk Pelanggan ===
            const pelangganSelect = document.querySelector('.pelanggan-select');
            if (pelangganSelect) {
                window.pelangganTomSelect = new TomSelect(pelangganSelect, {
                    create: false,
                    placeholder: '-- Pilih Pelanggan --',
                    onChange(value) {
                        @this.set('pelangganId', value || null);
                    }
                });
            }

            // === TomSelect untuk Shift ===
            const shiftSelect = document.querySelector('.shift-select');
            if (shiftSelect) {
                window.shiftTomSelect = new TomSelect(shiftSelect, {
                    create: false,
                    placeholder: '-- Pilih Shift --',
                    allowEmptyOption: true,
                    onChange(value) {
                        @this.set('shiftId', value || null);
                    }
                });
            }

            // === TomSelect untuk Metode Pembayaran ===
            const metodePembayaranSelect = document.querySelector('.metode-pembayaran');
            if (metodePembayaranSelect) {
                window.metodePembayaranTomSelect = new TomSelect(metodePembayaranSelect, {
                    create: false,
                    placeholder: '-- Pilih Metode --',
                    onChange(value) {
                        @this.set('metodePembayaranId', value || null);
                    }
                });
            }

            // === Deteksi iscash pada Metode Pembayaran ===
            const metodeSelect = document.querySelector("#metodePembayaranId");
            const inputUang = document.getElementById('input-uang');
            const totalInput = document.getElementById('grandTotal');

            if (metodeSelect && inputUang && totalInput) {
                metodeSelect.addEventListener('change', function() {
                    const isCash = metodeSelect.options[metodeSelect.selectedIndex].getAttribute('isCash');
                    const showCashButtons = isCash !== 'false';
                    window.dispatchEvent(new CustomEvent('toggle-cash-buttons', {
                        detail: { show: showCashButtons }
                    }));

                    if (isCash === 'false') {
                        // non-cash → otomatis isi dengan grand total
                        inputUang.value = parseInt(totalInput.value || '0');
                        inputUang.readOnly = true;

                        // trigger Livewire agar property uangDibayar ikut ter-update
                        inputUang.dispatchEvent(new Event('input'));
                    } else {
                        // cash → kasir isi manual
                        inputUang.value = '';
                        inputUang.readOnly = false;
                    }
                });

                const selectedOption = metodeSelect.options[metodeSelect.selectedIndex];
                const initialIsCash = selectedOption ? selectedOption.getAttribute('isCash') !== 'false' : false;
                window.dispatchEvent(new CustomEvent('toggle-cash-buttons', {
                    detail: { show: initialIsCash }
                }));
            }

            // === Event: Fokus Produk ===
            Livewire.on('fokus-produk', () => {
                focusProdukInput();
            });

            // === Event: Fokus Metode Pembayaran ===
            Livewire.on('fokus-metode-pembayaran', () => {
                setTimeout(() => {
                    if (window.metodePembayaranTomSelect) {
                        window.metodePembayaranTomSelect.focus();
                    }
                }, 100);
            });


            // === Event: Refresh TomSelect Pelanggan ===
            Livewire.on('refresh-pelanggan-select', () => {
                if (window.pelangganTomSelect) {
                    window.pelangganTomSelect.sync();
                }
            });

            // === Event: Cetak Struk (Local) ===
            window.addEventListener('cetak-struk', event => {
                const transaksiId = event.detail.transaksiId;
                if (!transaksiId) {
                    alert("Transaksi ID tidak tersedia!");
                    return;
                }

                const win = window.open(`/transaksi/${transaksiId}/cetak-struk`, '_blank');
                if (win) {
                    win.focus();
                } else {
                    alert("Popup diblokir! Harap izinkan pop-up untuk situs ini.");
                }
            });

            document.addEventListener('livewire:navigated', function () {
                focusProdukInput();
            });

            // === Event: Cetak Struk via Bluetooth ===
            Livewire.on('cetak-struk-bluetooth', async (params) => {
                const transaksiId = params.transaksiId || params[0]?.transaksiId;
                if (!transaksiId) {
                    alert('Transaksi ID tidak tersedia untuk cetak Bluetooth!');
                    return;
                }

                try {
                    // 1. Fetch data struk dari server
                    const response = await fetch(`/transaksi/${transaksiId}/struk-data`);
                    if (!response.ok) {
                        throw new Error('Gagal mengambil data struk');
                    }
                    const data = await response.json();

                    // 2. Cetak via Bluetooth
                    await window.bluetoothPrinter.printReceipt(data);

                    console.log('Cetak Bluetooth berhasil!');
                } catch (error) {
                    console.error('Error cetak Bluetooth:', error);
                    alert('Gagal mencetak via Bluetooth: ' + error.message +
                        '\n\nPastikan:\n- Printer Bluetooth sudah menyala\n- Browser mendukung Web Bluetooth (gunakan Chrome)\n- Koneksi HTTPS atau localhost');
                }
            });

            // === Event: Test Print Bluetooth (dari Pengaturan Printer) ===
            window.addEventListener('test-print-bluetooth', async () => {
                try {
                    await window.bluetoothPrinter.testPrint();
                    alert('Test print Bluetooth berhasil!');
                } catch (error) {
                    console.error('Error test print Bluetooth:', error);
                    alert('Gagal test print Bluetooth: ' + error.message +
                        '\n\nPastikan:\n- Printer Bluetooth sudah menyala\n- Browser mendukung Web Bluetooth (gunakan Chrome)\n- Koneksi HTTPS atau localhost');
                }
            });
        });
    </script>
</x-filament-panels::page>
