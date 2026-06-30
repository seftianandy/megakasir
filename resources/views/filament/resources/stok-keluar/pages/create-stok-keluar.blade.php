<x-filament-panels::page>

    {{-- ── SECTION 1: Daftar Nota Pembelian ── --}}
    <x-filament::section class="mt-4">
        <x-slot name="heading">📋 Daftar Nota Pembelian (Selesai)</x-slot>

        {{-- Filter Bar --}}
        <div class="flex flex-wrap gap-3 mb-4 items-end">
            <div class="flex flex-col gap-1">
                <label class="text-xs font-medium text-gray-600 dark:text-gray-400">Dari Tanggal</label>
                <input type="date" wire:model.live="filterDari"
                    class="text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-primary-500" />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-medium text-gray-600 dark:text-gray-400">Sampai Tanggal</label>
                <input type="date" wire:model.live="filterSampai"
                    class="text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-primary-500" />
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-medium text-gray-600 dark:text-gray-400">Supplier</label>
                <select wire:model.live="filterSupplier"
                    class="text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-primary-500">
                    <option value="">Semua Supplier</option>
                    @foreach($this->suppliers as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex flex-col gap-1">
                <label class="text-xs font-medium text-gray-600 dark:text-gray-400">Kadaluarsa</label>
                <select wire:model.live="filterKadaluarsa"
                    class="text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-primary-500">
                    <option value="">Semua</option>
                    <option value="mendekati">🟡 Mendekati Kadaluarsa</option>
                    <option value="sudah">🔴 Sudah Kadaluarsa</option>
                </select>
            </div>
            @if($filterDari || $filterSampai || $filterSupplier || $filterKadaluarsa)
                <button wire:click="resetFilter"
                    class="self-end text-xs text-red-500 hover:text-red-700 flex items-center gap-1 pb-2">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Reset Filter
                </button>
            @endif
        </div>

        {{-- Tabel Nota --}}
        <div class="relative overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                        <th class="px-4 py-3 text-left">No. Nota</th>
                        <th class="px-4 py-3 text-left">Supplier</th>
                        <th class="px-4 py-3 text-center">Jml Produk</th>
                        <th class="px-4 py-3 text-left">Tanggal Selesai</th>
                        <th class="px-4 py-3 text-right">Total Nilai</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($this->notas as $nota)
                        @php $isSelected = $selectedNotaId === $nota->id; @endphp
                        <tr
                            wire:click="selectNota({{ $nota->id }})"
                            wire:loading.class="opacity-50"
                            wire:target="selectNota"
                            style="cursor:pointer; transition: background-color 0.2s ease;
                                @if($isSelected) background-color:#eff6ff; box-shadow:inset 0 0 0 1px #93c5fd; @else background-color:#ffffff; @endif"
                            onmouseover="@if(!$isSelected) this.style.backgroundColor='#f9fafb'; @endif"
                            onmouseout="@if(!$isSelected) this.style.backgroundColor='#ffffff'; @endif"
                        >
                            <td class="px-4 py-4 font-semibold text-gray-900 dark:text-gray-100 font-mono text-xs">
                                {{ $nota->no_nota }}
                                @if($nota->has_sudah_kadaluarsa)
                                    <span title="Ada produk sudah kadaluarsa" style="margin-left:4px;">🔴</span>
                                @elseif($nota->has_mendekati_kadaluarsa)
                                    <span title="Ada produk mendekati kadaluarsa" style="margin-left:4px;">🟡</span>
                                @endif
                            </td>
                            <td class="px-4 py-4 text-gray-600 dark:text-gray-400 text-xs">
                                @php
                                    $supplierNames = collect($nota->stokMasuks)
                                        ->map(fn($sm) => $sm->produk?->supplier?->name)
                                        ->filter()->unique()->values();
                                @endphp
                                @if($supplierNames->isNotEmpty())
                                    {{ $supplierNames->implode(', ') }}
                                @else
                                    {{ $nota->supplier?->name ?? '—' }}
                                @endif
                            </td>
                            <td class="px-4 py-4 text-center">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-300 text-xs font-bold">{{ $nota->stok_masuks_count }}</span>
                            </td>
                            <td class="px-4 py-4 text-gray-600 dark:text-gray-400 text-xs">{{ $nota->tanggal_selesai ? Carbon\Carbon::parse($nota->tanggal_selesai)->format('d M Y') : '—' }}</td>
                            <td class="px-4 py-4 text-right text-gray-900 dark:text-gray-100 font-mono text-xs font-semibold">Rp {{ number_format($nota->total_nilai ?? 0, 0, ',', '.') }}</td>
                            <td class="px-4 py-4 text-center" wire:click.stop>
                                <button wire:click="selectNota({{ $nota->id }})"
                                    class="p-1.5 rounded-lg text-primary-600 hover:bg-primary-50 dark:hover:bg-primary-900/30 transition-colors"
                                    title="{{ $isSelected ? 'Tutup detail' : 'Lihat detail' }}">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        @if($isSelected)
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                                        @else
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        @endif
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-gray-400 dark:text-gray-500">
                                <div class="text-3xl mb-2">📋</div>
                                <p class="text-sm">Tidak ada nota pembelian selesai dengan stok tersisa</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @php $notas = $this->notas; @endphp
        <div style="margin-top:20px; padding-top:14px; border-top:1px solid #e5e7eb; display:flex; align-items:center; justify-content:space-between; gap:20px; flex-wrap:wrap;">
            <div style="display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
                <div style="display:flex; align-items:center; gap:10px; font-size:13px; color:#4b5563;">
                    <span>Per halaman:</span>
                    <select wire:model.live="notaPerPage"
                        style="height:36px; min-width:68px; padding:0 12px; border-radius:10px; border:1px solid #d1d5db; background-color:#fff; color:#111827; font-size:13px; font-weight:500; cursor:pointer;"
                        onfocus="this.style.borderColor='#018390'; this.style.boxShadow='0 0 0 3px rgba(1,131,144,0.15)';"
                        onblur="this.style.borderColor='#d1d5db'; this.style.boxShadow='none';">
                        <option value="10">10</option><option value="15">15</option><option value="25">25</option><option value="50">50</option>
                    </select>
                </div>
                <div style="font-size:13px; color:#6b7280;">
                    Menampilkan <strong>{{ $notas->firstItem() ?? 0 }}</strong> - <strong>{{ $notas->lastItem() ?? 0 }}</strong> dari <strong>{{ $notas->total() }}</strong> data
                </div>
            </div>
            @if($notas->hasPages())
                <div style="display:flex; align-items:center; gap:8px; user-select:none;">
                    @if($notas->onFirstPage())
                        <button disabled style="width:36px; height:36px; border-radius:10px; border:1px solid #e5e7eb; background:#f9fafb; color:#9ca3af; cursor:not-allowed;">‹</button>
                    @else
                        <button wire:click="previousPage('nota_page')" style="width:36px; height:36px; border-radius:10px; border:1px solid #e5e7eb; background:#fff; color:#374151; cursor:pointer;">‹</button>
                    @endif
                    @php $cp=$notas->currentPage(); $lp=$notas->lastPage(); $s=max(1,$cp-2); $e=min($lp,$cp+2); @endphp
                    @for($p=$s; $p<=$e; $p++)
                        @if($p==$cp)
                            <button disabled style="min-width:36px; height:36px; border-radius:10px; border:1px solid #018390; background:#018390; color:#fff; font-size:13px; font-weight:600;">{{ $p }}</button>
                        @else
                            <button wire:click="gotoPage({{ $p }}, 'nota_page')" style="min-width:36px; height:36px; border-radius:10px; border:1px solid #e5e7eb; background:#fff; color:#374151; font-size:13px; cursor:pointer;">{{ $p }}</button>
                        @endif
                    @endfor
                    @if($notas->hasMorePages())
                        <button wire:click="nextPage('nota_page')" style="width:36px; height:36px; border-radius:10px; border:1px solid #e5e7eb; background:#fff; color:#374151; cursor:pointer;">›</button>
                    @else
                        <button disabled style="width:36px; height:36px; border-radius:10px; border:1px solid #e5e7eb; background:#f9fafb; color:#9ca3af; cursor:not-allowed;">›</button>
                    @endif
                </div>
            @endif
        </div>
    </x-filament::section>

    {{-- ── SECTION 1.5: Produk Tanpa Nota (Data Lama) ── --}}
    <x-filament::section class="mt-4">
        <x-slot name="heading">
            <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                <span style="font-size:14px; font-weight:600; color:#111827;">📦 Produk Tanpa Nota (Data Lama)</span>
                <span style="padding:3px 10px; border-radius:9999px; font-size:11px; font-weight:600; background:#fef9c3; color:#854d0e;">Stok masuk tanpa nota pembelian</span>
            </div>
        </x-slot>
        <x-slot name="description">
            Produk yang stok masuknya tidak memiliki nota pembelian. Klik tombol di bawah untuk menampilkan / menyembunyikan daftar.
        </x-slot>

        <div class="mb-3">
            <button wire:click="toggleTanpaNota"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-lg text-sm font-medium transition-colors
                    {{ $showTanpaNota ? 'bg-yellow-100 text-yellow-800 hover:bg-yellow-200' : 'bg-gray-100 text-gray-700 hover:bg-gray-200' }}">
                @if($showTanpaNota)
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                    </svg>
                    Sembunyikan
                @else
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                    Tampilkan Produk Tanpa Nota
                @endif
            </button>
        </div>

        @if($showTanpaNota)
            @php $tanpaNotas = $this->detailItemsTanpaNota; @endphp

            {{-- Search Filter --}}
            <div class="flex flex-wrap gap-3 mb-4 items-end">
                <div class="flex flex-col gap-1 flex-1 min-w-[200px]">
                    <label class="text-xs font-medium text-gray-600 dark:text-gray-400">Cari Produk</label>
                    <input type="text" wire:model.live.debounce.400ms="filterTanpaNotaProduk"
                        placeholder="Nama, kode, atau barcode..."
                        class="text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-primary-500" />
                </div>
                @if($filterTanpaNotaProduk)
                    <button wire:click="$set('filterTanpaNotaProduk', '')"
                        class="self-end text-xs text-red-500 hover:text-red-700 flex items-center gap-1 pb-2">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                        Reset
                    </button>
                @endif
            </div>

            @if($tanpaNotas && $tanpaNotas->isNotEmpty())
                <div class="relative overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700" id="detail-keluar-tanpa-nota-section">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-yellow-50 dark:bg-yellow-900/20 border-b border-gray-200 dark:border-gray-700 text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                                <th class="px-3 py-3 text-left">Produk</th>
                                <th class="px-3 py-3 text-left">Tgl Masuk</th>
                                <th class="px-3 py-3 text-center">Sisa Stok</th>
                                <th class="px-3 py-3 text-right">Harga Beli</th>
                                <th class="px-3 py-3 text-center" style="min-width:100px;">Jumlah Keluar</th>
                                <th class="px-3 py-3 text-left" style="min-width:140px;">Kategori</th>
                                <th class="px-3 py-3 text-left" style="min-width:120px;">Keterangan</th>
                                <th class="px-3 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($tanpaNotas as $sm)
                                @php
                                    $info = $this->getSisaInfo($sm);
                                    $produk = $sm->produk;
                                    $smId = $sm->id;
                                    $ri = $rowInput[$smId] ?? [];
                                    $alreadyInCart = collect($keranjang)->contains('stok_masuk_id', $smId);
                                @endphp
                                <tr class="{{ $alreadyInCart ? 'bg-green-50 dark:bg-green-900/10' : 'bg-white dark:bg-gray-900' }} hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                                    <td class="px-3 py-3 align-top">
                                        <div class="font-semibold text-gray-900 dark:text-gray-100 text-xs">{{ $produk?->nama_produk ?? '—' }}</div>
                                        @if($produk?->kode_produk)
                                            <div class="text-xs text-gray-400 mt-0.5">{{ $produk->kode_produk }}</div>
                                        @endif
                                        @if($produk?->barcode)
                                            <div class="text-xs text-blue-500 dark:text-blue-400 mt-0.5 font-mono">{{ $produk->barcode }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 align-top text-xs text-gray-500 dark:text-gray-400">
                                        {{ $sm->tanggal_masuk ? $sm->tanggal_masuk->format('d M Y') : '—' }}
                                    </td>
                                    <td class="px-3 py-3 text-center align-top">
                                        <span class="font-bold text-gray-900 dark:text-gray-100 text-xs">{{ $info['display'] }}</span>
                                    </td>
                                    <td class="px-3 py-3 text-right align-top text-gray-600 dark:text-gray-400 font-mono text-xs">
                                        Rp {{ number_format($sm->harga_beli ?? 0, 0, ',', '.') }}
                                    </td>
                                    <td class="px-3 py-3 align-top">
                                        @if($info['has_konversi'])
                                            <div class="flex flex-col gap-1">
                                                <div class="flex items-center rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 focus-within:ring-2 focus-within:ring-primary-500 overflow-hidden">
                                                    <input type="number" wire:model.live="rowInput.{{ $smId }}.jumlah_paket"
                                                        wire:change="clampJumlah({{ $smId }}, 'jumlah_paket')"
                                                        min="0" placeholder="0"
                                                        class="w-full text-center text-sm border-0 bg-transparent px-2 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-0 focus:outline-none" />
                                                    <span class="flex-shrink-0 px-2 py-1.5 text-xs font-medium text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-700 border-l border-gray-300 dark:border-gray-600">{{ $info['satuan_paket_label'] }}</span>
                                                </div>
                                                <div class="flex items-center rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 focus-within:ring-2 focus-within:ring-primary-500 overflow-hidden">
                                                    <input type="number" wire:model.live="rowInput.{{ $smId }}.jumlah_eceran"
                                                        wire:change="clampJumlah({{ $smId }}, 'jumlah_eceran')"
                                                        min="0" placeholder="0"
                                                        class="w-full text-center text-sm border-0 bg-transparent px-2 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-0 focus:outline-none" />
                                                    <span class="flex-shrink-0 px-2 py-1.5 text-xs font-medium text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-700 border-l border-gray-300 dark:border-gray-600">{{ $info['satuan_label'] }}</span>
                                                </div>
                                                <span class="text-[10px] text-gray-400 dark:text-gray-500">maks {{ $info['display'] }}</span>
                                            </div>
                                        @else
                                            <div class="flex items-center rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 focus-within:ring-2 focus-within:ring-primary-500 overflow-hidden">
                                                <input type="number" wire:model.live="rowInput.{{ $smId }}.jumlah"
                                                    wire:change="clampJumlah({{ $smId }}, 'jumlah')"
                                                    min="1" max="{{ $info['max_qty'] }}" placeholder="max {{ $info['max_qty'] }}"
                                                    class="w-full text-center text-sm border-0 bg-transparent px-2 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-0 focus:outline-none" />
                                                <span class="flex-shrink-0 px-2 py-1.5 text-xs font-medium text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-700 border-r border-gray-300 dark:border-gray-600">{{ $info['satuan_label'] }}</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 align-top">
                                        <select wire:model.live="rowInput.{{ $smId }}.kategori_keluar"
                                            class="w-full text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-2 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-primary-500">
                                            <option value="">— Pilih —</option>
                                            @foreach(\App\Models\StokKeluar::KATEGORI_OPTIONS as $val => $label)
                                                <option value="{{ $val }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-3 py-3 align-top">
                                        <textarea
                                            wire:model.live.debounce.500ms="rowInput.{{ $smId }}.keterangan"
                                            placeholder="Opsional"
                                            rows="6"
                                            class="w-full text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-2 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-primary-500"
                                        ></textarea>
                                    </td>
                                    <td class="px-3 py-3 text-center align-top">
                                        <button wire:click="addToKeranjang({{ $smId }})"
                                            class="p-2 rounded-lg {{ $alreadyInCart ? 'text-green-600 hover:bg-green-50' : 'text-primary-600 hover:bg-primary-50' }} dark:hover:bg-primary-900/30 transition-colors"
                                            title="{{ $alreadyInCart ? 'Perbarui di keranjang' : 'Tambah ke keranjang' }}">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                @if($alreadyInCart)
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                @else
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                                @endif
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Pagination --}}
                <div style="margin-top:16px; padding-top:12px; border-top:1px solid #e5e7eb; display:flex; align-items:center; justify-content:space-between; gap:16px; flex-wrap:wrap;">
                    <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                        <div style="display:flex; align-items:center; gap:8px; font-size:13px; color:#4b5563;">
                            <span>Per halaman:</span>
                            <select wire:model.live="tanpaNotaPerPage"
                                style="height:36px; min-width:68px; padding:0 12px; border-radius:10px; border:1px solid #d1d5db; background-color:#fff; color:#111827; font-size:13px; font-weight:500; cursor:pointer;">
                                <option value="10">10</option><option value="15">15</option><option value="25">25</option><option value="50">50</option>
                            </select>
                        </div>
                        <div style="font-size:13px; color:#6b7280;">
                            Menampilkan <strong>{{ $tanpaNotas->firstItem() ?? 0 }}</strong> - <strong>{{ $tanpaNotas->lastItem() ?? 0 }}</strong> dari <strong>{{ $tanpaNotas->total() }}</strong> data
                        </div>
                    </div>
                    @if($tanpaNotas->hasPages())
                        <div style="display:flex; align-items:center; gap:8px; user-select:none;">
                            @if($tanpaNotas->onFirstPage())
                                <button disabled style="width:36px; height:36px; border-radius:10px; border:1px solid #e5e7eb; background:#f9fafb; color:#9ca3af; cursor:not-allowed;">‹</button>
                            @else
                                <button wire:click="previousPage('tanpa_nota_page')" style="width:36px; height:36px; border-radius:10px; border:1px solid #e5e7eb; background:#fff; color:#374151; cursor:pointer;">‹</button>
                            @endif
                            @php $cp=$tanpaNotas->currentPage(); $lp=$tanpaNotas->lastPage(); $s=max(1,$cp-2); $e=min($lp,$cp+2); @endphp
                            @for($p=$s; $p<=$e; $p++)
                                @if($p==$cp)
                                    <button disabled style="min-width:36px; height:36px; border-radius:10px; border:1px solid #018390; background:#018390; color:#fff; font-size:13px; font-weight:600;">{{ $p }}</button>
                                @else
                                    <button wire:click="gotoPage({{ $p }}, 'tanpa_nota_page')" style="min-width:36px; height:36px; border-radius:10px; border:1px solid #e5e7eb; background:#fff; color:#374151; font-size:13px; cursor:pointer;">{{ $p }}</button>
                                @endif
                            @endfor
                            @if($tanpaNotas->hasMorePages())
                                <button wire:click="nextPage('tanpa_nota_page')" style="width:36px; height:36px; border-radius:10px; border:1px solid #e5e7eb; background:#fff; color:#374151; cursor:pointer;">›</button>
                            @else
                                <button disabled style="width:36px; height:36px; border-radius:10px; border:1px solid #e5e7eb; background:#f9fafb; color:#9ca3af; cursor:not-allowed;">›</button>
                            @endif
                        </div>
                    @endif
                </div>
            @else
                <div class="py-8 text-center text-gray-500 dark:text-gray-400">
                    <div class="text-3xl mb-2">📦</div>
                    <p class="text-sm">Tidak ada produk tanpa nota dengan sisa stok</p>
                    @if($filterTanpaNotaProduk)
                        <p class="text-xs mt-1">Coba ubah kata kunci pencarian.</p>
                    @endif
                </div>
            @endif
        @endif
    </x-filament::section>

    {{-- ── SECTION 2: Detail Produk ── --}}
    @if($selectedNotaId && $this->selectedNota)
        @php $nota = $this->selectedNota; $details = $this->detailItems; @endphp
        <x-filament::section class="mt-4" id="detail-keluar-section" wire:loading.class.delay="opacity-50" wire:target="selectNota">
            <x-slot name="heading">
                <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                    <span style="font-size:14px; font-weight:500; color:#111827;">📦 Detail Produk — {{ $nota->no_nota }}</span>
                    <span style="padding:3px 10px; border-radius:9999px; font-size:12px; font-weight:600; background:#dcfce7; color:#15803d;">{{ $details->count() }} item tersedia</span>
                </div>
            </x-slot>
            <x-slot name="description">
                Supplier: <strong>{{ $nota->supplier?->name ?? '—' }}</strong>
                &nbsp;·&nbsp; Pilih produk, isi jumlah, pilih kategori, lalu tambahkan ke keranjang.
            </x-slot>

            @if($details->isEmpty())
                <div class="py-8 text-center text-gray-500 dark:text-gray-400">
                    <p class="text-sm">Tidak ada produk dengan sisa stok pada nota ini.</p>
                </div>
            @else
                <div class="relative overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                                <th class="px-3 py-3 text-left">Produk</th>
                                <th class="px-3 py-3 text-center">Sisa Stok</th>
                                <th class="px-3 py-3 text-right">Harga Beli</th>
                                <th class="px-3 py-3 text-center" style="min-width:100px;">Jumlah Keluar</th>
                                <th class="px-3 py-3 text-left" style="min-width:140px;">Kategori</th>
                                <th class="px-3 py-3 text-left" style="min-width:120px;">Keterangan</th>
                                <th class="px-3 py-3 text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($details as $sm)
                                @php
                                    $info = $this->getSisaInfo($sm);
                                    $produk = $sm->produk;
                                    $smId = $sm->id;
                                    $ri = $rowInput[$smId] ?? [];
                                    $alreadyInCart = collect($keranjang)->contains('stok_masuk_id', $smId);
                                @endphp
                                <tr class="{{ $alreadyInCart ? 'bg-green-50 dark:bg-green-900/10' : 'bg-white dark:bg-gray-900' }} hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                                    <td class="px-3 py-3 align-top">
                                        <div class="font-semibold text-gray-900 dark:text-gray-100 text-xs">{{ $produk?->nama_produk ?? '—' }}</div>
                                        @if($produk?->kode_produk)
                                            <div class="text-xs text-gray-400 mt-0.5">{{ $produk->kode_produk }}</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-center align-top">
                                        <span class="font-bold text-gray-900 dark:text-gray-100 text-xs">{{ $info['display'] }}</span>
                                    </td>
                                    <td class="px-3 py-3 text-right align-top text-gray-600 dark:text-gray-400 font-mono text-xs">
                                        Rp {{ number_format($sm->harga_beli ?? 0, 0, ',', '.') }}
                                    </td>
                                    <td class="px-3 py-3 align-top">
                                        @if($info['has_konversi'])
                                            <div class="flex flex-col gap-1">
                                                <div class="flex items-center rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 focus-within:ring-2 focus-within:ring-primary-500 overflow-hidden">
                                                    <input type="number" wire:model.live="rowInput.{{ $smId }}.jumlah_paket"
                                                        wire:change="clampJumlah({{ $smId }}, 'jumlah_paket')"
                                                        min="0" placeholder="0"
                                                        class="w-full text-center text-sm border-0 bg-transparent px-2 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-0 focus:outline-none" />
                                                    <span class="flex-shrink-0 px-2 py-1.5 text-xs font-medium text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-700 border-l border-gray-300 dark:border-gray-600">{{ $info['satuan_paket_label'] }}</span>
                                                </div>
                                                <div class="flex items-center rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 focus-within:ring-2 focus-within:ring-primary-500 overflow-hidden">
                                                    <input type="number" wire:model.live="rowInput.{{ $smId }}.jumlah_eceran"
                                                        wire:change="clampJumlah({{ $smId }}, 'jumlah_eceran')"
                                                        min="0" placeholder="0"
                                                        class="w-full text-center text-sm border-0 bg-transparent px-2 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-0 focus:outline-none" />
                                                    <span class="flex-shrink-0 px-2 py-1.5 text-xs font-medium text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-700 border-l border-gray-300 dark:border-gray-600">{{ $info['satuan_label'] }}</span>
                                                </div>
                                                <span class="text-[10px] text-gray-400 dark:text-gray-500">maks {{ $info['display'] }}</span>
                                            </div>
                                        @else
                                            <div class="flex items-center rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 focus-within:ring-2 focus-within:ring-primary-500 overflow-hidden">
                                                <input type="number" wire:model.live="rowInput.{{ $smId }}.jumlah"
                                                    wire:change="clampJumlah({{ $smId }}, 'jumlah')"
                                                    min="1" max="{{ $info['max_qty'] }}" placeholder="max {{ $info['max_qty'] }}"
                                                    class="w-full text-center text-sm border-0 bg-transparent px-2 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-0 focus:outline-none" />

                                                <span class="flex-shrink-0 px-2 py-1.5 text-xs font-medium text-gray-500 dark:text-gray-400 bg-gray-50 dark:bg-gray-700 border-r border-gray-300 dark:border-gray-600">{{ $info['satuan_label'] }}</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 align-top">
                                        <select wire:model.live="rowInput.{{ $smId }}.kategori_keluar"
                                            class="w-full text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-2 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-primary-500">
                                            <option value="">— Pilih —</option>
                                            @foreach(\App\Models\StokKeluar::KATEGORI_OPTIONS as $val => $label)
                                                <option value="{{ $val }}">{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-3 py-3 align-top">
                                        <textarea
                                            wire:model.live.debounce.500ms="rowInput.{{ $smId }}.keterangan"
                                            placeholder="Opsional"
                                            rows="6"
                                            class="w-full text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-2 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-primary-500"
                                        ></textarea>
                                    </td>
                                    <td class="px-3 py-3 text-center align-top">
                                        <button wire:click="addToKeranjang({{ $smId }})"
                                            class="p-2 rounded-lg {{ $alreadyInCart ? 'text-green-600 hover:bg-green-50' : 'text-primary-600 hover:bg-primary-50' }} dark:hover:bg-primary-900/30 transition-colors"
                                            title="{{ $alreadyInCart ? 'Perbarui di keranjang' : 'Tambah ke keranjang' }}">
                                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                @if($alreadyInCart)
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                                                @else
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/>
                                                @endif
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endif

    {{-- ── SECTION 3: Keranjang Stok Keluar ── --}}
    <x-filament::section class="mt-4">
        <x-slot name="heading">🛒 Keranjang Stok Keluar</x-slot>
        <x-slot name="description">
            Semua produk yang akan dikeluarkan dari stok.
        </x-slot>

        @if(empty($keranjang))
            <div class="py-8 text-center text-gray-500 dark:text-gray-400">
                <div class="text-4xl mb-3">🛒</div>
                <p class="text-sm font-medium">Keranjang masih kosong</p>
                <p class="text-xs mt-1">Pilih nota dan tambahkan produk dari detail di atas.</p>
            </div>
        @else
            <div x-data="{ deleteIndex: null, deleteName: '' }">
                <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                                <th class="px-3 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">#</th>
                                <th class="px-3 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Produk</th>
                                <th class="px-3 py-3 text-center text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Jumlah</th>
                                <th class="px-3 py-3 text-right text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Harga Beli</th>
                                <th class="px-3 py-3 text-right text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Subtotal</th>
                                <th class="px-3 py-3 text-center text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Kategori</th>
                                <th class="px-3 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Keterangan</th>
                                <th class="px-3 py-3 text-center text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($keranjang as $idx => $item)
                                @php $colors = \App\Models\StokKeluar::KATEGORI_COLORS[$item['kategori_keluar']] ?? ['#f3f4f6', '#374151']; @endphp
                                <tr class="bg-white dark:bg-gray-900 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                                    <td class="px-3 py-3 text-gray-500 dark:text-gray-400 font-mono text-xs">{{ $idx + 1 }}</td>
                                    <td class="px-3 py-3">
                                        <div class="font-semibold text-gray-900 dark:text-gray-100 text-xs">{{ $item['produk_label'] }}</div>
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <span class="font-bold text-gray-900 dark:text-gray-100">{{ $item['jumlah_display'] ?? (number_format($item['jumlah']) . ' ' . $item['satuan_label']) }}</span>
                                    </td>
                                    <td class="px-3 py-3 text-right text-gray-700 dark:text-gray-300 font-mono text-xs">Rp {{ number_format($item['harga_beli'] ?? 0, 0, ',', '.') }}</td>
                                    <td class="px-3 py-3 text-right font-semibold text-gray-900 dark:text-gray-100 font-mono text-xs">Rp {{ number_format(($item['harga_beli'] ?? 0) * ($item['jumlah'] ?? 0), 0, ',', '.') }}</td>
                                    <td class="px-3 py-3 text-center">
                                        <span style="display:inline-block; padding:2px 8px; border-radius:9999px; font-size:11px; font-weight:600; background-color:{{ $colors[0] }}; color:{{ $colors[1] }};">{{ $item['kategori_keluar'] }}</span>
                                    </td>
                                    <td class="px-3 py-3 text-gray-500 dark:text-gray-400 text-xs max-w-xs truncate" title="{{ $item['keterangan'] }}">{{ $item['keterangan'] ?: '—' }}</td>
                                    <td class="px-3 py-3 text-center">
                                        <button type="button"
                                            x-on:click="deleteIndex = {{ $idx }}; deleteName = {{ json_encode($item['produk_label']) }}; $dispatch('open-modal', { id: 'confirmDeleteKeluar' })"
                                            class="p-1.5 rounded-lg text-red-500 hover:bg-red-50 dark:hover:bg-red-900/30 transition-colors" title="Hapus">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr class="bg-gray-50 dark:bg-gray-800 border-t-2 border-gray-300 dark:border-gray-600">
                                <td colspan="3" class="px-3 py-3 text-sm font-semibold text-gray-700 dark:text-gray-300">Total ({{ count($keranjang) }} item, {{ $this->totalQtyKeranjang }} unit)</td>
                                <td></td>
                                <td class="px-3 py-3 text-right text-base font-bold text-gray-900 dark:text-gray-100 font-mono">{{ $this->totalKeranjang }}</td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Simpan Button --}}
                <div class="flex items-center justify-end mt-6">
                    <x-filament::button wire:click="saveAll" wire:loading.attr="disabled" color="danger" size="lg" icon="heroicon-o-check">
                        <span wire:loading.remove wire:target="saveAll">Simpan Stok Keluar ({{ count($keranjang) }} item)</span>
                        <span wire:loading wire:target="saveAll">Menyimpan...</span>
                    </x-filament::button>
                </div>

                {{-- Confirm Delete Modal --}}
                <x-filament::modal id="confirmDeleteKeluar" width="md" alignment="center">
                    <x-slot name="heading">Hapus Item dari Keranjang</x-slot>
                    <p class="text-sm text-gray-500 dark:text-gray-400">Apakah Anda yakin ingin menghapus <strong x-text="deleteName"></strong> dari keranjang?</p>
                    <x-slot name="footer">
                        <div class="flex justify-end gap-3 w-full">
                            <x-filament::button color="gray" outlined x-on:click="$dispatch('close-modal', { id: 'confirmDeleteKeluar' })">Batal</x-filament::button>
                            <x-filament::button color="danger" x-on:click="$wire.removeKeranjangItem(deleteIndex); $dispatch('close-modal', { id: 'confirmDeleteKeluar' })">Ya, Hapus</x-filament::button>
                        </div>
                    </x-slot>
                </x-filament::modal>
            </div>
        @endif
    </x-filament::section>

    {{-- Notification Toast --}}
    <div id="stok-keluar-create-notif"
        class="fixed inset-0 z-[9999] flex items-center justify-center transition-all duration-300 ease-out pointer-events-none"
        style="opacity: 0;">
        <div class="absolute inset-0 bg-black/10 backdrop-blur-[2px]"></div>
        <div id="notif-create-inner"
            class="relative flex items-center gap-4 px-6 py-4 rounded-2xl border"
            style="min-width:280px; background:#fff; border-color:#e5e7eb; box-shadow:0 20px 40px -12px rgba(0,0,0,0.12), 0 0 0 1px rgba(0,0,0,0.04); transition:all 0.3s ease;">
            <div id="notif-create-spinner" class="flex-shrink-0">
                <div style="width:24px; height:24px; border:3px solid #e0e7ff; border-top-color:#4f46e5; border-radius:50%; animation:mk-notif-spin 0.7s linear infinite;"></div>
            </div>
            <div id="notif-create-check" class="hidden flex-shrink-0">
                <div style="width:24px; height:24px; border-radius:50%; background:#dcfce7; display:flex; align-items:center; justify-content:center;">
                    <svg style="width:14px; height:14px;" fill="none" stroke="#16a34a" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
            </div>
            <span id="notif-create-text" class="text-sm font-semibold" style="color:#1f2937; letter-spacing:-0.01em;">Sedang mengambil data...</span>
        </div>
    </div>

    <style>
        @keyframes mk-notif-spin { to { transform: rotate(360deg); } }
    </style>

    <script>
        (function() {
            const notif     = document.getElementById('stok-keluar-create-notif');
            const notifText = document.getElementById('notif-create-text');
            const spinner   = document.getElementById('notif-create-spinner');
            const check     = document.getElementById('notif-create-check');
            const inner     = document.getElementById('notif-create-inner');
            let observer    = null;

            function showNotif() {
                spinner.classList.remove('hidden');
                check.classList.add('hidden');
                notifText.textContent = 'Sedang mengambil data...';
                notifText.style.color = '#1f2937';
                inner.style.borderColor = '#e5e7eb';
                inner.style.background = '#fff';
                inner.style.transform = 'scale(1)';
                notif.style.opacity = '1';
            }
            function showSuccess() {
                spinner.classList.add('hidden');
                check.classList.remove('hidden');
                notifText.textContent = 'Data berhasil dimuat';
                notifText.style.color = '#15803d';
                inner.style.borderColor = '#bbf7d0';
                inner.style.background = '#f0fdf4';
                inner.style.transform = 'scale(1.02)';
                setTimeout(() => { inner.style.transform = 'scale(1)'; }, 200);
                setTimeout(hideNotif, 1800);
            }
            function hideNotif() { notif.style.opacity = '0'; }

            function findDetailSection() {
                return document.getElementById('detail-keluar-section')
                    || document.getElementById('detail-keluar-tanpa-nota-section');
            }

            /* Watch for detail section to appear in DOM — component-specific,
               not affected by other Livewire components' commits. */
            function watchForDetail() {
                if (observer) observer.disconnect();

                // Already present? (edge case) — finish immediately
                const existing = findDetailSection();
                if (existing) {
                    showSuccess();
                    existing.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    return;
                }

                observer = new MutationObserver(() => {
                    const el = findDetailSection();
                    if (el) {
                        observer.disconnect();
                        observer = null;
                        setTimeout(() => {
                            showSuccess();
                            el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                        }, 150);
                    }
                });
                observer.observe(document.body, { childList: true, subtree: true });
            }

            document.addEventListener('livewire:init', () => {
                Livewire.on('scroll-to-detail-keluar', () => {
                    showNotif();
                    watchForDetail();
                });
            });
        })();
    </script>

</x-filament-panels::page>
