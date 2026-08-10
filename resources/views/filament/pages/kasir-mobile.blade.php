<x-filament-panels::page>
{{--
    KASIR MOBILE VIEW (Adaptive Web Design)
    Single-root Livewire component — dirender oleh Kasir::getView()
    ketika isMobile = true (deteksi server-side dari User-Agent).

    Struktur mengikuti docs/adaptive_web_desain_halaman_kasir.md:
    - mobile/index.blade.php   → Screen 1: kasir (search, quick product, cart, sticky checkout, bottom nav)
    - mobile/payment.blade.php → Screen 2: pembayaran fullscreen
    - partials/modals.blade.php → modal shared (member, diskon, reset keranjang)
--}}
<div
    class="mk-mobile-root"
    style="
        min-height: 100dvh;
        background: var(--mk-surface-container, #eaeef2);
        font-family: 'Inter', sans-serif;
        position: relative;
    "
    x-data="{
        showCashButtons: {{ ($metodePembayarans->firstWhere('id', $metodePembayaranId)?->is_cash ?? false) ? 'true' : 'false' }},
        setCashAmount(amount) {
            const input = document.getElementById('mk-mob-input-uang');
            if (!input) return;
            input.value = amount.toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            input.dispatchEvent(new Event('input', { bubbles: true }));
            input.focus();
        }
    }"
    x-on:toggle-cash-buttons.window="showCashButtons = $event.detail.show"
>

{{-- Material Symbols (standar icon mobile — docs/mobile-ui-improvement.md) --}}
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200"/>

