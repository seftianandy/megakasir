{{--
    MOBILE — SCREEN 2: PEMBAYARAN (fullscreen)
    Di-include oleh kasir-mobile.blade.php (adaptive wrapper).
    Layout mengikuti referensi docs/referensi/pembayaran-kasir-mobile.html
    Seluruh state & aksi memakai Livewire Kasir yang sama dengan desktop.
--}}
<div x-show="$wire.showMobilePayment" style="display:flex; flex-direction:column; height:100dvh;">

    {{-- Header --}}
    <header class="flex-shrink-0 flex items-center justify-between px-4 shadow-sm"
        style="height:56px; background:var(--mk-primary); color:var(--mk-on-primary); z-index:30;">
        <div class="flex items-center gap-3">
            <button type="button" wire:click="$set('showMobilePayment', false)"
                class="flex items-center justify-center -ml-2 rounded-full transition active:scale-95"
                style="width:44px; height:44px; background:rgba(255,255,255,0.15);">
                <span class="material-symbols-outlined" style="font-size:24px;">arrow_back</span>
            </button>
            <h1 class="font-semibold text-base">Pembayaran</h1>
        </div>
        <div class="text-xs opacity-75">{{ count($cart) }} produk</div>
    </header>

    {{-- Scrollable body (satu scroll utama) --}}
    <main class="flex-1 overflow-y-auto mk-no-scrollbar px-4 space-y-4"
        style="padding-top:16px; padding-bottom:calc(220px + env(safe-area-inset-bottom));">

        {{-- Ringkasan item --}}
        <div class="rounded-xl border p-4"
            style="background:var(--mk-surface-container-lowest); border-color:var(--mk-outline-variant);">
            <p class="text-xs font-semibold uppercase mb-3"
                style="color:var(--mk-on-surface-variant); letter-spacing:.05em;">Item Belanja</p>
            <div class="space-y-2">
                @foreach($cart as $item)
                <div class="flex justify-between text-sm">
                    <span class="truncate flex-1 mr-2" style="color:var(--mk-on-surface);">
                        {{ $item['nama'] }} <span style="color:var(--mk-on-surface-variant);">× {{ $item['jumlah'] }}</span>
                    </span>
                    <span class="font-medium flex-shrink-0" style="color:var(--mk-on-surface);">
                        Rp {{ number_format($item['total'], 0, ',', '.') }}
                    </span>
                </div>
                @endforeach
            </div>
        </div>

        {{-- Pelanggan --}}
        <div class="rounded-xl border p-4"
            style="background:var(--mk-surface-container-lowest); border-color:var(--mk-outline-variant);">
            <p class="text-xs font-semibold uppercase mb-2"
                style="color:var(--mk-on-surface-variant); letter-spacing:.05em;">Pelanggan / Member</p>
            <div wire:ignore>
                <select id="mk-mob-pay-pelanggan"
                    class="mk-mob-pay-pelanggan-select w-full rounded-lg border px-3 py-2.5 text-sm"
                    style="background:var(--mk-surface-container); border-color:var(--mk-outline-variant); color:var(--mk-on-surface);">
                    @foreach($pelanggans as $pelanggan)
                        <option value="{{ $pelanggan->id }}"
                            @selected((string)$pelanggan->id === (string)$pelangganId)>
                            {{ $pelanggan->nama }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Tanggal --}}
        <div class="rounded-xl border p-4"
            style="background:var(--mk-surface-container-lowest); border-color:var(--mk-outline-variant);">
            <p class="text-xs font-semibold uppercase mb-2"
                style="color:var(--mk-on-surface-variant); letter-spacing:.05em;">Tanggal Transaksi</p>
            <input type="date" wire:model.live="tanggal_transaksi" max="{{ now()->toDateString() }}"
                class="w-full rounded-lg border px-3 py-2.5 text-sm"
                style="background:var(--mk-surface-container); border-color:var(--mk-outline-variant); color:var(--mk-on-surface);"/>
            @if($tanggal_transaksi && $tanggal_transaksi !== now()->toDateString())
                <p class="mt-1.5 text-xs" style="color:#d97706;">
                    ⚠️ Backdate: {{ \Carbon\Carbon::parse($tanggal_transaksi)->translatedFormat('d M Y') }}
                </p>
            @endif
        </div>

        {{-- Voucher --}}
        <div class="rounded-xl border p-4"
            style="background:var(--mk-surface-container-lowest); border-color:var(--mk-outline-variant);">
            <p class="text-xs font-semibold uppercase mb-2"
                style="color:var(--mk-on-surface-variant); letter-spacing:.05em;">Voucher</p>
            <div class="flex gap-2">
                <input type="text" wire:model="kodeDiskon" placeholder="Kode voucher..."
                    class="flex-1 rounded-lg border px-3 py-2.5 text-sm uppercase"
                    style="background:var(--mk-surface-container); border-color:var(--mk-outline-variant); color:var(--mk-on-surface);"
                    @if($kodeDiskonValid) disabled @endif/>
                @if($kodeDiskonValid)
                    <button type="button" wire:click="hapusKodeDiskon"
                        class="px-4 py-2.5 rounded-lg text-sm font-semibold"
                        style="background:#fee2e2; color:#dc2626;">Hapus</button>
                @else
                    <button type="button" wire:click="validateKodeDiskon"
                        class="px-4 py-2.5 rounded-lg text-sm font-semibold active:scale-95 transition"
                        style="background:var(--mk-primary-container,#347d7e); color:#fff;">Pakai</button>
                @endif
            </div>
            @if($kodeDiskonValid)
            <div class="mt-2 rounded-lg p-2 text-xs"
                style="background:#f0fdf4; color:#15803d; border:1px solid #bbf7d0;">
                ✓ {{ $kodeDiskonValid->nama_diskon }} —
                @if($kodeDiskonValid->tipe_diskon==='persen'){{ $kodeDiskonValid->nilai_diskon }}%
                @else Rp {{ number_format($kodeDiskonValid->nilai_diskon,0,',','.') }}
                @endif
            </div>
            @endif
        </div>

        {{-- PPN --}}
        @if($pajakPpn)
        <div class="rounded-xl border p-4 flex items-center justify-between"
            style="background:var(--mk-surface-container-lowest); border-color:var(--mk-outline-variant);">
            <span class="text-sm font-medium" style="color:var(--mk-on-surface);">
                {{ $pajakPpn->nama }} ({{ $pajakPpn->persen }}%)
            </span>
            <label class="relative inline-flex items-center cursor-pointer">
                <input type="checkbox" wire:model.live="gunakan_ppn" class="sr-only peer"/>
                <div class="w-11 h-6 rounded-full transition-all peer
                    after:content-[''] after:absolute after:top-[2px] after:left-[2px]
                    after:bg-white after:rounded-full after:h-5 after:w-5 after:transition-all
                    peer-checked:after:translate-x-full"
                    style="background:{{ $gunakan_ppn ? 'var(--mk-primary)' : 'var(--mk-outline-variant)' }};"></div>
            </label>
        </div>
        @endif

        {{-- Shift --}}
        <div class="rounded-xl border p-4"
            style="background:var(--mk-surface-container-lowest); border-color:var(--mk-outline-variant);">
            <p class="text-xs font-semibold uppercase mb-2"
                style="color:var(--mk-on-surface-variant); letter-spacing:.05em;">Shift Kerja</p>
            <div wire:ignore>
                <select id="mk-mob-pay-shift"
                    class="mk-mob-pay-shift-select w-full rounded-lg border px-3 py-2.5 text-sm"
                    style="background:var(--mk-surface-container); border-color:var(--mk-outline-variant); color:var(--mk-on-surface);">
                    @foreach($shifts as $shift)
                        <option value="{{ $shift->id }}"
                            @selected((string)$shift->id === (string)$shiftId)>
                            {{ $shift->nama_lengkap }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Status Pembayaran --}}
        <div class="rounded-xl border p-4"
            style="background:var(--mk-surface-container-lowest); border-color:var(--mk-outline-variant);">
            <p class="text-xs font-semibold uppercase mb-3"
                style="color:var(--mk-on-surface-variant); letter-spacing:.05em;">Status Pembayaran</p>
            <div class="flex rounded-xl p-1 gap-1" style="background:var(--mk-surface-container);">
                <button type="button" wire:click="$set('statusPembayaran','lunas')"
                    class="flex-1 py-2.5 rounded-lg text-sm font-semibold transition active:scale-95"
                    style="{{ $statusPembayaran==='lunas'
                        ? 'background:var(--mk-primary);color:var(--mk-on-primary);box-shadow:0 1px 4px rgba(0,0,0,.15);'
                        : 'background:transparent;color:var(--mk-on-surface-variant);' }}">Lunas</button>
                <button type="button" wire:click="$set('statusPembayaran','kasbon')"
                    class="flex-1 py-2.5 rounded-lg text-sm font-semibold transition active:scale-95"
                    style="{{ $statusPembayaran==='kasbon'
                        ? 'background:var(--mk-primary);color:var(--mk-on-primary);box-shadow:0 1px 4px rgba(0,0,0,.15);'
                        : 'background:transparent;color:var(--mk-on-surface-variant);' }}">Kasbon</button>
            </div>
        </div>

        {{-- Metode Pembayaran --}}
        <div class="rounded-xl border p-4"
            style="background:var(--mk-surface-container-lowest); border-color:var(--mk-outline-variant);">
            <p class="text-xs font-semibold uppercase mb-3"
                style="color:var(--mk-on-surface-variant); letter-spacing:.05em;">Metode Pembayaran</p>
            <div class="grid grid-cols-2 gap-2">
                @foreach($metodePembayarans as $metode)
                <button type="button" wire:key="mk-mob-metode-{{ $metode->id }}"
                    wire:click="$set('metodePembayaranId', {{ $metode->id }})"
                    class="flex items-center justify-center gap-2 rounded-xl border py-3 px-3 text-sm font-medium transition active:scale-95"
                    style="{{ (string)$metodePembayaranId===(string)$metode->id
                        ? 'border-width:2px;border-color:var(--mk-primary);background:rgba(18,100,101,.07);color:var(--mk-primary);'
                        : 'border-color:var(--mk-outline-variant);color:var(--mk-on-surface-variant);background:var(--mk-surface-container);' }}">
                    <span class="truncate">{{ $metode->nama_metode }}</span>
                </button>
                @endforeach
            </div>
        </div>

        {{-- Nominal Cepat --}}
        <div x-show="showCashButtons" x-cloak x-transition.opacity.duration.150ms
            class="rounded-xl border p-4"
            style="background:var(--mk-surface-container-lowest); border-color:var(--mk-outline-variant);">
            <p class="text-xs font-semibold uppercase mb-3"
                style="color:var(--mk-on-surface-variant); letter-spacing:.05em;">Nominal Cepat</p>
            <div class="grid grid-cols-3 gap-2">
                @foreach([5000,10000,20000,50000,100000] as $nominal)
                <button type="button" x-on:click="setCashAmount({{ $nominal }})"
                    class="rounded-xl border py-3 text-sm font-semibold text-center active:scale-95 transition"
                    style="border-color:var(--mk-outline-variant); color:var(--mk-on-surface-variant); background:var(--mk-surface-container);">
                    {{ number_format($nominal/1000,0) }}k
                </button>
                @endforeach
                <button type="button" x-on:click="setCashAmount({{ $grand_total ?? 0 }})"
                    class="rounded-xl border-2 py-3 text-sm font-semibold text-center active:scale-95 transition"
                    style="border-color:var(--mk-primary); color:var(--mk-primary); background:rgba(18,100,101,.07);">
                    Pas
                </button>
            </div>
        </div>

        {{-- Input Uang --}}
        <div class="rounded-xl border p-4"
            style="background:var(--mk-surface-container-lowest); border-color:var(--mk-outline-variant);">
            <p class="text-xs font-semibold uppercase mb-3"
                style="color:var(--mk-on-surface-variant); letter-spacing:.05em;">
                {{ $statusPembayaran==='lunas' ? 'Uang Diterima' : 'Uang Muka / Cicilan' }}
            </p>
            <div class="relative">
                <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-lg"
                    style="color:var(--mk-on-surface-variant);">Rp</span>
                <input type="text" id="mk-mob-input-uang" inputmode="numeric" placeholder="0"
                    x-on:input="
                        let val=$el.value.replace(/\D/g,'');
                        $el.value=val?parseInt(val).toLocaleString('id-ID'):'';
                        $wire.set('uangDibayar',parseInt(val||0));"
                    class="w-full rounded-xl border-0 text-right pr-4 py-5 font-black text-2xl"
                    style="background:var(--mk-surface-container); color:var(--mk-primary); letter-spacing:-.02em;"/>
            </div>
        </div>

    </main>

    {{-- Sticky footer: ringkasan + tombol bayar --}}
    <div class="flex-shrink-0 px-4 pt-4 rounded-t-2xl"
        style="background:var(--mk-surface-container-lowest); border-top:1px solid var(--mk-outline-variant);
               box-shadow:0 -4px 24px rgba(0,0,0,.12);
               padding-bottom:calc(24px + env(safe-area-inset-bottom));">
        <div class="space-y-1 mb-4">
            @if(($total_diskon??0)>0)
            <div class="flex justify-between text-sm" style="color:var(--mk-on-surface-variant);">
                <span>Diskon</span>
                <span style="color:#16a34a;">-Rp {{ number_format($total_diskon,0,',','.') }}</span>
            </div>
            @endif
            @if(($nilai_pajak??0)>0)
            <div class="flex justify-between text-sm" style="color:var(--mk-on-surface-variant);">
                <span>{{ $pajakPpn->nama }}</span>
                <span>+Rp {{ number_format($nilai_pajak,0,',','.') }}</span>
            </div>
            @endif
            <div class="flex justify-between items-end pt-2 border-t"
                style="border-color:var(--mk-outline-variant);">
                <span class="font-semibold text-base" style="color:var(--mk-on-surface);">Total Akhir</span>
                <span class="font-black text-xl" style="color:var(--mk-primary); letter-spacing:-.02em;">
                    Rp {{ number_format($grand_total??0,0,',','.') }}
                </span>
            </div>
            @if($uangDibayar > 0)
            <div class="flex justify-between items-center pt-2 rounded-xl px-3 py-2"
                style="{{ $statusPembayaran==='lunas'
                    ? 'background:#f0fdf4;color:#15803d;'
                    : 'background:#fff7ed;color:#c2410c;' }}">
                <span class="text-sm font-medium">
                    {{ $statusPembayaran==='lunas' ? 'Kembalian' : 'Kurang Bayar' }}
                </span>
                <span class="font-black text-lg">
                    Rp {{ number_format($statusPembayaran==='lunas'?($kembalian??0):($sisa_pembayaran??0),0,',','.') }}
                </span>
            </div>
            @endif
        </div>
        <div class="flex gap-3">
            <button type="button" wire:click="prosesBayarDanSimpan" wire:loading.attr="disabled"
                class="flex-1 py-4 rounded-2xl font-bold text-base flex items-center justify-center gap-2 active:scale-95 transition"
                style="background:var(--mk-secondary-container,#fd934c); color:#fff; box-shadow:0 4px 16px rgba(153,71,0,.3);">
                <span wire:loading.remove wire:target="prosesBayarDanSimpan">Bayar &amp; Simpan</span>
                <span wire:loading wire:target="prosesBayarDanSimpan" class="flex items-center gap-2">
                    <svg class="w-4 h-4 animate-spin" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"/>
                    </svg>
                    Memproses...
                </span>
            </button>
            <button type="button" wire:click="prosesBayarDanCetak" wire:loading.attr="disabled"
                class="px-4 py-4 rounded-2xl font-bold flex items-center justify-center active:scale-95 transition border-2"
                style="min-width:44px; min-height:44px; border-color:var(--mk-primary); color:var(--mk-primary); background:rgba(18,100,101,.07);"
                title="Bayar & Cetak Struk">
                <span class="material-symbols-outlined" style="font-size:24px;">print</span>
            </button>
        </div>
    </div>

</div>{{-- /screen 2 --}}
