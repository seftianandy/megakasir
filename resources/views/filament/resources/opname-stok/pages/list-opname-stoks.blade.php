<x-filament-panels::page>

    {{-- ── SECTION 1: Tabel Sesi Opname ── --}}
    <x-filament::section class="mt-4">
        <x-slot name="heading">📋 Daftar Sesi Opname</x-slot>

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
            @if($filterDari || $filterSampai)
                <button wire:click="resetFilter"
                    class="self-end text-xs text-red-500 hover:text-red-700 flex items-center gap-1 pb-2">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Reset Filter
                </button>
            @endif
        </div>

        {{-- Tabel Opname --}}
        <div class="relative overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                        <th class="px-4 py-3 text-left">Nomor Opname</th>
                        <th class="px-4 py-3 text-left">Tanggal</th>
                        <th class="px-4 py-3 text-left">Deskripsi</th>
                        <th class="px-4 py-3 text-center">Jml Produk</th>
                        <th class="px-4 py-3 text-center">Kelebihan / Kekurangan</th>
                        <th class="px-4 py-3 text-left">Dibuat Oleh</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($this->opnames as $opname)
                        @php $isSelected = $selectedOpnameId === $opname->id; @endphp
                        <tr
                            wire:click="selectOpname({{ $opname->id }})"
                            wire:loading.class="opacity-50"
                            wire:target="selectOpname"
                            style="cursor:pointer; transition: background-color 0.2s ease;
                                @if($isSelected) background-color:#eff6ff; box-shadow:inset 0 0 0 1px #93c5fd; @else background-color:#ffffff; @endif"
                            onmouseover="@if(!$isSelected) this.style.backgroundColor='#f9fafb'; @endif"
                            onmouseout="@if(!$isSelected) this.style.backgroundColor='#ffffff'; @endif"
                        >
                            <td class="px-4 py-4 font-semibold text-gray-900 dark:text-gray-100 font-mono text-xs">{{ $opname->nomor_opname }}</td>
                            <td class="px-4 py-4 text-gray-600 dark:text-gray-400 text-xs">{{ \Carbon\Carbon::parse($opname->tanggal_opname)->format('d M Y') }}</td>
                            <td class="px-4 py-4 text-gray-600 dark:text-gray-400 text-xs max-w-xs truncate" title="{{ $opname->deskripsi }}">{{ $opname->deskripsi ?: '—' }}</td>
                            <td class="px-4 py-4 text-center">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-300 text-xs font-bold">{{ $opname->jumlah_produk }}</span>
                            </td>
                            <td class="px-4 py-4 text-center text-xs">
                                <span class="text-green-600 dark:text-green-400 font-semibold">+{{ $opname->jumlah_kelebihan }}</span>
                                &nbsp;/&nbsp;
                                <span class="text-red-600 dark:text-red-400 font-semibold">-{{ $opname->jumlah_kekurangan }}</span>
                            </td>
                            <td class="px-4 py-4 text-gray-600 dark:text-gray-400 text-xs">{{ $opname->user?->name ?? '—' }}</td>
                            <td class="px-4 py-4 text-center" wire:click.stop>
                                <button wire:click="selectOpname({{ $opname->id }})"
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
                            <td colspan="7" class="px-4 py-10 text-center text-gray-400 dark:text-gray-500">
                                <div class="text-3xl mb-2">📋</div>
                                <p class="text-sm">Belum ada sesi opname</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @php $opnames = $this->opnames; @endphp
        <div style="margin-top:20px; padding-top:14px; border-top:1px solid #e5e7eb; display:flex; align-items:center; justify-content:space-between; gap:20px; flex-wrap:wrap;">
            <div style="font-size:13px; color:#6b7280;">
                Menampilkan <strong>{{ $opnames->firstItem() ?? 0 }}</strong> - <strong>{{ $opnames->lastItem() ?? 0 }}</strong> dari <strong>{{ $opnames->total() }}</strong> sesi opname
            </div>
            @if($opnames->hasPages())
                <div style="display:flex; align-items:center; gap:8px; user-select:none;">
                    @if($opnames->onFirstPage())
                        <button disabled style="width:36px; height:36px; border-radius:10px; border:1px solid #e5e7eb; background:#f9fafb; color:#9ca3af; cursor:not-allowed;">‹</button>
                    @else
                        <button wire:click="previousPage('opname_page')" style="width:36px; height:36px; border-radius:10px; border:1px solid #e5e7eb; background:#fff; color:#374151; cursor:pointer;">‹</button>
                    @endif
                    @php $cp=$opnames->currentPage(); $lp=$opnames->lastPage(); $s=max(1,$cp-2); $e=min($lp,$cp+2); @endphp
                    @for($p=$s; $p<=$e; $p++)
                        @if($p==$cp)
                            <button disabled style="min-width:36px; height:36px; border-radius:10px; border:1px solid #018390; background:#018390; color:#fff; font-size:13px; font-weight:600;">{{ $p }}</button>
                        @else
                            <button wire:click="gotoPage({{ $p }}, 'opname_page')" style="min-width:36px; height:36px; border-radius:10px; border:1px solid #e5e7eb; background:#fff; color:#374151; font-size:13px; cursor:pointer;">{{ $p }}</button>
                        @endif
                    @endfor
                    @if($opnames->hasMorePages())
                        <button wire:click="nextPage('opname_page')" style="width:36px; height:36px; border-radius:10px; border:1px solid #e5e7eb; background:#fff; color:#374151; cursor:pointer;">›</button>
                    @else
                        <button disabled style="width:36px; height:36px; border-radius:10px; border:1px solid #e5e7eb; background:#f9fafb; color:#9ca3af; cursor:not-allowed;">›</button>
                    @endif
                </div>
            @endif
        </div>
    </x-filament::section>

    {{-- ── SECTION 2: Detail Produk ── --}}
    @if($selectedOpnameId && $this->selectedOpname)
        @php $opname = $this->selectedOpname; $details = $this->detailItems; @endphp
        <x-filament::section class="mt-4" id="detail-opname-section">
            <x-slot name="heading">
                <div style="display:flex; align-items:center; gap:12px; flex-wrap:wrap;">
                    <span style="font-size:14px; font-weight:500; color:#111827;">📦 Detail Produk — {{ $opname->nomor_opname }}</span>
                    <span style="padding:3px 10px; border-radius:9999px; font-size:12px; font-weight:600; background:#dcfce7; color:#15803d;">{{ $details->count() }} produk</span>
                </div>
            </x-slot>
            <x-slot name="description">
                Tanggal: <strong>{{ \Carbon\Carbon::parse($opname->tanggal_opname)->format('d M Y') }}</strong>
                &nbsp;·&nbsp; Dibuat oleh: <strong>{{ $opname->user?->name ?? '—' }}</strong>
                @if($opname->deskripsi)
                    &nbsp;·&nbsp; {{ $opname->deskripsi }}
                @endif
            </x-slot>

            @if($details->isEmpty())
                <div class="py-8 text-center text-gray-500 dark:text-gray-400">
                    <p class="text-sm">Tidak ada produk pada sesi opname ini.</p>
                </div>
            @else
                <div class="relative overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                                <th class="px-3 py-3 text-left">No</th>
                                <th class="px-3 py-3 text-left">Kode Produk</th>
                                <th class="px-3 py-3 text-left">Nama Produk</th>
                                <th class="px-3 py-3 text-center">Stok Sistem</th>
                                <th class="px-3 py-3 text-center">Stok Fisik</th>
                                <th class="px-3 py-3 text-center">Selisih</th>
                                <th class="px-3 py-3 text-left">Keterangan</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($details as $idx => $item)
                                @php
                                    $produk = $item->produk;
                                    $selisihColor = $item->selisih > 0 ? 'text-green-600 dark:text-green-400' : ($item->selisih < 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-500');
                                    $selisihPrefix = $item->selisih > 0 ? '+' : '';
                                @endphp
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <td class="px-3 py-3 text-gray-500 text-xs">{{ $idx + 1 }}</td>
                                    <td class="px-3 py-3 text-gray-600 dark:text-gray-400 text-xs font-mono">{{ $produk?->kode_produk ?? '—' }}</td>
                                    <td class="px-3 py-3 text-gray-900 dark:text-gray-100 text-xs font-medium">{{ $produk?->nama_produk ?? '—' }}</td>
                                    <td class="px-3 py-3 text-center text-gray-700 dark:text-gray-300 text-xs">
                                        {{ $produk?->formatJumlahTerkecil((int) $item->stok_sistem) ?? $item->stok_sistem }}
                                    </td>
                                    <td class="px-3 py-3 text-center text-gray-900 dark:text-gray-100 text-xs font-bold">
                                        {{ $produk?->formatJumlahTerkecil((int) $item->stok_fisik) ?? $item->stok_fisik }}
                                    </td>
                                    <td class="px-3 py-3 text-center text-xs font-bold {{ $selisihColor }}">
                                        {{ $selisihPrefix }}{{ $produk?->formatJumlahTerkecil(abs((int) $item->selisih)) ?? abs($item->selisih) }}
                                    </td>
                                    <td class="px-3 py-3 text-gray-500 dark:text-gray-400 text-xs max-w-xs truncate" title="{{ $item->keterangan }}">
                                        {{ $item->keterangan ?: '—' }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </x-filament::section>
    @endif

    <script>
        document.addEventListener('livewire:init', () => {
            Livewire.on('scroll-to-detail-opname', () => {
                setTimeout(() => {
                    document.getElementById('detail-opname-section')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }, 150);
            });
        });
    </script>

</x-filament-panels::page>
