<x-filament-panels::page>

    {{-- ── SECTION 1: Tabel Grup Stok Keluar ── --}}
    <x-filament::section class="mt-4">
        <x-slot name="heading">📋 Daftar Stok Keluar</x-slot>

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
                <label class="text-xs font-medium text-gray-600 dark:text-gray-400">Kategori</label>
                <select wire:model.live="filterKategori"
                    class="text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-primary-500">
                    <option value="">Semua Kategori</option>
                    @foreach($this->kategoriOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @if($filterDari || $filterSampai || $filterKategori)
                <button wire:click="resetFilter"
                    class="self-end text-xs text-red-500 hover:text-red-700 flex items-center gap-1 pb-2">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                    Reset Filter
                </button>
            @endif
        </div>

        {{-- Tabel Grup --}}
        <div class="relative overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
            <table class="w-full text-sm">
                <thead>
                    <tr class="bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                        <th class="px-4 py-3 text-left">Tanggal</th>
                        <th class="px-4 py-3 text-left">Kategori</th>
                        <th class="px-4 py-3 text-center">Jumlah Item</th>
                        <th class="px-4 py-3 text-left">Total Qty</th>
                        <th class="px-4 py-3 text-right">Total Kerugian</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($this->groups as $group)
                        @php
                            $groupKey = \App\Filament\Resources\StokKeluarResource\Pages\ListStokKeluars::makeGroupKey(
                                $group->tanggal_keluar,
                                $group->kategori_keluar
                            );
                            $isSelected = $selectedGroupKey === $groupKey;
                            $colors = \App\Models\StokKeluar::KATEGORI_COLORS[$group->kategori_keluar] ?? ['#f3f4f6', '#374151'];
                        @endphp
                        <tr
                            wire:click="selectGroup('{{ $groupKey }}')"
                            style="
                                cursor: pointer;
                                transition: background-color 0.2s ease, border 0.2s ease;
                                @if($isSelected)
                                    background-color: #eff6ff;
                                    box-shadow: inset 0 0 0 1px #93c5fd;
                                @else
                                    background-color: #ffffff;
                                @endif
                            "
                            onmouseover="@if(!$isSelected) this.style.backgroundColor='#f9fafb'; @endif"
                            onmouseout="@if(!$isSelected) this.style.backgroundColor='#ffffff'; @endif"
                        >
                            <td class="px-4 py-4">
                                <div class="font-semibold text-gray-900 dark:text-gray-100 text-xs">
                                    {{ \Carbon\Carbon::parse($group->tanggal_keluar)->format('d M Y') }}
                                </div>
                            </td>
                            <td class="px-4 py-4">
                                <span style="
                                    display: inline-block;
                                    padding: 2px 10px;
                                    border-radius: 9999px;
                                    font-size: 11px;
                                    font-weight: 600;
                                    background-color: {{ $colors[0] }};
                                    color: {{ $colors[1] }};
                                ">
                                    {{ $group->kategori_keluar ?? 'Tanpa Kategori' }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-center">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-300 text-xs font-bold">
                                    {{ $group->item_count }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-left text-gray-600 dark:text-gray-400 text-xs font-semibold max-w-xs truncate" title="{{ $this->getGroupQtyBreakdown($group) }}">
                                {{ $this->getGroupQtyBreakdown($group) }}
                            </td>
                            <td class="px-4 py-4 text-right text-gray-900 dark:text-gray-100 font-mono text-xs font-semibold">
                                Rp {{ number_format($group->total_kerugian ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-4 text-center" wire:click.stop>
                                <button wire:click="selectGroup('{{ $groupKey }}')"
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
                                <p class="text-sm">Belum ada data stok keluar</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Pagination --}}
        @php
            $groups = $this->groups;
        @endphp
        <div style="
            margin-top: 20px;
            padding-top: 14px;
            border-top: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 20px;
            flex-wrap: wrap;
        ">
            {{-- LEFT SIDE --}}
            <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
                {{-- PER PAGE --}}
                <div style="display: flex; align-items: center; gap: 10px; font-size: 13px; color: #4b5563;">
                    <span>Per halaman:</span>
                    <select wire:model.live="groupPerPage"
                        style="height: 36px; min-width: 68px; padding: 0 12px; border-radius: 10px; border: 1px solid #d1d5db; background-color: #ffffff; color: #111827; font-size: 13px; font-weight: 500; cursor: pointer; outline: none; transition: all 0.2s ease;"
                        onfocus="this.style.borderColor='#018390'; this.style.boxShadow='0 0 0 3px rgba(1,131,144,0.15)';"
                        onblur="this.style.borderColor='#d1d5db'; this.style.boxShadow='none';">
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                </div>
                {{-- INFO --}}
                <div style="font-size: 13px; color: #6b7280; line-height: 1.5;">
                    Menampilkan <span style="font-weight: 600; color: #111827;">{{ $groups->firstItem() ?? 0 }}</span>
                    - <span style="font-weight: 600; color: #111827;">{{ $groups->lastItem() ?? 0 }}</span>
                    dari <span style="font-weight: 600; color: #111827;">{{ $groups->total() }}</span> data
                </div>
            </div>

            {{-- RIGHT SIDE --}}
            @if ($groups->hasPages())
                <div style="display: flex; align-items: center; gap: 8px; user-select: none;">
                    @if ($groups->onFirstPage())
                        <button disabled style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; border: 1px solid #e5e7eb; background-color: #f9fafb; color: #9ca3af; cursor: not-allowed;">‹</button>
                    @else
                        <button wire:click="previousPage('group_page')" style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; border: 1px solid #e5e7eb; background-color: #ffffff; color: #374151; cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.backgroundColor='#f3f4f6'; this.style.borderColor='#d1d5db';" onmouseout="this.style.backgroundColor='#ffffff'; this.style.borderColor='#e5e7eb';">‹</button>
                    @endif

                    @php
                        $currentPage = $groups->currentPage();
                        $lastPage = $groups->lastPage();
                        $start = max(1, $currentPage - 2);
                        $end = min($lastPage, $currentPage + 2);
                    @endphp
                    @for ($page = $start; $page <= $end; $page++)
                        @if ($page == $currentPage)
                            <button disabled style="display: inline-flex; align-items: center; justify-content: center; min-width: 36px; height: 36px; padding: 0 10px; border-radius: 10px; border: 1px solid #018390; background-color: #018390; color: #ffffff; font-size: 13px; font-weight: 600;">{{ $page }}</button>
                        @else
                            <button wire:click="gotoPage({{ $page }}, 'group_page')" style="display: inline-flex; align-items: center; justify-content: center; min-width: 36px; height: 36px; padding: 0 10px; border-radius: 10px; border: 1px solid #e5e7eb; background-color: #ffffff; color: #374151; font-size: 13px; font-weight: 500; cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.backgroundColor='#f3f4f6'; this.style.borderColor='#d1d5db';" onmouseout="this.style.backgroundColor='#ffffff'; this.style.borderColor='#e5e7eb';">{{ $page }}</button>
                        @endif
                    @endfor

                    @if ($groups->hasMorePages())
                        <button wire:click="nextPage('group_page')" style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; border: 1px solid #e5e7eb; background-color: #ffffff; color: #374151; cursor: pointer; transition: all 0.2s ease;" onmouseover="this.style.backgroundColor='#f3f4f6'; this.style.borderColor='#d1d5db';" onmouseout="this.style.backgroundColor='#ffffff'; this.style.borderColor='#e5e7eb';">›</button>
                    @else
                        <button disabled style="display: inline-flex; align-items: center; justify-content: center; width: 36px; height: 36px; border-radius: 10px; border: 1px solid #e5e7eb; background-color: #f9fafb; color: #9ca3af; cursor: not-allowed;">›</button>
                    @endif
                </div>
            @endif
        </div>
    </x-filament::section>

    {{-- ── SECTION 2: Detail Produk ── --}}
    @if($selectedGroupKey)
        <x-filament::section class="mt-4" id="detail-keluar-section">
            <x-slot name="heading">
                <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                    <span style="font-size: 14px; font-weight: 500; color: #111827;">
                        📦 Detail Produk — {{ $this->selectedGroupLabel }}
                    </span>
                    @php
                        $detailItems = $this->detailItems;
                    @endphp
                    <span style="padding: 3px 10px; border-radius: 9999px; font-size: 12px; font-weight: 600; line-height: 1.2; background-color: #f3f4f6; color: #374151;">
                        {{ $detailItems->count() }} item
                    </span>
                </div>
            </x-slot>

            <x-slot name="description">
                @php
                    [$tglRaw, $katRaw] = explode('|', $selectedGroupKey, 2);
                    $totalQtyDisplay = $this->formatQtyBreakdown($detailItems);
                    $totalLoss = $detailItems->sum(fn($d) => $d->jumlah * ($d->harga_beli ?? 0));
                @endphp
                Tanggal: <strong>{{ \Carbon\Carbon::parse($tglRaw)->format('d M Y') }}</strong>
                &nbsp;·&nbsp; Total Qty: <strong>{{ $totalQtyDisplay }}</strong>
                &nbsp;·&nbsp; Total Kerugian: <strong>Rp {{ number_format($totalLoss, 0, ',', '.') }}</strong>
            </x-slot>

            {{-- Search bar --}}
            <div class="mb-5" style="margin-bottom: 20px;">
                <input type="text" wire:model.live.debounce.300ms="searchDetail"
                    placeholder="Cari produk (nama / kode)..."
                    class="w-full text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-2 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-primary-500" />
            </div>

            {{-- Tabel Detail --}}
            <div class="relative overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">
                            <th class="px-4 py-3 text-left">No</th>
                            <th class="px-4 py-3 text-left">Kode Produk</th>
                            <th class="px-4 py-3 text-left">Nama Produk</th>
                            <th class="px-4 py-3 text-left">Supplier</th>
                            <th class="px-4 py-3 text-center">Jumlah</th>
                            <th class="px-4 py-3 text-right">Harga Beli @item</th>
                            <th class="px-4 py-3 text-right">Total Kerugian</th>
                            <th class="px-4 py-3 text-left">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                        @forelse($detailItems as $idx => $item)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-3 text-gray-500 text-xs">{{ $idx + 1 }}</td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-xs font-mono">
                                    {{ $item->produk?->kode_produk ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-gray-900 dark:text-gray-100 text-xs font-medium">
                                    {{ $item->produk?->nama_produk ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-gray-600 dark:text-gray-400 text-xs">
                                    {{ $item->produk?->supplier?->name ?? '—' }}
                                </td>
                                <td class="px-4 py-3 text-center text-gray-900 dark:text-gray-100 text-xs font-bold">
                                    {{ $this->getJumlahDisplay($item) }}
                                </td>
                                <td class="px-4 py-3 text-right text-gray-600 dark:text-gray-400 font-mono text-xs">
                                    Rp {{ number_format($item->harga_beli ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right text-red-600 dark:text-red-400 font-mono text-xs font-semibold">
                                    Rp {{ number_format(($item->jumlah ?? 0) * ($item->harga_beli ?? 0), 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-gray-500 dark:text-gray-400 text-xs max-w-xs truncate" title="{{ $item->keterangan }}">
                                    {{ $item->keterangan ?: '—' }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-10 text-center text-gray-400 dark:text-gray-500">
                                    <div class="flex items-center justify-center gap-3">
                                        <svg class="h-8 w-8 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>
                                        </svg>
                                        <span class="text-sm" style="font-size: 13px;">Tidak ada data produk</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </x-filament::section>
    @endif

    {{-- Notification Toast --}}
    <div id="stok-keluar-loading-notif"
        class="fixed inset-0 z-[9999] flex items-center justify-center transition-all duration-300 ease-out pointer-events-none"
        style="opacity: 0;">
        <div class="absolute inset-0 bg-black/10 backdrop-blur-[2px]"></div>
        <div id="notif-keluar-inner"
            class="relative flex items-center gap-4 px-6 py-4 rounded-2xl border"
            style="min-width: 280px; background: #fff; border-color: #e5e7eb; box-shadow: 0 20px 40px -12px rgba(0,0,0,0.12), 0 0 0 1px rgba(0,0,0,0.04); transition: all 0.3s ease;">
            <div id="notif-keluar-spinner" class="flex-shrink-0">
                <div style="width: 24px; height: 24px; border: 3px solid #e0e7ff; border-top-color: #4f46e5; border-radius: 50%; animation: mk-notif-spin 0.7s linear infinite;"></div>
            </div>
            <div id="notif-keluar-check" class="hidden flex-shrink-0">
                <div style="width: 24px; height: 24px; border-radius: 50%; background: #dcfce7; display: flex; align-items: center; justify-content: center;">
                    <svg style="width: 14px; height: 14px;" fill="none" stroke="#16a34a" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
            </div>
            <span id="notif-keluar-text" class="text-sm font-semibold" style="color: #1f2937; letter-spacing: -0.01em;">Sedang mengambil data...</span>
        </div>
    </div>

    <style>
        @keyframes mk-notif-spin {
            to { transform: rotate(360deg); }
        }
    </style>

    <script>
        (function() {
            const notif     = document.getElementById('stok-keluar-loading-notif');
            const notifText = document.getElementById('notif-keluar-text');
            const spinner   = document.getElementById('notif-keluar-spinner');
            const check     = document.getElementById('notif-keluar-check');
            const inner     = document.getElementById('notif-keluar-inner');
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

            function hideNotif() {
                notif.style.opacity = '0';
            }

            function watchForDetail() {
                if (observer) observer.disconnect();

                if (document.getElementById('detail-keluar-section')) {
                    showSuccess();
                    document.getElementById('detail-keluar-section')
                        .scrollIntoView({ behavior: 'smooth', block: 'start' });
                    return;
                }

                observer = new MutationObserver(() => {
                    const el = document.getElementById('detail-keluar-section');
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