<style>
    body { overflow: hidden !important; }
    .fi-topbar, .fi-sidebar, .fi-page-header { display: none !important; }
    .fi-main { padding: 0 !important; }
    .fi-page { padding: 0 !important; max-width: 100% !important; }
    .material-symbols-outlined {
        font-family: 'Material Symbols Outlined';
        font-weight: normal; font-style: normal;
        font-size: 24px; line-height: 1;
        letter-spacing: normal; text-transform: none;
        display: inline-block; white-space: nowrap;
        word-wrap: normal; direction: ltr;
        -webkit-font-smoothing: antialiased;
        font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 24;
    }
    .mk-icon-fill { font-variation-settings: 'FILL' 1, 'wght' 400, 'GRAD' 0, 'opsz' 24; }
    .mk-mobile-root { --mk-primary:#126465; --mk-on-primary:#ffffff;
        --mk-primary-container:#347d7e; --mk-on-primary-container:#e0ffff;
        --mk-secondary-container:#fd934c;
        --mk-surface:#f6fafe; --mk-surface-container-lowest:#ffffff;
        --mk-surface-container-low:#f0f4f8; --mk-surface-container:#eaeef2;
        --mk-surface-container-high:#e4e9ed;
        --mk-outline-variant:#bec8c8; --mk-on-surface:#171c1f;
        --mk-on-surface-variant:#3f4948; --mk-error:#ba1a1a; }
    .dark .mk-mobile-root { --mk-surface:#15191c;
        --mk-surface-container-lowest:#101315; --mk-surface-container-low:#1b2023;
        --mk-surface-container:#1f2427; --mk-surface-container-high:#272d30;
        --mk-outline-variant:#3a4142; --mk-on-surface:#e2e6e9;
        --mk-on-surface-variant:#bfc8c7; }
    .mk-no-scrollbar::-webkit-scrollbar { display: none; }
    .mk-no-scrollbar { scrollbar-width: none; }
    /* Fallback utilities — tidak ter-compile di CSS bawaan Filament */
    .mk-mobile-root .grid { display: grid; }
    .mk-mobile-root .grid-cols-2 { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    .mk-mobile-root .grid-cols-3 { grid-template-columns: repeat(3, minmax(0, 1fr)); }
    .mk-mobile-root .aspect-square { aspect-ratio: 1 / 1; }
    .mk-mobile-root .active\:scale-95:active { transform: scale(.95); }
    /* Skeleton loading (hindari spinner penuh layar) */
    .mk-skeleton {
        position: relative; overflow: hidden;
        background: var(--mk-surface-container-high);
        border-radius: 12px;
    }
    .mk-skeleton::after {
        content: ''; position: absolute; inset: 0;
        transform: translateX(-100%);
        background: linear-gradient(90deg, transparent, rgba(255,255,255,.35), transparent);
        animation: mk-shimmer 1.2s infinite;
    }
    .dark .mk-skeleton::after {
        background: linear-gradient(90deg, transparent, rgba(255,255,255,.08), transparent);
    }
    @keyframes mk-shimmer { 100% { transform: translateX(100%); } }
    /* Animasi bottom sheet: opacity + translate-y */
    @keyframes mk-sheet-up { from { opacity:0; transform:translateY(32px); } to { opacity:1; transform:translateY(0); } }
    @keyframes mk-fade-in { from { opacity:0; } to { opacity:1; } }
    .mk-sheet { animation: mk-sheet-up .2s ease-out; }
    .mk-overlay { animation: mk-fade-in .2s ease-out; }
    /* Search TomSelect — tinggi 48px, rounded-xl, sesuai standar */
    .mk-mobile-root .ts-control {
        min-height: 48px; border-radius: 0.75rem;
        border-color: var(--mk-outline-variant);
        background: var(--mk-surface-container-lowest);
        color: var(--mk-on-surface);
        padding: 0.75rem 1rem 0.75rem 2.75rem;
        font-size: 0.875rem;
    }
    .mk-mobile-root .ts-wrapper { position: relative; }
    .mk-mobile-root .ts-wrapper::before {
        content: 'search';
        font-family: 'Material Symbols Outlined';
        font-size: 20px; line-height: 1;
        position: absolute; left: 0.875rem; top: 50%;
        transform: translateY(-50%);
        color: var(--mk-on-surface-variant);
        z-index: 2; pointer-events: none;
    }
    .mk-mobile-root .ts-dropdown {
        border-radius: 0.75rem;
        border-color: var(--mk-outline-variant);
        background: var(--mk-surface-container-lowest);
        color: var(--mk-on-surface);
    }
</style>

{{-- Screen 1: Kasir --}}
@include('filament.pages.kasir.mobile.index')

{{-- Screen 2: Pembayaran fullscreen --}}
@include('filament.pages.kasir.mobile.payment')

{{-- Modal member & konfirmasi reset (shared, dibutuhkan di mobile juga) --}}
@include('filament.pages.kasir.partials.modals')

{{-- TomSelect --}}
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css"/>
<script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Produk search — cukup set produkId:
    // - 1 opsi satuan  → auto tambah via event 'auto-tambah-ke-keranjang' (server)
    // - >1 opsi satuan → bottom sheet pilih opsi pembelian muncul (screen 1)
    const produkSel = document.getElementById('mk-mob-produkId');
    if (produkSel && typeof TomSelect !== 'undefined' && !produkSel.tomselect) {
        const ts = new TomSelect(produkSel, {
            placeholder: 'Cari produk atau barcode...',
            maxOptions: 200,
            create: false,
            onChange(value) {
                if (!value) return;
                @this.set('produkId', value).then(() => {
                    ts.clear(true); ts.blur();
                });
            },
        });
    }
    // Pelanggan select
    const pelSel = document.getElementById('mk-mob-pay-pelanggan');
    if (pelSel && typeof TomSelect !== 'undefined' && !pelSel.tomselect) {
        new TomSelect(pelSel, { create:false, onChange(v){ @this.set('pelangganId', v); } });
    }
    // Shift select
    const shiftSel = document.getElementById('mk-mob-pay-shift');
    if (shiftSel && typeof TomSelect !== 'undefined' && !shiftSel.tomselect) {
        new TomSelect(shiftSel, { create:false, onChange(v){ @this.set('shiftId', v); } });
    }
});
</script>

</div>{{-- /mk-mobile-root --}}
</x-filament-panels::page>
