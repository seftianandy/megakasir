<x-filament-panels::page>
    <div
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
        x-on:toggle-cash-buttons.window="showCashButtons = $event.detail.show"
        class="fi-mk-shell fixed inset-0 flex flex-col overflow-hidden mk-shell-container"
    >
        <style>
            body {
                overflow: hidden !important;
            }
            .fi-mk-shell {
                --mk-primary: #126465;
                --mk-on-primary: #ffffff;
                --mk-primary-container: #347d7e;
                --mk-on-primary-container: #e0ffff;
                --mk-secondary: #994700;
                --mk-secondary-container: #fd934c;
                --mk-on-secondary-container: #6c3000;
                --mk-error: #ba1a1a;
                --mk-surface: #f6fafe;
                --mk-surface-container-lowest: #ffffff;
                --mk-surface-container-low: #f0f4f8;
                --mk-surface-container: #eaeef2;
                --mk-surface-container-high: #e4e9ed;
                --mk-surface-container-highest: #dfe3e7;
                --mk-outline-variant: #bec8c8;
                --mk-on-surface: #171c1f;
                --mk-on-surface-variant: #3f4948;
                font-family: 'Inter', sans-serif;
                font-size: 12px;
            }
            .dark .fi-mk-shell {
                --mk-surface: #15191c;
                --mk-surface-container-lowest: #101315;
                --mk-surface-container-low: #1b2023;
                --mk-surface-container: #1f2427;
                --mk-surface-container-high: #272d30;
                --mk-surface-container-highest: #313739;
                --mk-outline-variant: #3a4142;
                --mk-on-surface: #e2e6e9;
                --mk-on-surface-variant: #bfc8c7;
            }
            .fi-mk-shell.mk-shell-container {
                height: 100vh;
                width: 100vw;
                background-color: var(--mk-surface-container);
                z-index: 10;
            }
            .fi-mk-shell .mk-font-mono { font-family: 'JetBrains Mono', monospace; }
            .fi-mk-shell .mk-grand-total { font-size: 28px; line-height: 1.05; letter-spacing: -0.02em; font-weight: 800; }

            /* Table Styling */
            .fi-mk-shell table.mk-table th, .fi-mk-shell table.mk-table td { border-bottom: 1px solid var(--mk-outline-variant); }
            .fi-mk-shell table.mk-table th {
                padding: 6px 10px;
                font-weight: 600;
                font-size: 11px;
            }
            .fi-mk-shell table.mk-table td {
                padding: 6px 10px;
                vertical-align: middle;
                font-size: 12px;
            }
            .fi-mk-shell table.mk-table tbody tr:hover {
                background-color: var(--mk-surface-container-low) !important;
            }

            .fi-mk-shell .mk-no-scrollbar::-webkit-scrollbar { display: none; }
            .fi-mk-shell .mk-no-scrollbar { scrollbar-width: none; }

            /* Sidebar select styling - boxed input style, fixed-width for standalone use */
            .fi-mk-shell .mk-sidebar-select {
                width: 200px;
                min-width: 200px;
                max-width: 200px;
                flex-shrink: 0;
            }
            .fi-mk-shell .mk-sidebar-select .ts-wrapper {
                width: 200px !important;
                min-width: 200px !important;
            }
            .fi-mk-shell .mk-sidebar-select .ts-control,
            .fi-mk-shell .mk-grid-select .ts-control {
                min-height: 30px !important;
                height: 30px !important;
                border-radius: 4px !important;
                border: 1px solid var(--mk-outline-variant) !important;
                background-color: var(--mk-surface-container-lowest) !important;
                box-shadow: none !important;
                padding: 0 8px !important;
                display: flex !important;
                align-items: center !important;
                font-size: 12px !important;
                color: var(--mk-on-surface) !important;
                overflow: hidden !important;
                white-space: nowrap !important;
                text-overflow: ellipsis !important;
            }
            .fi-mk-shell .mk-sidebar-select .ts-control .item,
            .fi-mk-shell .mk-grid-select .ts-control .item {
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                white-space: nowrap !important;
                max-width: 140px !important;
            }
            .fi-mk-shell .mk-sidebar-select .ts-dropdown {
                border-radius: 4px !important;
                border-color: var(--mk-outline-variant) !important;
                background-color: var(--mk-surface-container-lowest) !important;
                overflow: hidden !important;
                font-size: 12px !important;
                width: 240px !important;
                min-width: 200px !important;
            }
            .fi-mk-shell .mk-grid-select .ts-dropdown {
                border-radius: 4px !important;
                border-color: var(--mk-outline-variant) !important;
                background-color: var(--mk-surface-container-lowest) !important;
                overflow: hidden !important;
                font-size: 12px !important;
            }
            .fi-mk-shell .mk-sidebar-select .ts-control input,
            .fi-mk-shell .mk-grid-select .ts-control input {
                color: var(--mk-on-surface) !important;
                font-size: 12px !important;
            }
            .fi-mk-shell .mk-product-field {
                min-width: 260px;
                flex: 1 1 auto;
            }
            .fi-mk-shell .mk-product-prefix {
                min-width: 76px;
                padding: 0 12px;
                height: 36px;
                display: flex;
                align-items: center;
                justify-content: center;
                border-top: 1px solid var(--mk-outline-variant);
                border-right: 1px solid var(--mk-outline-variant);
                border-bottom: 1px solid var(--mk-outline-variant);
                background: var(--mk-surface-container);
                color: var(--mk-on-surface-variant);
                font-size: 11px;
                font-weight: 700;
                letter-spacing: 0.06em;
                text-transform: uppercase;
                white-space: nowrap;
                flex-shrink: 0;
            }
            .fi-mk-shell .mk-product-control {
                flex: 1 1 auto;
                min-width: 0;
                position: relative;
            }
            .fi-mk-shell .mk-product-control .ts-wrapper {
                width: 100% !important;
                min-width: 0;
                max-width: 100% !important;
                position: relative;
                z-index: 30;
                height: 36px !important;
                overflow: hidden !important;
            }
            .fi-mk-shell .mk-product-control .ts-control {
                min-height: 36px !important;
                height: 36px !important;
                max-height: 36px !important;
                width: 100%;
                border: 0 !important;
                border-radius: 0;
                background: transparent !important;
                box-shadow: none !important;
                padding: 0 10px !important;
                display: flex !important;
                align-items: center !important;
                overflow: hidden !important;
                white-space: nowrap !important;
                line-height: 36px !important;
            }
            .fi-mk-shell .mk-product-control .ts-control .item {
                display: inline-block !important;
                max-width: 100% !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                white-space: nowrap !important;
                line-height: 36px !important;
                vertical-align: middle !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .fi-mk-shell .mk-product-control .ts-control input {
                height: 34px !important;
                line-height: 34px !important;
                margin: 0 !important;
                padding: 0 !important;
                font-size: inherit !important;
            }
            .fi-mk-shell .mk-product-control .ts-dropdown {
                z-index: 9999;
                border-radius: 12px;
                border: 1px solid var(--mk-outline-variant);
                background: var(--mk-surface-container-lowest);
                box-shadow: 0 14px 30px rgba(0, 0, 0, 0.12);
                width: auto;
                min-width: 100%;
                max-width: none;
            }
            .fi-mk-shell .mk-product-control .ts-dropdown .option {
                padding: 10px 12px;
                font-size: 13px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            .fi-mk-shell .mk-top-info-label {
                font-size: 9px;
                line-height: 1;
                letter-spacing: 0.08em;
                text-transform: uppercase;
                color: var(--mk-on-surface-variant);
            }
            .fi-mk-shell .mk-top-info-value {
                font-size: 11px;
                font-weight: 700;
                color: var(--mk-on-surface);
            }
            .fi-mk-shell .mk-inline-field-label {
                font-size: 9px;
                font-weight: 700;
                line-height: 1;
                letter-spacing: 0.08em;
                text-transform: uppercase;
                color: var(--mk-on-surface-variant);
            }

            /* Parent-state selectors for payment status radios */
            .fi-mk-shell .mk-pay-status-lunas:has(input:checked) {
                border-color: var(--mk-primary) !important;
                background-color: color-mix(in srgb, var(--mk-primary) 5%, transparent) !important;
            }
            .fi-mk-shell .mk-pay-status-kasbon:has(input:checked) {
                border-color: var(--mk-error) !important;
                background-color: color-mix(in srgb, var(--mk-error) 5%, transparent) !important;
            }

            /* Active scale effect for the Pay button */
            .fi-mk-shell .mk-btn-pay:active {
                transform: scale(0.98);
            }

            /* Metode Pembayaran TomSelect styling */
            .fi-mk-shell .mk-metode-select .ts-wrapper {
                width: 100% !important;
            }
            .fi-mk-shell .mk-metode-select .ts-control {
                min-height: 30px !important;
                height: 30px !important;
                border-radius: 4px !important;
                border: 1px solid var(--mk-outline-variant) !important;
                background-color: var(--mk-surface-container-lowest) !important;
                box-shadow: none !important;
                padding: 0 8px !important;
                display: flex !important;
                align-items: center !important;
                font-size: 12px !important;
                color: var(--mk-on-surface) !important;
                overflow: hidden !important;
                white-space: nowrap !important;
                text-overflow: ellipsis !important;
            }
            .fi-mk-shell .mk-metode-select .ts-control .item {
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                white-space: nowrap !important;
                max-width: 100% !important;
            }
            .fi-mk-shell .mk-metode-select .ts-control input {
                color: var(--mk-on-surface) !important;
                font-size: 12px !important;
            }
            .fi-mk-shell .mk-metode-select .ts-dropdown {
                border-radius: 4px !important;
                border: 1px solid var(--mk-outline-variant) !important;
                background-color: var(--mk-surface-container-lowest) !important;
                font-size: 12px !important;
                box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08) !important;
                z-index: 50 !important;
                width: 100% !important;
                min-width: 0 !important;
                max-width: none !important;
            }
            .fi-mk-shell .mk-metode-select .ts-dropdown .option {
                padding: 8px 10px !important;
                font-size: 12px !important;
                color: var(--mk-on-surface) !important;
                white-space: nowrap !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
            }
            .fi-mk-shell .mk-metode-select .ts-dropdown .option:hover {
                background-color: var(--mk-surface-container) !important;
            }
            .fi-mk-shell .mk-metode-select .ts-dropdown .option.active {
                background-color: color-mix(in srgb, var(--mk-primary) 10%, transparent) !important;
                color: var(--mk-on-surface) !important;
            }

            /* Uang Diterima input styling */
            .fi-mk-shell .mk-uang-input {
                font-size: 20px !important;
                font-weight: 800 !important;
                font-family: ui-monospace, SFMono-Regular, 'SF Mono', Menlo, Consolas, monospace !important;
                text-align: right;
                height: 44px !important;
                border-radius: 4px !important;
                border: 1.5px solid var(--mk-outline-variant) !important;
                background: var(--mk-surface-container-lowest) !important;
                color: var(--mk-on-surface) !important;
                padding: 0 12px !important;
                letter-spacing: 0.02em;
                transition: border-color 0.15s ease;
            }
            .fi-mk-shell .mk-uang-input:focus {
                outline: none !important;
                border-color: var(--mk-primary) !important;
                box-shadow: 0 0 0 2px color-mix(in srgb, var(--mk-primary) 15%, transparent) !important;
            }
            .fi-mk-shell .mk-uang-input::placeholder {
                color: var(--mk-on-surface-variant);
                opacity: 0.5;
            }

            .produk-select + .ts-wrapper .ts-control {
                border: 0 !important;
                box-shadow: none !important;
                background: transparent !important;
            }

            /* Online status blinking indicator */
            @keyframes mk-blink {
                0%, 100% { opacity: 1; box-shadow: 0 0 4px rgba(34, 197, 94, 0.6); }
                50% { opacity: 0.3; box-shadow: none; }
            }
            .fi-mk-shell .mk-online-dot {
                width: 8px;
                height: 8px;
                border-radius: 50%;
                background-color: #22c55e;
                animation: mk-blink 1.5s ease-in-out infinite;
                flex-shrink: 0;
            }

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

        @php
            $selectedShift = collect($shifts)->firstWhere('id', $shiftId);
            $shiftDisplay = $selectedShift?->nama_lengkap ?? 'Belum dipilih';
            $tanggalDisplay = $tanggal_transaksi
                ? \Carbon\Carbon::parse($tanggal_transaksi)->translatedFormat('d F Y')
                : '-';
        @endphp

        {{-- ===================== TOP STRIP: BRAND, PELANGGAN, INFO, KONTROL ===================== --}}
        <div class="shrink-0 px-3 py-1.5 flex flex-wrap items-center gap-2" style="background-color: #F6FBFF; border-bottom: 1px solid var(--mk-outline-variant); color: var(--mk-on-surface);">
            <div class="flex items-center gap-2 min-w-0">
                {{-- Logo --}}
                <img src="{{ asset('images/logo.png') }}" alt="Logo" class="h-7 w-auto object-contain">

                {{-- Pelanggan --}}
                <div class="flex items-center gap-3">
                    <span class="mk-top-info-label px-2">
                        | &nbsp; <strong>[Alt+P]</strong> Pelanggan / Member
                    </span>

                    <div class="mk-sidebar-select flex-1" wire:ignore>
                        <select class="pelanggan-select w-full border-0 bg-transparent text-sm focus:ring-0 p-0">
                            @foreach ($pelanggans as $pelanggan)
                                <option value="{{ $pelanggan->id }}"
                                    @selected((string) $pelanggan->id === (string) $pelangganId)>
                                    {{ $pelanggan->nama }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Data Member --}}
                <x-filament::button size="xs" style="border-radius: 4px;" color="primary" wire:click="tambahPelanggan">
                    [F4] Data Member
                </x-filament::button>
                <x-filament::button size="xs" style="border-radius: 4px;" color="primary" icon="carbon-renew" x-on:click="location.reload()">[F5]</x-filament::button>
                <x-filament::button size="xs" style="border-radius: 4px;" color="gray" icon="heroicon-o-question-mark-circle"
                    x-on:click="window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: 'modalShortcutHelp' } }))">
                    [F1] Shortcut
                </x-filament::button>
            </div>

            <div class="flex-1"></div>

            <div class="flex items-center gap-2">
                <div class="flex items-center text-right gap-2 px-2 py-1 rounded-xl">
                    <div class="flex flex-col">
                        <span class="mk-top-info-label">Shift</span>
                        <span class="mk-top-info-value" style="color: var(--mk-primary);">{{ $shiftDisplay }}</span>
                    </div>
                    <div class="w-px h-8"></div>
                    <div class="flex flex-col">
                        <span class="mk-top-info-label">Tgl. Trx.</span>
                        <span class="mk-top-info-value" style="color: var(--mk-primary);">{{ $tanggalDisplay }}</span>
                    </div>
                </div>
                @if($tanggal_transaksi && $tanggal_transaksi !== now()->toDateString())
                    <span class="px-2 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-700 dark:bg-amber-900/40 dark:text-amber-300">Backdate</span>
                @endif

                <div class="flex items-center gap-1.5 px-2 py-1 rounded-full border" style="background-color: color-mix(in srgb, var(--mk-primary) 10%, transparent); border-color: color-mix(in srgb, var(--mk-primary) 20%, transparent);">
                    <div class="mk-online-dot"></div>
                    <span class="font-semibold" style="font-size: 11px; color: var(--mk-primary);">Online</span>
                </div>

                <x-filament::icon-button icon="heroicon-o-cog-6-tooth" tooltip="Pengaturan"
                    x-on:click="window.location.href='{{ url('/admin/pengaturan/pengaturan-toko') }}'" />
                <x-filament::icon-button icon="heroicon-o-home" tooltip="Beranda"
                    x-on:click="window.location.href='{{ url('/admin') }}'" />
                <x-filament::icon-button icon="heroicon-o-computer-desktop" tooltip="Display Pelanggan"
                    x-on:click="window.open('{{ route('kasir.display-pelanggan') }}', 'DisplayPelanggan', 'width=1024,height=768')" />
                <x-filament::icon-button icon="fluentui-arrow-expand-24" tooltip="Fullscreen (F11)"
                    x-on:click="
                        if (!document.fullscreenElement) { document.documentElement.requestFullscreen(); }
                        else { document.exitFullscreen(); }
                    " />
            </div>
        </div>

        <div class="flex flex-1 w-full overflow-hidden min-h-0">

            {{-- ===================== LEFT: PRODUK + KERANJANG TABLE ===================== --}}
            <section class="flex-1 min-w-0 min-h-0 flex flex-col overflow-hidden p-3 gap-3" style="background: var(--mk-surface-container-lowest);">

                {{-- GRAND TOTAL BANNER --}}
                <div class="shadow-sm p-4 flex justify-between items-end" style="background: var(--mk-primary); color: var(--mk-on-primary);">
                    <div class="flex flex-col">
                        <span class="text-xs font-semibold opacity-80 uppercase tracking-widest mb-1">Grand Total Belanja</span>
                        <span class="mk-grand-total">Rp {{ number_format($grand_total ?? 0, 0, ',', '.') }}</span>
                        <input type="hidden" id="grandTotal" value="{{ $grand_total }}">
                        <div hidden id="display-sync-data">{{ json_encode([
                            'cart' => array_values($cart ?? []),
                            'grand_total' => $grand_total ?? 0,
                            'subtotal' => $subtotal ?? 0,
                            'total_akhir' => $total_akhir ?? 0,
                            'total_diskon' => $total_diskon ?? 0,
                            'total_diskon_produk' => $total_diskon_produk ?? 0,
                            'total_diskon_kode' => $total_diskon_kode ?? 0,
                            'kode_diskon' => $kodeDiskonValid?->kode ?? '',
                            'nilai_pajak' => $nilai_pajak ?? 0,
                            'uang_dibayar' => $uangDibayar ?? 0,
                            'kembalian' => $kembalian ?? 0,
                            'sisa_pembayaran' => $sisa_pembayaran ?? 0,
                            'status_pembayaran' => $statusPembayaran ?? 'lunas',
                            'pajak_nama' => $pajakPpn?->nama ?? '',
                            'pajak_persen' => $pajakPpn?->persen ?? 0,
                        ]) }}</div>
                    </div>
                    <div class="text-right flex flex-col items-end">
                        <span class="text-xs font-semibold opacity-80 mb-1">Total Items</span>
                        <span class="text-2xl font-bold">{{ $totalItemDanQty ?? '0 (0)' }}</span>
                    </div>
                </div>

                {{-- PRODUCT INPUT BAR --}}
                <div class="shadow-sm border p-3 flex flex-wrap items-end gap-3" style="background: var(--mk-surface-container-lowest); border-color: var(--mk-outline-variant);">

                    <div class="mk-product-field flex items-center h-9 rounded border overflow-visible"
                        style="border-color: var(--mk-outline-variant); background: var(--mk-surface-container-low);">
                        <div class="mk-product-prefix">[F2] Produk</div>

                        <div class="mk-product-control">
                            @if ($gunakanOpsiPilihanProduk)
                                <div wire:ignore>
                                    <select
                                        id="produkId"
                                        class="produk-select w-full border-0 focus:ring-0"
                                    >
                                        <option value="">-- Pilih Produk --</option>

                                        @foreach (\App\Models\Produk::where('is_active', true)->orderBy('nama_produk')->get() as $p)
                                            <option value="{{ $p->id }}">@if ($p->barcode){{ $p->barcode }} - @endif{{ $p->nama_produk }} - Stok: {{ $p->stok }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @else
                                <input
                                    type="text"
                                    id="barcodeProduk"
                                    wire:model="barcodeProduk"
                                    wire:keydown.enter.prevent="handleBarcodeProduk"
                                    autocomplete="off"
                                    autocapitalize="off"
                                    spellcheck="false"
                                    placeholder="Scan atau ketik barcode lalu tekan Enter"
                                    class="w-full h-full border-0 bg-transparent px-3 text-sm focus:ring-0"
                                />
                            @endif
                        </div>
                    </div>

                    @if (!empty($opsiSatuan) && count($opsiSatuan) > 1)
                        <div class="flex items-center h-9 rounded border overflow-hidden" style="min-width: 200px; border-color: var(--mk-outline-variant); background: var(--mk-surface-container-low);">
                            <select wire:model.live="selectedSatuan" class="flex-1 h-full border-0 bg-transparent text-sm px-2 focus:ring-0" style="min-width: 0;">
                                <option value="">-- Pilih Pembelian --</option>
                                @foreach ($opsiSatuan as $opsi)
                                    <option value="{{ $opsi['value'] }}">
                                        {{ $opsi['label'] }}
                                        @if (isset($opsi['isi'])) - {{ $opsi['isi'] }} @endif
                                    </option>
                                @endforeach
                            </select>
                            @if ($selectedProduk && $selectedSatuan)
                                @php
                                    $aktifSatuan = $selectedSatuan ?? ($opsiSatuan[0]['value'] ?? null);
                                    $hargaInfo = collect($opsiSatuan)->firstWhere('value', $aktifSatuan);
                                @endphp
                                @if ($hargaInfo)
                                    <div class="flex-shrink-0 px-2 flex items-center h-full border-l mk-font-mono" style="border-color: var(--mk-outline-variant); background: var(--mk-surface-container); font-size: 11px; font-weight: 600; color: var(--mk-on-surface); white-space: nowrap;">
                                        Rp {{ number_format($hargaInfo['harga'], 0, ',', '.') }}
                                    </div>
                                @endif
                            @endif
                        </div>
                    @endif

                    <div class="w-20">
                        <input type="number" wire:model="jumlah" min="1"
                            class="w-full h-9 rounded border text-sm text-center mk-font-mono"
                            style="border-color: var(--mk-outline-variant); background: var(--mk-surface-container-low);">
                    </div>

                    <button wire:click="tambahKeKeranjang" wire:loading.attr="disabled"
                        class="h-9 px-4 rounded font-semibold text-sm flex items-center gap-1 transition-opacity hover:opacity-90 active:scale-95"
                        style="background: var(--mk-primary); color: var(--mk-on-primary);">
                        <span wire:loading.remove wire:target="tambahKeKeranjang" class="flex items-center gap-1">
                            <i class="fas fa-plus text-xs"></i> Tambah
                        </span>
                        <span wire:loading wire:target="tambahKeKeranjang" class="flex items-center gap-1">
                            <i class="fas fa-spinner fa-spin text-xs"></i> Loading...
                        </span>
                    </button>
                </div>

                {{-- PREVIEW PRODUK TERPILIH --}}
                @if ($selectedProduk)
                    <div class="border p-2 flex items-center gap-3" style="background-color: color-mix(in srgb, var(--mk-primary) 5%, transparent); border-color: var(--mk-outline-variant);">
                        @if (!empty($selectedProduk['gambar']))
                            <img src="{{ asset('storage/' . $selectedProduk['gambar']) }}" alt="{{ $selectedProduk['nama_produk'] }}"
                                style="width:40px;height:40px;border-radius:64x;object-fit:cover;flex-shrink:0;">
                        @else
                            <x-filament::avatar src="{{ asset('images/default-product.png') }}" alt="Default" size="md" />
                        @endif
                        <div class="flex-1 min-w-0">
                            <h4 class="font-semibold text-sm truncate" style="color: var(--mk-on-surface);">{{ $selectedProduk['nama_produk'] ?? '' }}</h4>
                            <p class="text-xs" style="color: var(--mk-on-surface-variant);">
                                Stok: {{ $selectedProduk['stok_display'] ?? ($selectedProduk['stok'] ?? 0) . ' ' . ($selectedProduk['nama_satuan_terkecil'] ?? ($selectedProduk['nama_satuan'] ?? '')) }}
                            </p>
                            @if (!empty($selectedProduk['has_diskon_kuantitas']))
                                <p class="text-xs text-green-600 dark:text-green-400 mt-0.5"><i class="fas fa-tag"></i> Diskon kuantitas tersedia</p>
                            @endif
                        </div>
                    </div>
                @endif

                {{-- TRANSACTION TABLE (KERANJANG) --}}
                <div class="flex-1 min-h-0 shadow-sm border overflow-hidden flex flex-col" style="background: var(--mk-surface-container-lowest); border-color: var(--mk-outline-variant);">
                    <div class="px-3 py-2 border-b flex items-center justify-between" style="border-color: var(--mk-outline-variant);">
                        <h3 class="text-sm font-bold" style="color: var(--mk-on-surface);">
                            Keranjang Belanja
                            <span class="text-xs font-normal" style="color: var(--mk-on-surface-variant);">({{ $totalItemDanQty ?? '0 (0)' }})</span>
                        </h3>
                        @if (!empty($cart))
                            <x-filament::button color="danger" size="xs" outlined
                                x-on:click="$dispatch('open-modal', { id: 'confirmResetKeranjang' })">
                                [Alt + R] Kosongkan
                            </x-filament::button>
                        @endif
                    </div>

                    <div class="overflow-y-auto mk-no-scrollbar flex-1 min-h-0">
                        @if (empty($cart))
                            <div class="h-full flex items-center justify-center gap-3" style="color: var(--mk-on-surface-variant);">
                                <x-heroicon-o-shopping-cart class="h-8 w-8 opacity-40 flex-shrink-0" />
                                <p style="font-size: 13px;">Keranjang masih kosong</p>
                            </div>
                        @else
                            <table class="w-full mk-table text-left table-fixed">
                                <thead class="sticky top-0 z-10" style="background: var(--mk-surface-container-high);">
                                    <tr class="h-9 text-xs font-semibold uppercase tracking-wide" style="color: var(--mk-on-surface);">
                                        <th class="w-10 text-center">No</th>
                                        <th class="w-28 px-2">Barcode</th>
                                        <th class="px-2">Produk</th>
                                        <th class="w-20 text-center">Satuan</th>
                                        <th class="w-32 text-center">Qty</th>
                                        <th class="w-28 px-2 text-right">Harga</th>
                                        <th class="w-24 px-2 text-right">Diskon</th>
                                        <th class="w-32 px-2 text-right">Subtotal</th>
                                        <th class="w-12 text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="text-sm">
                                    @foreach (array_reverse($cart, true) as $index => $item)
                                        <tr wire:key="cart-item-{{ $index }}-{{ $item['produk_id'] }}-{{ $item['tipe_satuan'] }}" class="h-9 group transition-colors">
                                            <td class="text-center mk-font-mono text-xs" style="color: var(--mk-on-surface-variant);">{{ count($cart) - $index }}</td>
                                            <td class="px-2 mk-font-mono text-xs truncate" style="color: var(--mk-on-surface-variant);" title="{{ $item['barcode'] ?? '' }}">{{ !empty($item['barcode']) ? $item['barcode'] : '-' }}</td>
                                            <td class="px-2">
                                                <p class="font-medium truncate" style="color: var(--mk-on-surface);">{{ $item['nama'] }}</p>
                                                @if ($item['tipe_satuan'] !== 'standar')
                                                    <span style="font-size: 11px; color: var(--mk-primary);">({{ ucfirst($item['tipe_satuan']) }})</span>
                                                @endif
                                            </td>
                                            <td class="text-center text-xs" style="color: var(--mk-on-surface-variant);">{{ $item['nama_satuan'] }}</td>
                                            <td class="text-center">
                                                <div class="flex items-center justify-center gap-1">
                                                    <button wire:click="updateJumlah({{ $index }}, {{ $cart[$index]['jumlah'] - 1 }})"
                                                        class="w-6 h-6 flex items-center justify-center rounded border text-xs font-bold mk-qty-btn"
                                                        style="border-color: var(--mk-outline-variant);">−</button>

                                                    <input type="number"
                                                        wire:model.blur="cart.{{ $index }}.jumlah"
                                                        wire:change="updateJumlah({{ $index }}, $event.target.value)"
                                                        min="1"
                                                        class="w-12 h-7 text-center text-xs rounded border mk-font-mono"
                                                        style="border-color: var(--mk-outline-variant);">

                                                    <button wire:click="updateJumlah({{ $index }}, {{ $cart[$index]['jumlah'] + 1 }})"
                                                        class="w-6 h-6 flex items-center justify-center rounded border text-xs font-bold mk-qty-btn"
                                                        style="border-color: var(--mk-outline-variant);">+</button>
                                                </div>
                                            </td>
                                            <td class="px-2 text-right mk-font-mono text-xs" style="color: var(--mk-on-surface-variant);">
                                                {{ number_format($item['harga_satuan'], 0, ',', '.') }}
                                            </td>
                                            <td class="px-2 text-right mk-font-mono text-xs" style="color: {{ $item['diskon_qty'] > 0 ? 'var(--mk-error)' : 'var(--mk-on-surface-variant)' }};">
                                                {{ $item['diskon_qty'] > 0 ? '-' . number_format($item['diskon_qty'], 0, ',', '.') : '0' }}
                                            </td>
                                            <td class="px-2 text-right mk-font-mono font-bold text-sm" style="color: var(--mk-on-surface);">
                                                {{ number_format($item['total'], 0, ',', '.') }}
                                            </td>
                                            <td class="text-center">
                                                <button wire:click="hapusItem({{ $index }})"
                                                    class="opacity-60 group-hover:opacity-100 transition-opacity"
                                                    style="color: var(--mk-error);">
                                                    <span class="material-symbols-outlined text-base" style="vertical-align: middle;">delete</span>
                                                </button>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>

                    <div class="h-8 border-t flex items-center px-3 justify-between" style="border-color: var(--mk-outline-variant); background: var(--mk-surface-container-low);">
                        <span class="text-xs" style="color: var(--mk-on-surface-variant);">
                            Menampilkan {{ count($cart) }} item di keranjang
                        </span>
                        @if (($nilai_pajak ?? 0) > 0)
                            <span class="text-xs font-semibold" style="color: var(--mk-on-surface);">
                                Pajak ({{ $pajakPpn->nama }} {{ $pajakPpn->persen }}%):
                                <span class="mk-font-mono" style="color: var(--mk-primary);">Rp {{ number_format($nilai_pajak, 0, ',', '.') }}</span>
                            </span>
                        @endif
                    </div>
                </div>
            </section>

            {{-- ===================== RIGHT SIDEBAR: PEMBAYARAN ===================== --}}
            <aside class="flex flex-col h-full min-h-0 shadow-sm" style="width: 320px; min-width: 320px; background-color: var(--mk-surface-container); border-left: 1px solid var(--mk-outline-variant);">
                <div class="p-2 border-b flex items-center justify-between" style="border-color: var(--mk-outline-variant); background: #F6FBFF;">
                    <h2 class="text-sm font-bold flex items-center gap-1.5" style="color: var(--mk-on-surface);">
                        <span class="material-symbols-outlined" style="color: var(--mk-secondary); font-size: 18px;">payments</span>
                        Pembayaran
                    </h2>
                </div>

                <div class="flex-1 min-h-0 overflow-y-auto p-3 flex flex-col gap-3 mk-no-scrollbar">

                    {{-- RINGKASAN --}}
                    <div class="flex flex-col gap-1.5" style="font-size: 12px;">
                        <div class="flex justify-between">
                            <span style="color: var(--mk-on-surface-variant);">Subtotal</span>
                            <span class="mk-font-mono" style="color: var(--mk-on-surface);">Rp {{ number_format($subtotal ?? 0, 0, ',', '.') }}</span>
                        </div>

                        @if (($total_diskon_produk ?? 0) > 0)
                            <div class="flex justify-between text-green-600 dark:text-green-400">
                                <span>Diskon Kuantitas</span>
                                <span class="mk-font-mono">-Rp {{ number_format($total_diskon_produk, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        @if ($kodeDiskonValid)
                            <div class="flex justify-between text-green-600 dark:text-green-400">
                                <span>Diskon ({{ $kodeDiskonValid->kode }})</span>
                                <span class="mk-font-mono">-Rp {{ number_format($total_diskon_kode, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        @if (($total_diskon ?? 0) > 0)
                            <div class="flex justify-between pt-1 border-t" style="border-color: var(--mk-outline-variant);">
                                <span class="font-semibold" style="color: var(--mk-on-surface);">Total Diskon</span>
                                <span class="font-semibold mk-font-mono text-green-600 dark:text-green-400">-Rp {{ number_format($total_diskon, 0, ',', '.') }}</span>
                            </div>
                        @endif

                        <div class="flex justify-between pt-1 border-t" style="border-color: var(--mk-outline-variant);">
                            <span class="font-semibold" style="color: var(--mk-on-surface);">Total Akhir</span>
                            <span class="font-semibold mk-font-mono" style="color: var(--mk-on-surface);">Rp {{ number_format($total_akhir ?? 0, 0, ',', '.') }}</span>
                        </div>

                        @if ($pajakPpn)
                            <div class="flex items-center gap-2 mt-1">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="checkbox" wire:model.live="gunakan_ppn" id="gunakan_ppn"
                                        class="w-4 h-4 rounded" style="accent-color: var(--mk-primary);">
                                    <span class="text-xs font-semibold" style="color: var(--mk-on-surface-variant);">
                                        Gunakan {{ $pajakPpn->nama }} ({{ $pajakPpn->persen }}%)
                                    </span>
                                </label>
                            </div>
                            @if (($nilai_pajak ?? 0) > 0)
                                <div class="flex justify-between text-orange-600 dark:text-orange-400">
                                    <span>{{ $pajakPpn->nama }}</span>
                                    <span class="mk-font-mono">+Rp {{ number_format($nilai_pajak, 0, ',', '.') }}</span>
                                </div>
                            @endif
                        @endif

                        <div class="h-px my-1" style="background: var(--mk-outline-variant);"></div>

                        <!-- <div class="flex justify-between items-center">
                            <span class="font-bold" style="font-size: 12px; color: var(--mk-on-surface);">GRAND TOTAL</span>
                            <span class="font-extrabold mk-font-mono" style="font-size: 14px; color: var(--mk-primary);">
                                Rp {{ number_format($grand_total ?? 0, 0, ',', '.') }}
                            </span>
                        </div> -->

                    <div style="height: 1px; background: var(--mk-outline-variant); margin: 2px 0;"></div>

                    {{-- SHIFT & TGL TRX --}}
                    <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 8px; margin-top: 4px;">
                        <div class="flex flex-col gap-1" wire:ignore>
                            <label class="mk-inline-field-label">Shift</label>
                            <div class="mk-grid-select">
                                <select class="shift-select w-full p-0 text-sm focus:ring-0" style="border:none !important; box-shadow:none !important; background:transparent !important;">
                                    @foreach ($shifts as $shift)
                                        <option value="{{ $shift->id }}" @selected((string) $shift->id === (string) $shiftId)>{{ $shift->nama_lengkap }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="flex flex-col gap-1">
                            <label class="mk-inline-field-label">Tgl. trx.</label>
                            <div class="flex items-center gap-1.5 rounded border px-2" style="height: 30px; border-color: var(--mk-outline-variant); background-color: var(--mk-surface-container-lowest);">
                                <input type="date" wire:model.live="tanggal_transaksi" max="{{ now()->toDateString() }}"
                                    class="w-full p-0 mk-font-mono focus:ring-0"
                                    style="color: var(--mk-on-surface); font-size: 11px; border:none !important; box-shadow:none !important; background:transparent !important;">
                                @if($tanggal_transaksi && $tanggal_transaksi !== now()->toDateString())
                                    <button type="button" wire:click="$set('tanggal_transaksi', '{{ now()->toDateString() }}')"
                                        class="text-[11px] font-semibold underline shrink-0" style="color: var(--mk-on-surface-variant);">Reset</button>
                                @endif
                            </div>
                        </div>
                    </div>
                    </div>

                    <div style="height: 1px; background: var(--mk-outline-variant);"></div>

                    {{-- KODE DISKON --}}
                    <div class="flex flex-col gap-1.5">
                        <label class="font-semibold uppercase" style="font-size: 9px; color: var(--mk-on-surface-variant);">Kode Diskon / Voucher</label>
                        <div class="flex gap-1">
                            <input type="text" wire:model="kodeDiskon" placeholder="Masukkan kode..."
                                class="flex-1 rounded border px-2 uppercase"
                                style="height: 30px; font-size: 12px; border-color: var(--mk-outline-variant); background: var(--mk-surface-container-lowest);"
                                @if ($kodeDiskonValid) disabled @endif>

                            @if ($kodeDiskonValid)
                                <button wire:click="hapusKodeDiskon"
                                    class="px-2 rounded font-semibold text-xs" style="height: 30px; background: var(--mk-error); color: white;">
                                    <x-filament::icon icon="heroicon-c-archive-box-x-mark" class="h-4 w-4" />
                                </button>
                            @else
                                <button wire:click="validateKodeDiskon" wire:loading.attr="disabled"
                                    class="px-3 rounded font-semibold text-xs"
                                    style="height: 30px; background: var(--mk-secondary-container); color: var(--mk-on-secondary-container);">
                                    <span wire:loading.remove wire:target="validateKodeDiskon">Pakai</span>
                                    <span wire:loading wire:target="validateKodeDiskon"><i class="fas fa-spinner fa-spin"></i></span>
                                </button>
                            @endif
                        </div>

                        @if ($kodeDiskonValid)
                            <div class="mt-1 p-2 bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 rounded text-xs">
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

                        <button type="button"
                            class="text-xs font-semibold mt-1 self-start underline"
                            style="color: var(--mk-primary);"
                            x-on:click="$dispatch('open-modal', { id: 'modalPilihDiskon' })">
                            Pilih dari daftar diskon
                        </button>
                    </div>

                    <div style="height: 1px; background: var(--mk-outline-variant);"></div>

                    {{-- STATUS TAGIHAN --}}
                    <div class="flex flex-col gap-1.5">
                        <label class="font-semibold uppercase" style="font-size: 9px; color: var(--mk-on-surface-variant);">
                            Status Tagihan <span style="color: var(--mk-error);">*</span>
                        </label>
                        <div style="display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px;">
                            <label class="flex items-center justify-center gap-1.5 px-2 rounded border cursor-pointer mk-pay-status-lunas"
                                style="height: 30px; border-color: var(--mk-outline-variant); background-color: var(--mk-surface-container-lowest);">
                                <input type="radio" wire:model.live="statusPembayaran" value="lunas"
                                    class="w-3.5 h-3.5" style="accent-color: var(--mk-primary);">
                                <span class="font-semibold" style="font-size: 11px; color: var(--mk-on-surface);">Lunas</span>
                            </label>
                            <label class="flex items-center justify-center gap-1.5 px-2 rounded border cursor-pointer mk-pay-status-kasbon"
                                style="height: 30px; border-color: var(--mk-outline-variant); background-color: var(--mk-surface-container-lowest);">
                                <input type="radio" wire:model.live="statusPembayaran" value="kasbon"
                                    class="w-3.5 h-3.5" style="accent-color: var(--mk-error);">
                                <span class="font-semibold" style="font-size: 11px; color: var(--mk-on-surface);">Kasbon</span>
                            </label>
                        </div>
                    </div>

                    <div style="height: 1px; background: var(--mk-outline-variant);"></div>

                    {{-- METODE PEMBAYARAN --}}
                    <div class="flex flex-col gap-1.5 mk-metode-select" wire:ignore>
                        <label class="font-semibold uppercase" style="font-size: 9px; color: var(--mk-on-surface-variant);">
                            <strong>[Alt + M]</strong> Metode Pembayaran <span style="color: var(--mk-error);">*</span>
                        </label>
                        <select id="metodePembayaranId"
                            class="metode-pembayaran w-full"
                            style="height: 30px; font-size: 12px; border-color: var(--mk-outline-variant); background: var(--mk-surface-container-lowest);">
                            <option value="">-- Pilih Metode --</option>
                            @forelse($metodePembayarans as $metode)
                                <option value="{{ $metode->id }}" isCash="{{ $metode->is_cash ? 'true' : 'false' }}" @selected((string) $metode->id === (string) $metodePembayaranId)>{{ $metode->nama_metode }}</option>
                            @empty
                                <option value="" disabled>Tidak ada metode pembayaran</option>
                            @endforelse
                        </select>
                    </div>

                    {{-- PAYMENT MATH --}}
                    <div class="p-2 rounded border flex flex-col gap-2 shadow-inner"
                        style="background: var(--mk-surface-container-lowest); border-color: var(--mk-outline-variant);">

                        <div class="flex flex-col gap-1">
                            <label class="font-semibold uppercase" style="font-size: 9px; color: var(--mk-on-surface-variant);">
                                <strong>[F8]</strong> @if ($statusPembayaran === 'lunas') Uang Diterima (Rp) @else Uang Muka / Cicilan (Rp) @endif
                            </label>
                            <input type="text" placeholder="0" id="input-uang"
                                x-on:input="
                                    let val = $el.value.replace(/\D/g,'')
                                    $el.value = val.replace(/\B(?=(\d{3})+(?!\d))/g, '.')
                                    $wire.set('uangDibayar', parseInt(val || 0))
                                "
                                class="w-full mk-uang-input"
                                >

                            {{-- Quick Cash Buttons --}}
                            <div x-cloak x-show="showCashButtons" x-transition.opacity.duration.150ms class="flex gap-1 mt-1 overflow-x-auto mk-no-scrollbar">
                                <button type="button" class="px-2 py-1 rounded text-xs font-semibold border whitespace-nowrap"
                                    style="border-color: var(--mk-outline-variant); background: var(--mk-surface-container-high);"
                                    x-on:click="setCashAmount(5000)">Rp 5.000</button>
                                <button type="button" class="px-2 py-1 rounded text-xs font-semibold border whitespace-nowrap"
                                    style="border-color: var(--mk-outline-variant); background: var(--mk-surface-container-high);"
                                    x-on:click="setCashAmount(10000)">Rp 10.000</button>
                                <button type="button" class="px-2 py-1 rounded text-xs font-semibold border whitespace-nowrap"
                                    style="border-color: var(--mk-outline-variant); background: var(--mk-surface-container-high);"
                                    x-on:click="setCashAmount(20000)">Rp 20.000</button>
                                <button type="button" class="px-2 py-1 rounded text-xs font-semibold border whitespace-nowrap"
                                    style="border-color: var(--mk-outline-variant); background: var(--mk-surface-container-high);"
                                    x-on:click="setCashAmount(50000)">Rp 50.000</button>
                                <button type="button" class="px-2 py-1 rounded text-xs font-semibold border whitespace-nowrap"
                                    style="border-color: var(--mk-outline-variant); background: var(--mk-surface-container-high);"
                                    x-on:click="setCashAmount(100000)">Rp 100.000</button>
                            </div>
                        </div>

                        @if ($uangDibayar > 0)
                            <div class="flex flex-col items-end">
                                <span class="font-semibold uppercase" style="font-size: 9px; color: var(--mk-on-surface-variant);">
                                    {{ $statusPembayaran === 'lunas' ? 'Kembalian' : 'Kurang Bayar' }}
                                </span>
                                <span class="font-black leading-none"
                                    style="font-size: 20px; color: {{ $statusPembayaran === 'lunas' ? 'var(--mk-secondary)' : 'var(--mk-error)' }};">
                                    Rp {{ number_format($statusPembayaran === 'lunas' ? $kembalian ?? 0 : $sisa_pembayaran ?? 0, 0, ',', '.') }}
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                {{-- BOTTOM ACTION --}}
                <div class="shrink-0 p-2 border-t sticky bottom-0 z-10" style="border-color: var(--mk-outline-variant); background-color: var(--mk-surface-container-lowest); box-shadow: 0 -4px 20px rgba(0,0,0,0.08);">
                    <button wire:click="$dispatch('open-modal', { id: 'previewPembayaran' })" wire:loading.attr="disabled"
                        class="w-full rounded flex items-center justify-center gap-2 font-bold shadow-lg hover:brightness-110 transition-all mk-btn-pay"
                        style="height: 48px; font-size: 14px; background: var(--mk-secondary); color: white;">
                        [F9] BAYAR &amp; CETAK
                    </button>
                </div>
            </aside>
        </div>
    </div>

    {{-- ===================== MODALS (dipertahankan dari tema lama) ===================== --}}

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
                    class="w-full rounded-xl border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm focus:ring-primary-500 focus:border-primary-500"></textarea>
        </div>

        <div class="flex justify-end">
            <x-filament::button wire:click="simpanPelanggan" color="primary" class="w-full">Simpan</x-filament::button>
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

            <table class="w-full text-sm mk-table">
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
                                    <span class="font-semibold text-danger-600">
                                        Rp {{ number_format($pelanggan->saldo_kasbon, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span style="color: var(--mk-on-surface-variant); opacity: 0.5;">Rp 0</span>
                                @endif
                            </td>
                            <td class="flex items-center justify-end space-x-2">
                                @if ($pelanggan->id != 1)
                                    <a href="{{ url('/admin/master/pelanggans/' . $pelanggan->id) }}"
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg transition"
                                        style="color: #2b7043;"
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
            <div class="mt-6 mk-member-pagination">
                {{ $pelanggans->links() }}
            </div>
        </div>

        {{-- <x-slot name="footer">
            <x-filament::button wire:click="simpanPelanggan" color="primary" class="w-full">Simpan</x-filament::button>
        </x-slot> --}}
    </x-filament::modal>

    {{-- MODAL: PILIH DISKON --}}
    <x-filament::modal id="modalPilihDiskon" width="lg">
        <x-slot name="heading">Pilih Kode Diskon</x-slot>
        <x-slot name="description">
            Klik salah satu kode diskon untuk mengisi otomatis ke kolom kode diskon.
            Diskon akan diterapkan setelah menekan tombol <strong>Pakai</strong>.
        </x-slot>

        <div class="space-y-2 max-h-72 overflow-y-auto">
            @forelse($daftarKodeDiskon as $diskon)
                <button wire:click="pilihKodeDiskon('{{ $diskon->kode }}')"
                    x-on:click="$dispatch('close-modal', { id: 'modalPilihDiskon' })"
                    class="relative w-full text-left rounded-xl p-1 hover:shadow-lg transition-all duration-200 border">
                    <div class="bg-transparent rounded-lg p-3 backdrop-blur-sm">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-xs text-gray-500 space-y-0.5">
                                    <span><strong>{{ $diskon->nama_diskon }}</strong> (Kode: {{ $diskon->kode }})</span>
                                    <span class="block">
                                        @if ($diskon->tanggal_berakhir)
                                            Berlaku sampai {{ $diskon->tanggal_berakhir->format('d M Y') }}
                                        @else
                                            Berlaku tanpa batas waktu
                                        @endif
                                    </span>
                                    <span class="block">
                                        @if ($diskon->syarat_minimum_pembelian > 0)
                                            Min. pembelian Rp {{ number_format($diskon->syarat_minimum_pembelian, 0, ',', '.') }}
                                        @else
                                            Tanpa minimum pembelian
                                        @endif
                                    </span>
                                    @if ($diskon->keterangan)
                                        <span class="block italic text-gray-400">{{ $diskon->keterangan }}</span>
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
                                    <x-filament::badge size="sm" color="danger">HOT</x-filament::badge>
                                @endif
                            </span>
                        </div>
                    </div>
                </button>
            @empty
                <p class="text-xs text-gray-500 text-center py-4">Tidak ada kode diskon aktif</p>
            @endforelse
        </div>

        <x-slot name="footer">
            <x-filament::button color="gray" outlined x-on:click="$dispatch('close-modal', { id: 'modalPilihDiskon' })">
                Tutup
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    {{-- MODAL: PREVIEW PEMBAYARAN --}}
    <x-filament::modal id="previewPembayaran" width="lg" close-on-click-away close-on-escape>
        <div class="space-y-4">
            <h2 class="text-lg font-bold text-center text-success-600">RINGKASAN PEMBAYARAN</h2>

            <div class="space-y-2 text-sm">
                <div class="flex justify-between">
                    <span class="text-gray-600 dark:text-gray-400">Subtotal</span>
                    <span class="font-medium text-gray-600 dark:text-gray-400">Rp {{ number_format($subtotal ?? 0, 0, ',', '.') }}</span>
                </div>

                @if (($total_diskon_produk ?? 0) > 0)
                    <div class="flex justify-between text-green-600 dark:text-green-400">
                        <span>Diskon Kuantitas</span>
                        <span>-Rp {{ number_format($total_diskon_produk, 0, ',', '.') }}</span>
                    </div>
                @endif

                @if ($kodeDiskonValid && ($total_diskon_kode ?? 0) > 0)
                    <div class="flex justify-between text-green-600 dark:text-green-400">
                        <span>Diskon Kode ({{ $kodeDiskonValid->kode }})</span>
                        <span>-Rp {{ number_format($total_diskon_kode, 0, ',', '.') }}</span>
                    </div>
                @endif

                @if (!empty($total_diskon) && $total_diskon > 0)
                    <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-700">
                        <span class="font-medium">Total Diskon</span>
                        <span class="font-medium text-green-600 dark:text-green-400">-Rp {{ number_format($total_diskon ?? 0, 0, ',', '.') }}</span>
                    </div>
                @endif

                <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-700">
                    <span class="font-medium">Total Akhir</span>
                    <span class="font-semibold">Rp {{ number_format($total_akhir ?? 0, 0, ',', '.') }}</span>
                </div>

                @if (($nilai_pajak ?? 0) > 0)
                    <div class="flex justify-between text-orange-600 dark:text-orange-400">
                        <span>{{ $pajakPpn->nama }}</span>
                        <span>+Rp {{ number_format($nilai_pajak, 0, ',', '.') }}</span>
                    </div>
                @endif

                <div class="flex justify-between pt-3 border-t-2 border-gray-300 dark:border-gray-600">
                    <span class="text-lg font-bold">GRAND TOTAL</span>
                    <span class="text-lg font-bold text-primary-600">Rp {{ number_format($grand_total ?? 0, 0, ',', '.') }}</span>
                </div>

                <div class="flex justify-between">
                    <span>Uang Dibayarkan</span>
                    <span class="font-medium text-gray-600 dark:text-gray-400">Rp {{ number_format((float) ($this->uangDibayar ?? 0), 0, ',', '.') }}</span>
                </div>

                @if ($uangDibayar > 0)
                    <div class="flex justify-between text-md font-semibold pt-2 border-t border-gray-200 dark:border-gray-700">
                        <span class="text-sm font-medium {{ $statusPembayaran === 'lunas' ? 'text-dark-600 dark:text-dark-400' : 'text-danger-600 dark:text-danger-300' }}">
                            {{ $statusPembayaran === 'lunas' ? 'Kembalian' : 'Kurang Bayar' }}
                        </span>
                        <div class="flex flex-col items-end space-y-1">
                            <span class="text-2xl md:text-3xl font-black tracking-wide text-right break-all {{ $statusPembayaran === 'lunas' ? 'text-primary-600 dark:text-primary-400' : 'text-danger-600 dark:text-danger-300' }}">
                                Rp {{ number_format($statusPembayaran === 'lunas' ? $kembalian ?? 0 : $sisa_pembayaran ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                @endif
            </div>

            <div class="pt-4">
                <div class="flex gap-3">
                    <x-filament::button class="w-full font-semibold font-lg" color="primary" wire:click="prosesBayarDanSimpan">
                        Simpan & Kembali <br> <span class="text-xs">[Alt + S]</span>
                    </x-filament::button>
                    <x-filament::button class="w-full font-semibold font-lg" color="primary" wire:click="prosesBayarDanCetak">
                        Simpan & Cetak Struk <br> <span class="text-xs">[Enter]</span>
                    </x-filament::button>
                </div>
                <div class="mt-3">
                    <x-filament::button color="gray" class="w-full"
                        x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: { id: 'previewPembayaran' } }))">
                        [Esc] Kembali
                    </x-filament::button>
                </div>
            </div>
        </div>
    </x-filament::modal>

    {{-- MODAL: SHORTCUT KEY DOCUMENTATION --}}
    <x-filament::modal id="modalShortcutHelp" width="lg">
        <x-slot name="heading">Dokumentasi Shortcut Key</x-slot>

        <div class="space-y-3 text-sm">
            <p class="text-gray-500 dark:text-gray-400 text-xs">Gunakan shortcut berikut untuk mempercepat operasi kasir.</p>

            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b" style="border-color: var(--mk-outline-variant);">
                        <th class="py-2 pr-4 font-semibold text-xs uppercase text-gray-500" style="width: 140px;">Key</th>
                        <th class="py-2 font-semibold text-xs uppercase text-gray-500">Fungsi</th>
                    </tr>
                </thead>
                <tbody class="divide-y" style="border-color: var(--mk-outline-variant);">
                    <tr><td class="py-2 pr-4"><kbd class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 dark:bg-gray-800 border">F1</kbd></td><td class="py-2">Buka dokumentasi shortcut ini</td></tr>
                    <tr><td class="py-2 pr-4"><kbd class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 dark:bg-gray-800 border">F2</kbd></td><td class="py-2">Fokus pada input Produk (barcode / pilih produk)</td></tr>
                    <tr><td class="py-2 pr-4"><kbd class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 dark:bg-gray-800 border">F4</kbd></td><td class="py-2">Buka modal Data Member</td></tr>
                    <tr><td class="py-2 pr-4"><kbd class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 dark:bg-gray-800 border">F5</kbd></td><td class="py-2">Refresh / muat ulang halaman</td></tr>
                    <tr><td class="py-2 pr-4"><kbd class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 dark:bg-gray-800 border">F8</kbd></td><td class="py-2">Fokus pada input Uang Diterima</td></tr>
                    <tr><td class="py-2 pr-4"><kbd class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 dark:bg-gray-800 border">F9</kbd></td><td class="py-2">Buka RINGKASAN PEMBAYARAN (Bayar & Cetak)</td></tr>
                    <tr><td class="py-2 pr-4"><kbd class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 dark:bg-gray-800 border">F11</kbd></td><td class="py-2">Layar Penuh</td></tr>
                    <tr><td class="py-2 pr-4"><kbd class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 dark:bg-gray-800 border">Enter</kbd></td><td class="py-2">Konfirmasi Simpan & Cetak Struk <em>(pada modal Ringkasan)</em><br>Konfirmasi Kosongkan Keranjang <em>(pada modal konfirmasi)</em></td></tr>
                    <tr><td class="py-2 pr-4"><kbd class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 dark:bg-gray-800 border">Esc</kbd></td><td class="py-2">Tutup modal yang sedang terbuka</td></tr>
                </tbody>
            </table>

            <p class="font-semibold text-xs uppercase text-gray-500 pt-1">Kombinasi Alt</p>
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b" style="border-color: var(--mk-outline-variant);">
                        <th class="py-2 pr-4 font-semibold text-xs uppercase text-gray-500" style="width: 140px;">Key</th>
                        <th class="py-2 font-semibold text-xs uppercase text-gray-500">Fungsi</th>
                    </tr>
                </thead>
                <tbody class="divide-y" style="border-color: var(--mk-outline-variant);">
                    <tr><td class="py-2 pr-4"><kbd class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 dark:bg-gray-800 border">Alt + S</kbd></td><td class="py-2">Simpan & Kembali <em>(pada Ringkasan Pembayaran)</em></td></tr>
                    <tr><td class="py-2 pr-4"><kbd class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 dark:bg-gray-800 border">Alt + P</kbd></td><td class="py-2">Fokus pada select Pelanggan / Member</td></tr>
                    <tr><td class="py-2 pr-4"><kbd class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 dark:bg-gray-800 border">Alt + M</kbd></td><td class="py-2">Fokus pada select Metode Pembayaran</td></tr>
                    <tr><td class="py-2 pr-4"><kbd class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 dark:bg-gray-800 border">Alt + L</kbd></td><td class="py-2">Pilih Lunas pada Status Tagihan</td></tr>
                    <tr><td class="py-2 pr-4"><kbd class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 dark:bg-gray-800 border">Alt + K</kbd></td><td class="py-2">Pilih Kasbon pada Status Tagihan</td></tr>
                    <tr><td class="py-2 pr-4"><kbd class="px-2 py-0.5 rounded text-xs font-mono font-bold bg-gray-100 dark:bg-gray-800 border">Alt + R</kbd></td><td class="py-2">Kosongkan keranjang belanja <em>(menampilkan konfirmasi)</em></td></tr>
                </tbody>
            </table>
        </div>

        <x-slot name="footer">
            <x-filament::button color="gray" class="w-full"
                x-on:click="window.dispatchEvent(new CustomEvent('close-modal', { detail: { id: 'modalShortcutHelp' } }))">
                Tutup
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    {{-- MODAL: KONFIRMASI RESET KERANJANG --}}
    <x-filament::modal id="confirmResetKeranjang" width="md" alignment="center">
        <x-slot name="heading">Kosongkan Keranjang Belanja</x-slot>

        <p class="text-sm text-gray-500 dark:text-gray-400">
            Apakah Anda yakin ingin mengosongkan semua produk dari keranjang belanja?
        </p>

        <x-slot name="footer">
            <div class="flex justify-end gap-3 w-full">
                <x-filament::button color="gray" outlined x-on:click="$dispatch('close-modal', { id: 'confirmResetKeranjang' })">
                    Batal
                </x-filament::button>
                <x-filament::button color="danger" wire:click="resetKeranjang"
                    x-on:click="$dispatch('close-modal', { id: 'confirmResetKeranjang' })">
                    Ya, Kosongkan
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>

    {{-- ===================== ASSETS & SCRIPTS (dipertahankan dari tema lama) ===================== --}}

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&amp;family=JetBrains+Mono:wght@500&amp;display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&amp;display=swap" rel="stylesheet">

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
                this.serviceUUID = '000018f0-0000-1000-8000-00805f9b34fb';
                this.characteristicUUID = '00002af1-0000-1000-8000-00805f9b34fb';
            }

            async connect() {
                try {
                    if (this.device && this.device.gatt.connected && this.characteristic) {
                        return true;
                    }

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

                    this.device = await navigator.bluetooth.requestDevice({
                        acceptAllDevices: true,
                        optionalServices: [this.serviceUUID]
                    });

                    this.server = await this.device.gatt.connect();
                    const service = await this.server.getPrimaryService(this.serviceUUID);
                    this.characteristic = await service.getCharacteristic(this.characteristicUUID);

                    localStorage.setItem('bt_printer_name', this.device.name);

                    console.log('Bluetooth printer connected:', this.device.name);
                    return true;
                } catch (error) {
                    console.error('Bluetooth connection error:', error);

                    if (error.message && error.message.includes('No Services matching')) {
                        try {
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

            async sendData(data) {
                if (!this.characteristic) {
                    throw new Error('Printer belum terkoneksi');
                }

                const CHUNK_SIZE = 100;
                for (let i = 0; i < data.length; i += CHUNK_SIZE) {
                    const chunk = data.slice(i, i + CHUNK_SIZE);
                    await this.characteristic.writeValueWithoutResponse(chunk);
                    await new Promise(resolve => setTimeout(resolve, 50));
                }
            }

            encodeText(text) {
                const encoder = new TextEncoder();
                return encoder.encode(text);
            }

            get cmdInit() { return new Uint8Array([0x1B, 0x40]); }
            get cmdCenter() { return new Uint8Array([0x1B, 0x61, 0x01]); }
            get cmdLeft() { return new Uint8Array([0x1B, 0x61, 0x00]); }
            get cmdBoldOn() { return new Uint8Array([0x1B, 0x45, 0x01]); }
            get cmdBoldOff() { return new Uint8Array([0x1B, 0x45, 0x00]); }
            cmdFeed(lines = 1) { return new Uint8Array([0x1B, 0x64, lines]); }
            get cmdCut() { return new Uint8Array([0x1D, 0x56, 0x00]); }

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

            formatRupiah(number) {
                return 'Rp' + number.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            }

            padLine(left, right, width = 32) {
                const space = width - left.length - right.length;
                if (space < 1) return left + ' ' + right + '\n';
                return left + ' '.repeat(space) + right + '\n';
            }

            generateReceipt(data) {
                const W = 32;
                const SEP_EQUAL = '='.repeat(W) + '\n';
                const SEP_DASH = '-'.repeat(W) + '\n';

                let receipt = [];

                receipt.push(this.cmdInit);

                receipt.push(this.cmdCenter);
                receipt.push(this.cmdBoldOn);
                receipt.push(this.encodeText(data.toko.nama_toko.toUpperCase() + '\n'));
                receipt.push(this.cmdBoldOff);
                receipt.push(this.encodeText(data.toko.alamat + '\n'));
                receipt.push(this.encodeText('Telp: ' + data.toko.telepon + '\n'));
                receipt.push(this.encodeText(data.transaksi.tanggal_transaksi + '\n'));
                receipt.push(this.encodeText(SEP_EQUAL));
                receipt.push(this.cmdFeed(1));

                receipt.push(this.cmdLeft);
                receipt.push(this.encodeText('Kode: ' + data.transaksi.nota_transaksi + '\n'));
                receipt.push(this.encodeText('Kasir: ' + data.transaksi.kasir + '\n'));

                if (data.transaksi.pelanggan) {
                    receipt.push(this.encodeText('Pelanggan: ' + data.transaksi.pelanggan + '\n'));
                }

                receipt.push(this.encodeText('Status: ' + data.transaksi.status_pembayaran + '\n'));
                receipt.push(this.encodeText(SEP_DASH));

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

                receipt.push(this.cmdFeed(1));
                receipt.push(this.cmdCenter);
                receipt.push(this.encodeText(SEP_EQUAL));
                receipt.push(this.encodeText('~ Terima Kasih ~\n'));
                receipt.push(this.encodeText('Barang yang sudah dibeli\n'));
                receipt.push(this.encodeText('tidak dapat dikembalikan.\n'));
                receipt.push(this.cmdFeed(30));
                receipt.push(this.cmdCut);

                return this.concatArrays(...receipt);
            }

            async printReceipt(data) {
                const connected = await this.connect();
                if (!connected) {
                    throw new Error('Gagal menghubungkan ke printer Bluetooth');
                }

                const receiptData = this.generateReceipt(data);
                await this.sendData(receiptData);
            }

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

        if (!window.bluetoothPrinter) {
            window.bluetoothPrinter = new BluetoothPrinter();
        }

        // ============================================
        // DISPLAY PELANGGAN SYNC (BroadcastChannel)
        // ============================================
        window._displayChannel = new BroadcastChannel('kasir-display');

        // Respons saat display baru dibuka dan minta data terbaru
        window._displayChannel.onmessage = function(event) {
            if (event.data && event.data.type === 'ping') {
                broadcastToDisplay();
            }
        };

        function broadcastToDisplay() {
            try {
                const el = document.getElementById('display-sync-data');
                if (!el) return;
                const data = JSON.parse(el.textContent || '{}');
                window._displayChannel.postMessage({ type: 'update', ...data });
            } catch(e) {
                console.error('Display broadcast error:', e);
            }
        }

        document.addEventListener('livewire:initialized', function() {
            Livewire.hook('commit', ({ component, commit, respond, succeed, fail }) => {
                succeed(({ snapshot, effects }) => {
                    setTimeout(broadcastToDisplay, 50);
                });
            });

            // Broadcast initial state
            broadcastToDisplay();
        });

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
                    sortField: { field: 'text', direction: 'asc' },
                    dropdownParent: 'body',

                    onInitialize() {
                        this.dropdown_content.style.maxHeight = '80px';
                        this.dropdown_content.style.overflowY = 'auto';
                    },

                    onChange(value) {
                        @this.set('produkId', value || null);
                    }
                });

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
                    maxOptions: 8,
                    allowEmptyOption: false,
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
                    maxOptions: 8,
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

            // === Deteksi isCash pada Metode Pembayaran ===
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
                        inputUang.value = parseInt(totalInput.value || '0');
                        inputUang.readOnly = true;
                        inputUang.dispatchEvent(new Event('input'));
                    } else {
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

            // === Event: Reset Form (after transaction save or cart clear) ===
            Livewire.on('resetForm', () => {
                // Clear Uang Diterima input
                const inputUang = document.getElementById('input-uang');
                if (inputUang) {
                    inputUang.value = '';
                    inputUang.readOnly = false;
                }

                // Reset Metode Pembayaran TomSelect to default (cash)
                if (window.metodePembayaranTomSelect) {
                    const select = document.getElementById('metodePembayaranId');
                    if (select) {
                        // Find the first cash option
                        let cashValue = '';
                        for (const opt of select.options) {
                            if (opt.getAttribute('isCash') === 'true') {
                                cashValue = opt.value;
                                break;
                            }
                        }
                        if (cashValue) {
                            window.metodePembayaranTomSelect.setValue(cashValue, true);
                        }
                    }
                    // Show cash buttons since default is cash
                    window.dispatchEvent(new CustomEvent('toggle-cash-buttons', { detail: { show: true } }));
                }

                // Clear Produk TomSelect
                if (window.produkTomSelect) {
                    window.produkTomSelect.clear();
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

            // Broadcast initial state & when uang diterima changes
            broadcastToDisplay();
            const inputUangDisplay = document.getElementById('input-uang');
            if (inputUangDisplay) {
                inputUangDisplay.addEventListener('input', function() {
                    setTimeout(broadcastToDisplay, 200);
                });
            }

            // === Event: Cetak Struk via Bluetooth ===
            Livewire.on('cetak-struk-bluetooth', async (params) => {
                const transaksiId = params.transaksiId || params[0]?.transaksiId;
                if (!transaksiId) {
                    alert('Transaksi ID tidak tersedia untuk cetak Bluetooth!');
                    return;
                }

                try {
                    const response = await fetch(`/transaksi/${transaksiId}/struk-data`);
                    if (!response.ok) {
                        throw new Error('Gagal mengambil data struk');
                    }
                    const data = await response.json();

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

            // ============================================
            // KEYBOARD SHORTCUTS
            // ============================================

            // Track which modals are open via Filament events + DOM fallback
            const openModals = new Set();
            window.addEventListener('open-modal', (e) => openModals.add(e.detail.id));
            window.addEventListener('close-modal', (e) => openModals.delete(e.detail.id));
            // Livewire server-side $dispatch may bypass DOM events, so sync via MutationObserver
            const syncModal = (id) => {
                const el = document.getElementById(id);
                if (!el) return;
                const dialog = el.querySelector('[role="dialog"]');
                const isOpen = dialog && window.getComputedStyle(dialog).display !== 'none';
                isOpen ? openModals.add(id) : openModals.delete(id);
            };
            const modalObserver = new MutationObserver((mutations) => {
                const targets = new Set(mutations.map(m => m.target));
                ['previewPembayaran', 'confirmResetKeranjang'].forEach(id => {
                    const el = document.getElementById(id);
                    if (el && (targets.has(el) || el.contains([...targets][0]))) syncModal(id);
                });
            });
            ['previewPembayaran', 'confirmResetKeranjang'].forEach(id => {
                const el = document.getElementById(id);
                if (el) modalObserver.observe(el, { attributes: true, attributeFilter: ['style', 'class'], subtree: true });
            });

            document.addEventListener('keydown', function(e) {
                // --- Plain Enter: context-aware (preview pembayaran or reset keranjang) ---
                if (e.key === 'Enter' && !e.altKey && !e.ctrlKey && !e.shiftKey) {
                    if (openModals.has('previewPembayaran')) {
                        e.preventDefault();
                        @this.call('prosesBayarDanCetak');
                        return;
                    }
                    if (openModals.has('confirmResetKeranjang')) {
                        e.preventDefault();
                        @this.call('resetKeranjang');
                        window.dispatchEvent(new CustomEvent('close-modal', { detail: { id: 'confirmResetKeranjang' } }));
                        return;
                    }
                    return;
                }

                // --- Alt combinations ---
                if (e.altKey) {
                    const key = (e.key || '').toLowerCase();
                    switch (key) {
                        case 's':
                            e.preventDefault();
                            @this.call('prosesBayarDanSimpan');
                            break;
                        case 'p':
                            e.preventDefault();
                            if (window.pelangganTomSelect) {
                                window.pelangganTomSelect.focus();
                            }
                            break;
                        case 'm':
                            e.preventDefault();
                            if (window.metodePembayaranTomSelect) {
                                window.metodePembayaranTomSelect.focus();
                            }
                            break;
                        case 'l':
                            e.preventDefault();
                            @this.set('statusPembayaran', 'lunas');
                            break;
                        case 'k':
                            e.preventDefault();
                            @this.set('statusPembayaran', 'kasbon');
                            break;
                        case 'r':
                            e.preventDefault();
                            window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: 'confirmResetKeranjang' } }));
                            break;
                    }
                    return;
                }

                // --- Function keys ---
                switch (e.key) {
                    case 'F1':
                        e.preventDefault();
                        window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: 'modalShortcutHelp' } }));
                        break;
                    case 'F2':
                        e.preventDefault();
                        focusProdukInput();
                        break;
                    case 'F4':
                        e.preventDefault();
                        window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: 'showModalTambahPelanggan' } }));
                        break;
                    case 'F8':
                        e.preventDefault();
                        document.getElementById('input-uang')?.focus();
                        break;
                    case 'F9':
                        e.preventDefault();
                        window.dispatchEvent(new CustomEvent('open-modal', { detail: { id: 'previewPembayaran' } }));
                        break;
                }
            });
        });
    </script>
</x-filament-panels::page>
