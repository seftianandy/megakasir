{{--
    MOBILE — SCREEN 1: KASIR
    Di-include oleh kasir-mobile.blade.php (adaptive wrapper).
    Layout mengikuti docs/mobile-ui-improvement.md:
    Header → Search → Produk (grid-cols-2) → Keranjang → Spacer → Sticky Checkout → Bottom Nav
    Seluruh state & aksi memakai Livewire Kasir yang sama dengan desktop.
--}}
<div x-show="!$wire.showMobilePayment" style="display:flex; flex-direction:column; height:100dvh;">

    {{-- Header: 56px, logo + nama aplikasi + tanggal --}}
    <header class="flex-shrink-0 flex items-center justify-between px-4 shadow-sm"
        style="height:56px; background:var(--mk-primary); color:var(--mk-on-primary); z-index:30;">
        <div class="flex items-center gap-2">
            <span class="material-symbols-outlined" style="font-size:24px;">storefront</span>
            <span class="font-semibold text-base">MegaKasir</span>
        </div>
        <span class="text-xs opacity-75">{{ now()->translatedFormat('d M Y') }}</span>
    </header>

    {{-- Satu scroll utama --}}
    <main class="flex-1 overflow-y-auto mk-no-scrollbar"
        style="padding-bottom:calc(170px + env(safe-area-inset-bottom));">

        {{-- Search: 48px, rounded-xl, 16px dari header & ke product list --}}
        <div class="px-4" style="padding-top:16px; padding-bottom:16px;">
            @if ($gunakanOpsiPilihanProduk)
                <div wire:ignore>
                    <select id="mk-mob-produkId"
                        class="mk-mob-produk-select w-full rounded-xl border px-3 text-sm"
                        style="height:48px; background:var(--mk-surface-container-lowest);
                               border-color:var(--mk-outline-variant);
                               color:var(--mk-on-surface);">
                        <option value="">Cari produk atau barcode...</option>
                        @foreach (\App\Models\Produk::where('is_active',true)->orderBy('nama_produk')->get() as $p)
                            <option value="{{ $p->id }}">
                                @if($p->barcode){{ $p->barcode }} — @endif
                                {{ $p->nama_produk }} (Stok: {{ $p->stok }})
                            </option>
                        @endforeach
                    </select>
                </div>
            @else
                <div class="relative">
                    <span class="material-symbols-outlined absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none"
                        style="font-size:20px; color:var(--mk-on-surface-variant);">search</span>
                    <input type="text" wire:model="barcodeProduk"
                        wire:keydown.enter.prevent="handleBarcodeProduk"
                        placeholder="Cari produk atau barcode..." autocomplete="off"
                        class="w-full rounded-xl border pl-11 pr-4 text-sm"
                        style="height:48px; background:var(--mk-surface-container-lowest);
                               border-color:var(--mk-outline-variant);
                               color:var(--mk-on-surface);"/>
                </div>
            @endif
        </div>

        {{-- Product Grid: grid-cols-2, gap 16px, padding halaman 16px --}}
        @php
            $quickProduk = \App\Models\Produk::where('is_active', true)
                ->with(['kategoriProduk', 'penitipanItem.penitipan.penjual'])
                ->orderBy('nama_produk')
                ->limit(8)
                ->get();
        @endphp
        @if($quickProduk->isNotEmpty())
        <div class="px-4" style="margin-bottom:24px;">
            <h2 class="font-semibold text-sm mb-3" style="color:var(--mk-on-surface);">Produk</h2>
            {{-- grid-cols-2 inline: utility Tailwind tidak ter-compile di build Filament --}}
            <div style="display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:16px;">
                @foreach($quickProduk as $qp)
                <button type="button" wire:key="mk-mob-quick-{{ $qp->id }}"
                    wire:click="$set('produkId', {{ $qp->id }})"
                    class="rounded-2xl border shadow-sm p-3 text-left transition duration-200 active:scale-95"
                    style="background:var(--mk-surface-container-lowest); border-color:var(--mk-outline-variant); min-height:44px;">
                    {{-- Gambar 1:1, object-cover, placeholder icon box --}}
                    <div class="w-full aspect-square rounded-xl mb-2 overflow-hidden flex items-center justify-center"
                        style="background:var(--mk-surface-container-high);">
                        @if($qp->gambar)
                            <img src="{{ asset('storage/'.$qp->gambar) }}" loading="lazy"
                                alt="{{ $qp->nama_produk }}" class="w-full h-full object-cover">
                        @else
                            <span class="material-symbols-outlined opacity-40"
                                style="font-size:36px; color:var(--mk-on-surface-variant);">package_2</span>
                        @endif
                    </div>
                    {{-- Nama Produk: 14px semibold --}}
                    <p class="text-sm font-semibold truncate" style="color:var(--mk-on-surface);">{{ $qp->nama_produk }}</p>
                    {{-- Nama Penjual (titipan) / kategori: 12px abu --}}
                    <p class="text-xs truncate" style="color:var(--mk-on-surface-variant);">
                        {{ $qp->penitipanItem?->penitipan?->penjual?->nama ?? $qp->kategoriProduk?->nama_kategori ?? '—' }}
                    </p>
                    {{-- Harga: 18px bold primary --}}
                    <p class="text-lg font-bold mt-0.5" style="color:var(--mk-primary); letter-spacing:-.01em;">
                        Rp {{ number_format($qp->harga_jual, 0, ',', '.') }}
                    </p>
                </button>
                @endforeach
            </div>
        </div>
        @endif

        {{-- Keranjang --}}
        <div class="px-4">
            <div class="flex justify-between items-center mb-3">
                <h2 class="font-semibold text-sm" style="color:var(--mk-on-surface);">
                    Keranjang
                    <span class="font-normal text-xs" style="color:var(--mk-on-surface-variant);">({{ $totalItemDanQty ?? '0 (0)' }})</span>
                </h2>
                @if(!empty($cart))
                <button type="button" x-on:click="$dispatch('open-modal',{id:'confirmResetKeranjang'})"
                    class="text-xs flex items-center gap-1 min-h-[44px] transition active:scale-95" style="color:var(--mk-error);">
                    <span class="material-symbols-outlined" style="font-size:16px;">delete</span>
                    Kosongkan
                </button>
                @endif
            </div>

            {{-- Skeleton loading saat keranjang diproses --}}
            <div wire:loading.delay wire:target="tambahKeKeranjang, updateJumlah, hapusItem, produkId" class="space-y-3 mb-3">
                <div class="mk-skeleton" style="height:88px;"></div>
            </div>

            @if(empty($cart))
            {{-- Empty state informatif, maks 180px --}}
            <div class="flex flex-col items-center justify-center rounded-2xl border gap-1.5"
                style="max-height:180px; padding:24px 16px;
                       background:var(--mk-surface-container-lowest);
                       border-color:var(--mk-outline-variant);
                       color:var(--mk-on-surface-variant);">
                <span class="material-symbols-outlined opacity-50" style="font-size:28px;">shopping_cart</span>
                <p class="text-sm font-medium" style="color:var(--mk-on-surface);">Keranjang masih kosong</p>
                <p class="text-xs opacity-70">Cari produk untuk mulai transaksi.</p>
            </div>
            @else
            <div class="space-y-3">
                @foreach(array_reverse($cart, true) as $index => $item)
                <div wire:key="mk-mob-{{ $index }}-{{ $item['produk_id'] }}"
                    class="rounded-2xl border shadow-sm p-4 flex gap-3 items-center transition duration-200"
                    style="background:var(--mk-surface-container-lowest); border-color:var(--mk-outline-variant);">
                    <div class="w-14 h-14 rounded-lg flex-shrink-0 overflow-hidden flex items-center justify-center"
                        style="background:var(--mk-surface-container-high);">
                        @if($item['gambar'])
                            <img src="{{ $item['gambar'] }}" loading="lazy"
                                alt="{{ $item['nama'] }}" class="w-full h-full object-cover">
                        @else
                            <span class="material-symbols-outlined opacity-40"
                                style="font-size:24px; color:var(--mk-on-surface-variant);">package_2</span>
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="font-semibold text-sm truncate" style="color:var(--mk-on-surface);">{{ $item['nama'] }}</p>
                        <p class="text-xs mt-0.5" style="color:var(--mk-on-surface-variant);">
                            Rp {{ number_format($item['harga_satuan'], 0, ',', '.') }} / {{ $item['nama_satuan'] }}
                        </p>
                        @if($item['diskon_qty'] > 0)
                        <p class="text-xs mt-0.5" style="color:#16a34a;">
                            -Rp {{ number_format($item['diskon_qty'], 0, ',', '.') }}
                        </p>
                        @endif
                        {{-- Quantity stepper: tombol bulat 36px, touch area 44px --}}
                        <div class="flex items-center gap-2 mt-2">
                            <button type="button"
                                wire:click="updateJumlah({{ $index }}, {{ $cart[$index]['jumlah'] - 1 }})"
                                class="flex items-center justify-center transition active:scale-95"
                                style="width:44px; height:44px; margin:-4px;">
                                <span class="flex items-center justify-center rounded-full border font-bold"
                                    style="width:36px; height:36px; border-color:var(--mk-outline-variant);
                                           color:var(--mk-primary); background:var(--mk-surface-container);">−</span>
                            </button>
                            <span class="w-8 text-center text-sm font-semibold" style="color:var(--mk-on-surface);">
                                {{ $item['jumlah'] }}
                            </span>
                            <button type="button"
                                wire:click="updateJumlah({{ $index }}, {{ $cart[$index]['jumlah'] + 1 }})"
                                class="flex items-center justify-center transition active:scale-95"
                                style="width:44px; height:44px; margin:-4px;">
                                <span class="flex items-center justify-center rounded-full border font-bold"
                                    style="width:36px; height:36px; border-color:var(--mk-outline-variant);
                                           color:var(--mk-primary); background:var(--mk-surface-container);">+</span>
                            </button>
                        </div>
                    </div>
                    <div class="flex flex-col items-end gap-2 flex-shrink-0">
                        <p class="font-bold text-sm" style="color:var(--mk-primary);">
                            Rp {{ number_format($item['total'], 0, ',', '.') }}
                        </p>
                        <button type="button" wire:click="hapusItem({{ $index }})"
                            class="flex items-center justify-center transition active:scale-95"
                            style="width:44px; height:44px; margin:-4px;">
                            <span class="flex items-center justify-center rounded-full"
                                style="width:36px; height:36px; background:#fee2e2; color:#dc2626;">
                                <span class="material-symbols-outlined" style="font-size:18px;">close</span>
                            </span>
                        </button>
                    </div>
                </div>
                @endforeach
            </div>
            @endif
        </div>

    </main>

    {{-- Sticky Checkout + Bottom Navigation --}}
    <div class="flex-shrink-0" style="position:sticky; bottom:0; z-index:40;">
        @if(!empty($cart))
        {{-- Sticky checkout: radius 24px, shadow-lg, padding 16px, di atas bottom nav --}}
        <div class="px-4 pb-3 pt-2">
            <button type="button" wire:click="$set('showMobilePayment', true)"
                class="w-full shadow-lg flex items-center justify-between transition active:scale-95"
                style="border-radius:24px; padding:16px;
                       background:var(--mk-primary); color:var(--mk-on-primary);">
                <div class="flex flex-col text-left">
                    <span class="font-bold text-sm">{{ count($cart) }} Item</span>
                    <span class="text-xs opacity-80">Rp {{ number_format($grand_total ?? 0, 0, ',', '.') }}</span>
                </div>
                <span class="flex items-center gap-1 font-bold text-base">
                    Checkout
                    <span class="material-symbols-outlined" style="font-size:20px;">arrow_forward</span>
                </span>
            </button>
        </div>
        @endif
        {{-- Bottom nav: 64px, icon 24px, label 11px, safe area --}}
        <nav class="flex justify-around items-center px-4 border-t"
            style="background:var(--mk-surface-container-lowest); border-color:var(--mk-outline-variant);
                   height:calc(64px + env(safe-area-inset-bottom));
                   padding-bottom:env(safe-area-inset-bottom);">
            <a href="{{ url('/admin') }}"
                class="flex flex-col items-center justify-center gap-0.5 transition active:scale-95"
                style="min-width:44px; min-height:44px;">
                <span class="material-symbols-outlined mk-icon-fill" style="font-size:24px; color:var(--mk-primary);">home</span>
                <span class="font-semibold" style="font-size:11px; color:var(--mk-primary);">Beranda</span>
            </a>
            <button type="button" x-on:click="$dispatch('open-modal',{id:'showModalTambahPelanggan'})"
                class="flex flex-col items-center justify-center gap-0.5 transition active:scale-95"
                style="min-width:44px; min-height:44px;">
                <span class="material-symbols-outlined" style="font-size:24px; color:var(--mk-on-surface-variant);">group</span>
                <span class="font-medium" style="font-size:11px; color:var(--mk-on-surface-variant);">Member</span>
            </button>
            <a href="{{ url('/admin/pengaturan/pengaturan-toko') }}"
                class="flex flex-col items-center justify-center gap-0.5 transition active:scale-95"
                style="min-width:44px; min-height:44px;">
                <span class="material-symbols-outlined" style="font-size:24px; color:var(--mk-on-surface-variant);">settings</span>
                <span class="font-medium" style="font-size:11px; color:var(--mk-on-surface-variant);">Pengaturan</span>
            </a>
        </nav>
    </div>

    {{-- Bottom Sheet: pilih opsi pembelian (paket/eceran) --}}
    @if($selectedProduk && count($opsiSatuan) > 1)
    <div class="fixed inset-0" style="z-index:60;">
        {{-- Overlay --}}
        <div class="absolute inset-0 mk-overlay" style="background:rgba(0,0,0,.45);"
            wire:click="$set('produkId', null)"></div>
        {{-- Sheet (animasi opacity + translate-y) --}}
        <div class="absolute bottom-0 left-0 right-0 rounded-t-2xl px-4 pt-4 mk-sheet"
            style="background:var(--mk-surface-container-lowest); box-shadow:0 -4px 24px rgba(0,0,0,.2);
                   padding-bottom:calc(24px + env(safe-area-inset-bottom));">
            <div class="w-10 h-1 rounded-full mx-auto mb-4" style="background:var(--mk-outline-variant);"></div>

            <p class="font-semibold text-base truncate" style="color:var(--mk-on-surface);">
                {{ $selectedProduk['nama_produk'] }}
            </p>
            <p class="text-xs mb-4" style="color:var(--mk-on-surface-variant);">
                Stok: {{ $selectedProduk['stok_display'] }}
            </p>

            {{-- Opsi satuan --}}
            <p class="text-xs font-semibold uppercase mb-2"
                style="color:var(--mk-on-surface-variant); letter-spacing:.05em;">Opsi Pembelian</p>
            <div class="mb-4" style="display:grid; grid-template-columns:repeat(2, minmax(0,1fr)); gap:8px;">
                @foreach($opsiSatuan as $opsi)
                <button type="button" wire:key="mk-mob-satuan-{{ $opsi['value'] }}"
                    wire:click="$set('selectedSatuan', '{{ $opsi['value'] }}')"
                    class="rounded-xl border p-3 text-left transition duration-200 active:scale-95"
                    style="{{ $selectedSatuan === $opsi['value']
                        ? 'border-width:2px;border-color:var(--mk-primary);background:rgba(18,100,101,.07);'
                        : 'border-color:var(--mk-outline-variant);background:var(--mk-surface-container);' }}">
                    <p class="text-sm font-semibold" style="color:var(--mk-on-surface);">{{ $opsi['label'] }}</p>
                    <p class="text-xs font-bold mt-0.5" style="color:var(--mk-primary);">
                        Rp {{ number_format($opsi['harga'], 0, ',', '.') }}
                    </p>
                    @if(!empty($opsi['isi']))
                    <p class="mt-0.5" style="font-size:11px; color:var(--mk-on-surface-variant);">Isi: {{ $opsi['isi'] }}</p>
                    @endif
                </button>
                @endforeach
            </div>

            {{-- Qty stepper: tombol bulat 36px, touch area 44px --}}
            <p class="text-xs font-semibold uppercase mb-2"
                style="color:var(--mk-on-surface-variant); letter-spacing:.05em;">Jumlah</p>
            <div class="flex items-center justify-center gap-3 mb-5">
                <button type="button" wire:click="$set('jumlah', {{ max(1, (int) $jumlah - 1) }})"
                    class="flex items-center justify-center transition active:scale-95"
                    style="width:44px; height:44px;">
                    <span class="flex items-center justify-center rounded-full border font-bold text-lg"
                        style="width:36px; height:36px; border-color:var(--mk-outline-variant);
                               color:var(--mk-primary); background:var(--mk-surface-container);">−</span>
                </button>
                <span class="w-12 text-center text-xl font-bold" style="color:var(--mk-on-surface);">{{ $jumlah }}</span>
                <button type="button" wire:click="$set('jumlah', {{ (int) $jumlah + 1 }})"
                    class="flex items-center justify-center transition active:scale-95"
                    style="width:44px; height:44px;">
                    <span class="flex items-center justify-center rounded-full border font-bold text-lg"
                        style="width:36px; height:36px; border-color:var(--mk-outline-variant);
                               color:var(--mk-primary); background:var(--mk-surface-container);">+</span>
                </button>
            </div>

            {{-- Aksi --}}
            <div class="flex gap-2">
                <button type="button" wire:click="$set('produkId', null)"
                    class="px-5 py-3.5 rounded-xl font-semibold text-sm border transition active:scale-95"
                    style="min-height:44px; border-color:var(--mk-outline-variant);
                           color:var(--mk-on-surface-variant); background:var(--mk-surface-container);">
                    Batal
                </button>
                <button type="button" wire:click="tambahKeKeranjang" wire:loading.attr="disabled"
                    class="flex-1 py-3.5 rounded-xl font-bold text-sm transition active:scale-95"
                    style="min-height:44px; background:var(--mk-primary); color:var(--mk-on-primary);">
                    <span wire:loading.remove wire:target="tambahKeKeranjang">Tambah ke Keranjang</span>
                    <span wire:loading wire:target="tambahKeKeranjang">Menambahkan...</span>
                </button>
            </div>
        </div>
    </div>
    @endif

</div>{{-- /screen 1 --}}
