<x-filament-panels::page>

    {{-- ── SECTION 2: Tabel Nota Pembelian ── --}}
    <x-filament::section class="mt-4">
        <x-slot name="heading">📋 Daftar Nota Pembelian</x-slot>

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
                <label class="text-xs font-medium text-gray-600 dark:text-gray-400">Status</label>
                <select wire:model.live="filterStatus"
                    class="text-sm rounded-lg border border-gray-300 dark:border-gray-600 bg-white dark:bg-gray-800 px-3 py-1.5 text-gray-700 dark:text-gray-200 focus:ring-2 focus:ring-primary-500">
                    <option value="">Semua Status</option>
                    <option value="order">Order</option>
                    <option value="proses">Proses</option>
                    <option value="selesai">Selesai</option>
                </select>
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
            @if($filterDari || $filterSampai || $filterStatus || $filterSupplier)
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
                        <th class="px-4 py-3 text-left">Tanggal Order</th>
                        <th class="px-4 py-3 text-left">Keterangan</th>
                        <th class="px-4 py-3 text-right">Total Nilai</th>
                        <th class="px-4 py-3 text-center" style="min-width:260px;">Status Progress</th>
                        <th class="px-4 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                    @forelse($this->notas as $nota)
                        @php $isSelected = $selectedNotaId === $nota->id; @endphp
                        <tr
                            wire:click="selectNota({{ $nota->id }})"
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
                            onmouseover="
                                @if(!$isSelected)
                                    this.style.backgroundColor='#f9fafb';
                                @endif
                            "
                            onmouseout="
                                @if(!$isSelected)
                                    this.style.backgroundColor='#ffffff';
                                @endif
                            "
                        >
                            <td class="px-4 py-4">
                                <div class="font-semibold text-gray-900 dark:text-gray-100 font-mono text-xs">
                                    {{ $nota->no_nota }}
                                    @if($nota->is_flash)<span class="ml-1" style="color: #eab308;" title="Flash Mode"> (⚡)</span>@endif
                                </div>
                            </td>
                            <td class="px-4 py-4 text-gray-600 dark:text-gray-400 text-xs">
                                @php
                                    $supplierNames = collect($nota->stokMasuks)
                                        ->map(fn($sm) => $sm->produk?->supplier?->name)
                                        ->filter()
                                        ->unique()
                                        ->values();
                                @endphp
                                @if($supplierNames->isNotEmpty())
                                    {{ $supplierNames->implode(', ') }}
                                @else
                                    {{ $nota->supplier?->name ?? '—' }}
                                @endif
                            </td>
                            <td class="px-4 py-4 text-center">
                                <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-primary-100 dark:bg-primary-900/30 text-primary-700 dark:text-primary-300 text-xs font-bold">
                                    {{ $nota->stok_masuks_count }}
                                </span>
                            </td>
                            <td class="px-4 py-4 text-gray-600 dark:text-gray-400 text-xs">
                                {{ $nota->tanggal_order
                                    ? \Carbon\Carbon::parse($nota->tanggal_order)->format('d M Y')
                                    : \Carbon\Carbon::parse($nota->tanggal_nota)->format('d M Y') }}
                            </td>
                            <td class="px-4 py-4 text-gray-500 dark:text-gray-400 text-xs max-w-xs truncate" title="{{ $nota->keterangan }}">
                                {{ $nota->keterangan ?: '—' }}
                            </td>
                            <td class="px-4 py-4 text-right text-gray-900 dark:text-gray-100 font-mono text-xs font-semibold">
                                Rp {{ number_format($nota->total_nilai ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="px-4 py-4" wire:click.stop>
                                {!! $this->buildProgressBar($nota) !!}
                            </td>
                            <td class="px-4 py-4 text-center" wire:click.stop>
                                <div class="flex items-center justify-center gap-1.5">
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
                                    @if($nota->status === 'order')
                                        <button wire:click="mulaiProses({{ $nota->id }})"
                                            class="p-1.5 rounded-lg text-blue-600 hover:bg-blue-50 dark:hover:bg-blue-900/30 transition-colors" title="Tandai Proses">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0zM13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1"/>
                                            </svg>
                                        </button>
                                    @endif
                                    <a href="{{ \App\Filament\Resources\NotaPembelianResource::getUrl('view', ['record' => $nota->id]) }}"
                                        class="p-1.5 rounded-lg text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-800 transition-colors" title="Buka halaman nota">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>
                                        </svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="px-4 py-10 text-center text-gray-400 dark:text-gray-500">
                                <div class="text-3xl mb-2">📋</div>
                                <p class="text-sm">Belum ada nota pembelian</p>
                            </td>
                        </tr>
                    @endforelse

                    {{-- Baris tambahan: Data Tanpa Nota (data lama) --}}
                    @if($this->jumlahTanpaNota > 0 && !$filterStatus && !$filterSupplier)
                        @php $isTanpaNota = $showTanpaNota; @endphp
                        <tr
    wire:click="toggleTanpaNota"
    style="
        cursor: pointer;
        transition: background-color 0.2s ease, box-shadow 0.2s ease;

        @if($isTanpaNota)
            background-color: #fffbeb;
            box-shadow: inset 0 0 0 1px #fcd34d;
        @else
            background-color: rgba(255, 251, 235, 0.4);
        @endif
    "
    onmouseover="
        @if(!$isTanpaNota)
            this.style.backgroundColor='#fffbeb';
        @endif
    "
    onmouseout="
        @if(!$isTanpaNota)
            this.style.backgroundColor='rgba(255, 251, 235, 0.4)';
        @endif
    "
>

    <td style="padding: 16px;">
        <div style="
            font-weight: 600;
            color: #b45309;
            font-size: 12px;
        ">
            — Tanpa Nota
        </div>

        <div style="
            font-size: 12px;
            color: #9ca3af;
            margin-top: 2px;
        ">
            Data stok lama sebelum fitur nota
        </div>
    </td>

    <td style="
        padding: 16px;
        color: #9ca3af;
        font-size: 12px;
    ">
        —
    </td>

    <td style="
        padding: 16px;
        text-align: center;
    ">
        <span style="
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 28px;
            height: 28px;
            border-radius: 9999px;
            background-color: #fef3c7;
            color: #b45309;
            font-size: 12px;
            font-weight: 700;
        ">
            {{ $this->jumlahTanpaNota }}
        </span>
    </td>

    <td style="
        padding: 16px;
        color: #9ca3af;
        font-size: 12px;
    ">
        —
    </td>

    <td style="
        padding: 16px;
        color: #9ca3af;
        font-size: 12px;
        font-style: italic;
    ">
        Data lama tanpa nota pembelian
    </td>

    <td style="
        padding: 16px;
        text-align: right;
        color: #9ca3af;
        font-size: 12px;
    ">
        —
    </td>

    <td style="
        padding: 16px;
        text-align: center;
    ">
        <span style="
            font-size: 12px;
            color: #d97706;
            font-style: italic;
        ">
            Data historis
        </span>
    </td>

    <td
        style="
            padding: 16px;
            text-align: center;
        "
        wire:click.stop
    >
        <button
            wire:click="toggleTanpaNota"
            title="{{ $isTanpaNota ? 'Tutup detail' : 'Lihat detail' }}"
            style="
                padding: 6px;
                border-radius: 10px;
                border: none;
                background: transparent;
                color: #d97706;
                cursor: pointer;
                transition: background-color 0.2s ease;
            "
            onmouseover="
                this.style.backgroundColor='#fffbeb';
            "
            onmouseout="
                this.style.backgroundColor='transparent';
            "
        >
            <svg
                style="width: 16px; height: 16px;"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                @if($isTanpaNota)
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                @else
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                @endif
            </svg>
        </button>
    </td>

</tr>
                    @endif
                </tbody>
            </table>
        </div>
        @php
            $notas = $this->notas;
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
            <div style="
                display: flex;
                align-items: center;
                gap: 16px;
                flex-wrap: wrap;
            ">

                {{-- PER PAGE --}}
                <div style="
                    display: flex;
                    align-items: center;
                    gap: 10px;
                    font-size: 13px;
                    color: #4b5563;
                ">
                    <span>Per halaman:</span>

                    <select
                        wire:model.live="notaPerPage"
                        style="
                            height: 36px;
                            min-width: 68px;
                            padding: 0 12px;
                            border-radius: 10px;
                            border: 1px solid #d1d5db;
                            background-color: #ffffff;
                            color: #111827;
                            font-size: 13px;
                            font-weight: 500;
                            cursor: pointer;
                            outline: none;
                            transition: all 0.2s ease;
                        "
                        onfocus="
                            this.style.borderColor='#018390';
                            this.style.boxShadow='0 0 0 3px rgba(1,131,144,0.15)';
                        "
                        onblur="
                            this.style.borderColor='#d1d5db';
                            this.style.boxShadow='none';
                        "
                    >
                        <option value="10">10</option>
                        <option value="15">15</option>
                        <option value="25">25</option>
                        <option value="50">50</option>
                    </select>
                </div>

                {{-- INFO --}}
                <div style="
                    font-size: 13px;
                    color: #6b7280;
                    line-height: 1.5;
                ">
                    Menampilkan
                    <span style="font-weight: 600; color: #111827;">
                        {{ $notas->firstItem() ?? 0 }}
                    </span>
                    -
                    <span style="font-weight: 600; color: #111827;">
                        {{ $notas->lastItem() ?? 0 }}
                    </span>
                    dari
                    <span style="font-weight: 600; color: #111827;">
                        {{ $notas->total() }}
                    </span>
                    data
                </div>
            </div>

            {{-- RIGHT SIDE --}}
            @if ($notas->hasPages())
                <div style="
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    user-select: none;
                ">

                    {{-- PREVIOUS --}}
                    @if ($notas->onFirstPage())
                        <button disabled
                            style="
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                width: 36px;
                                height: 36px;
                                border-radius: 10px;
                                border: 1px solid #e5e7eb;
                                background-color: #f9fafb;
                                color: #9ca3af;
                                cursor: not-allowed;
                            ">
                            ‹
                        </button>
                    @else
                        <button
                            wire:click="previousPage('nota_page')"
                            style="
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                width: 36px;
                                height: 36px;
                                border-radius: 10px;
                                border: 1px solid #e5e7eb;
                                background-color: #ffffff;
                                color: #374151;
                                cursor: pointer;
                                transition: all 0.2s ease;
                            "
                            onmouseover="
                                this.style.backgroundColor='#f3f4f6';
                                this.style.borderColor='#d1d5db';
                            "
                            onmouseout="
                                this.style.backgroundColor='#ffffff';
                                this.style.borderColor='#e5e7eb';
                            "
                        >
                            ‹
                        </button>
                    @endif

                    {{-- PAGE NUMBERS --}}
                    @php
                        $currentPage = $notas->currentPage();
                        $lastPage = $notas->lastPage();
                        $start = max(1, $currentPage - 2);
                        $end = min($lastPage, $currentPage + 2);
                    @endphp

                    @for ($page = $start; $page <= $end; $page++)

                        @if ($page == $currentPage)

                            <button disabled
                                style="
                                    display: inline-flex;
                                    align-items: center;
                                    justify-content: center;
                                    min-width: 36px;
                                    height: 36px;
                                    padding: 0 10px;
                                    border-radius: 10px;
                                    border: 1px solid #018390;
                                    background-color: #018390;
                                    color: #ffffff;
                                    font-size: 13px;
                                    font-weight: 600;
                                ">
                                {{ $page }}
                            </button>

                        @else

                            <button
                                wire:click="gotoPage({{ $page }}, 'nota_page')"
                                style="
                                    display: inline-flex;
                                    align-items: center;
                                    justify-content: center;
                                    min-width: 36px;
                                    height: 36px;
                                    padding: 0 10px;
                                    border-radius: 10px;
                                    border: 1px solid #e5e7eb;
                                    background-color: #ffffff;
                                    color: #374151;
                                    font-size: 13px;
                                    font-weight: 500;
                                    cursor: pointer;
                                    transition: all 0.2s ease;
                                "
                                onmouseover="
                                    this.style.backgroundColor='#f3f4f6';
                                    this.style.borderColor='#d1d5db';
                                "
                                onmouseout="
                                    this.style.backgroundColor='#ffffff';
                                    this.style.borderColor='#e5e7eb';
                                "
                            >
                                {{ $page }}
                            </button>

                        @endif

                    @endfor

                    {{-- NEXT --}}
                    @if ($notas->hasMorePages())
                        <button
                            wire:click="nextPage('nota_page')"
                            style="
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                width: 36px;
                                height: 36px;
                                border-radius: 10px;
                                border: 1px solid #e5e7eb;
                                background-color: #ffffff;
                                color: #374151;
                                cursor: pointer;
                                transition: all 0.2s ease;
                            "
                            onmouseover="
                                this.style.backgroundColor='#f3f4f6';
                                this.style.borderColor='#d1d5db';
                            "
                            onmouseout="
                                this.style.backgroundColor='#ffffff';
                                this.style.borderColor='#e5e7eb';
                            "
                        >
                            ›
                        </button>
                    @else
                        <button disabled
                            style="
                                display: inline-flex;
                                align-items: center;
                                justify-content: center;
                                width: 36px;
                                height: 36px;
                                border-radius: 10px;
                                border: 1px solid #e5e7eb;
                                background-color: #f9fafb;
                                color: #9ca3af;
                                cursor: not-allowed;
                            ">
                            ›
                        </button>
                    @endif

                </div>
            @endif

        </div>
    </x-filament::section>

    {{-- ── SECTION 3: Detail (Nota atau Tanpa Nota) ── --}}
    @if(($selectedNotaId && $this->selectedNota) || $showTanpaNota)
        @php $nota = $selectedNotaId ? $this->selectedNota : null; @endphp
        <x-filament::section class="mt-4" id="detail-produk-section">
            <x-slot name="heading">
                <div style="
                    display: flex;
                    align-items: center;
                    gap: 12px;
                    flex-wrap: wrap;
                ">

                    @if($nota)

                        <span style="
                            font-size: 14px;
                            font-weight: 500;
                            color: #111827;
                        ">
                            📦 Detail Produk — Nota {{ $nota->no_nota }}
                        </span>

                        @php
                            $badgeStyle = match($nota->status) {
                                'order' => '
                                    background-color: #fef3c7;
                                    color: #b45309;
                                ',
                                'proses' => '
                                    background-color: #dbeafe;
                                    color: #1d4ed8;
                                ',
                                'selesai' => '
                                    background-color: #dcfce7;
                                    color: #15803d;
                                ',
                                default => '
                                    background-color: #f3f4f6;
                                    color: #374151;
                                ',
                            };

                            $badgeLabel = match($nota->status) {
                                'order' => 'Order',
                                'proses' => 'Proses',
                                'selesai' => 'Selesai',
                                default => $nota->status,
                            };
                        @endphp

                        <span style="
                            padding: 3px 10px;
                            border-radius: 9999px;
                            font-size: 12px;
                            font-weight: 600;
                            line-height: 1.2;
                            {{ $badgeStyle }}
                        ">
                            {{ $badgeLabel }}
                        </span>

                        @if($nota->is_flash)
                            <span style="
                                padding: 3px 10px;
                                border-radius: 9999px;
                                font-size: 12px;
                                font-weight: 600;
                                line-height: 1.2;
                                background-color: #fef9c3;
                                color: #ca8a04;
                            ">
                                ⚡ Flash
                            </span>
                        @endif

                    @else

                        <span style="
                            font-size: 14px;
                            font-weight: 500;
                            color: #111827;
                        ">
                            📦 Data Stok Masuk — Tanpa Nota
                        </span>

                        <span style="
                            padding: 3px 10px;
                            border-radius: 9999px;
                            font-size: 12px;
                            font-weight: 600;
                            line-height: 1.2;
                            background-color: #fef3c7;
                            color: #b45309;
                        ">
                            {{ $this->jumlahTanpaNota }} item
                        </span>

                    @endif

                </div>
            </x-slot>
            <x-slot name="description">
                @if($nota)
                    @php
                        $detailSupplierNames = collect($nota->stokMasuks)
                            ->map(fn($sm) => $sm->produk?->supplier?->name)
                            ->filter()
                            ->unique()
                            ->values();
                    @endphp
                    Supplier: <strong>{{ $detailSupplierNames->isNotEmpty() ? $detailSupplierNames->implode(', ') : ($nota->supplier?->name ?? '—') }}</strong>
                    &nbsp;·&nbsp; Total Nilai: <strong>Rp {{ number_format($nota->total_nilai ?? 0, 0, ',', '.') }}</strong>
                    @if($nota->keterangan) &nbsp;·&nbsp; {{ $nota->keterangan }} @endif
                @else
                    Data stok masuk historis yang diinput sebelum fitur nota pembelian tersedia.
                @endif
            </x-slot>

            {{-- Progress + Log (hanya untuk nota, tidak untuk tanpa nota) --}}
            @if($nota)
            <div class="mb-5 p-4 rounded-xl bg-gray-50 dark:bg-gray-800 border border-gray-200 dark:border-gray-700">
                {!! $this->buildProgressBar($nota) !!}

                @if($nota->logs->isNotEmpty())
                    <div class="pt-3 border-t border-gray-200 dark:border-gray-700" style="margin-top: 1rem;">
                        <p class="text-xs font-semibold text-gray-500 dark:text-gray-400 mb-2 uppercase tracking-wider">Riwayat Status</p>
                        <div class="space-y-1 mb-2">
                            @foreach($nota->logs as $log)
                                <div class="flex items-start gap-2 text-xs text-gray-600 dark:text-gray-400">
                                    <span class="text-gray-400 w-32 shrink-0">{{ \Carbon\Carbon::parse($log->created_at)->format('d M Y H:i') }}</span>
                                    <span>
                                        @if($log->status_dari)
                                            <span class="font-medium">{{ \App\Models\NotaPembelian::labelStatus($log->status_dari) }}</span> →
                                        @endif
                                        <span class="font-semibold text-primary-600 dark:text-primary-400">{{ \App\Models\NotaPembelian::labelStatus($log->status_ke ?? '') }}</span>
                                        @if($log->catatan) — {{ $log->catatan }} @endif
                                        <span class="text-gray-400">· {{ $log->user?->name ?? 'Sistem' }}</span>
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="flex flex-wrap gap-2 mt-4 pt-3 border-t border-gray-200 dark:border-gray-700">
                    @if($nota && $nota->status === 'order')
                        <button
                            wire:click="mulaiProses({{ $nota->id }})"
                            style="
                                display: inline-flex;
                                align-items: center;
                                gap: 6px;
                                padding: 8px 16px;
                                border: none;
                                border-radius: 10px;
                                background-color: #2563eb;
                                color: #ffffff;
                                font-size: 12px;
                                font-weight: 600;
                                cursor: pointer;
                                transition: background-color 0.2s ease;
                            "
                            onmouseover="this.style.backgroundColor='#1d4ed8'"
                            onmouseout="this.style.backgroundColor='#2563eb'"
                        >
                            <x-filament::icon
                                icon="heroicon-m-truck"
                                style="width: 14px; height: 14px;"
                            />

                            <span> Tandai Proses</span>
                        </button>
                    @endif

                    @if($nota && in_array($nota->status, ['order', 'proses']))
                        <a
                            href="{{ \App\Filament\Resources\NotaPembelianResource::getUrl('view', ['record' => $nota->id]) }}"
                            style="
                                display: inline-flex;
                                align-items: center;
                                gap: 6px;
                                padding: 8px 16px;
                                border-radius: 10px;
                                background-color: #16a34a;
                                color: #ffffff;
                                font-size: 12px;
                                font-weight: 600;
                                text-decoration: none;
                                cursor: pointer;
                                transition: background-color 0.2s ease;
                            "
                            onmouseover="this.style.backgroundColor='#15803d'"
                            onmouseout="this.style.backgroundColor='#16a34a'"
                        >
                            <x-filament::icon
                                icon="heroicon-m-check-circle"
                                style="width: 14px; height: 14px;"
                            />

                            <span>Konfirmasi Selesai</span>
                        </a>
                    @endif
                    @if($nota)
                        <a href="{{ \App\Filament\Resources\NotaPembelianResource::getUrl('view', ['record' => $nota->id]) }}"
                            class="inline-flex items-center gap-1.5 px-4 py-2 text-xs font-semibold rounded-lg border border-gray-300 dark:border-gray-600 text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                            Buka Halaman Nota ↗
                        </a>
                    @endif
                    <button wire:click="clearSelectedNota"
                        class="ml-auto inline-flex items-center gap-1.5 px-3 py-2 text-xs text-gray-500 hover:text-gray-700 dark:hover:text-gray-300">
                        ✕ Tutup
                    </button>
                </div>
            </div>
            @endif {{-- end @if($nota) untuk progress bar --}}

            {{-- Tombol tutup untuk mode tanpa nota --}}
            @if(!$nota)
            <div style="
                display: flex;
                justify-content: flex-end;
                margin-bottom: 12px;
            ">
                <button
                    wire:click="clearSelectedNota"
                    style="
                        display: inline-flex;
                        align-items: center;
                        gap: 6px;
                        padding: 8px 14px;
                        border: none;
                        border-radius: 10px;
                        background-color: transparent;
                        color: #6b7280;
                        font-size: 12px;
                        font-weight: 500;
                        cursor: pointer;
                        transition: all 0.2s ease;
                    "
                    onmouseover="
                        this.style.backgroundColor='#f3f4f6';
                        this.style.color='#374151';
                    "
                    onmouseout="
                        this.style.backgroundColor='transparent';
                        this.style.color='#6b7280';
                    "
                >
                    <x-filament::icon
                        icon="heroicon-m-x-mark"
                        style="width: 14px; height: 14px;"
                    />

                    <span>Tutup</span>
                </button>
            </div>
            @endif

            {{-- Widget detail — dikontrol via parameter mount dan event stokDetailNotaChanged --}}
            @livewire(
                \App\Filament\Resources\StokMasukResource\Widgets\StokMasukDetailTable::class,
                ['notaId' => $selectedNotaId, 'tanpaNota' => $showTanpaNota],
                key('stok-detail-table-' . ($selectedNotaId ?? ($showTanpaNota ? 'tanpa-nota' : 'empty')))
            )
        </x-filament::section>
    @endif

    {{-- Notification Toast --}}
    <div id="stok-loading-notif"
        class="fixed inset-0 z-[9999] flex items-center justify-center transition-all duration-300 ease-out pointer-events-none"
        style="opacity: 0;">
        {{-- Backdrop --}}
        <div class="absolute inset-0 bg-black/10 backdrop-blur-[2px]"></div>

        {{-- Card --}}
        <div id="notif-inner"
            class="relative flex items-center gap-4 px-6 py-4 rounded-2xl border"
            style="min-width: 280px; background: #fff; border-color: #e5e7eb; box-shadow: 0 20px 40px -12px rgba(0,0,0,0.12), 0 0 0 1px rgba(0,0,0,0.04); transition: all 0.3s ease;">

            {{-- Spinner --}}
            <div id="notif-spinner" class="flex-shrink-0">
                <div style="width: 24px; height: 24px; border: 3px solid #e0e7ff; border-top-color: #4f46e5; border-radius: 50%; animation: mk-notif-spin 0.7s linear infinite;"></div>
            </div>

            {{-- Checkmark --}}
            <div id="notif-check" class="hidden flex-shrink-0">
                <div style="width: 24px; height: 24px; border-radius: 50%; background: #dcfce7; display: flex; align-items: center; justify-content: center;">
                    <svg style="width: 14px; height: 14px;" fill="none" stroke="#16a34a" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
            </div>

            {{-- Text --}}
            <span id="notif-text" class="text-sm font-semibold" style="color: #1f2937; letter-spacing: -0.01em;">Sedang mengambil data...</span>
        </div>
    </div>

    <style>
        @keyframes mk-notif-spin {
            to { transform: rotate(360deg); }
        }
    </style>

    <script>
        (function() {
            const notif     = document.getElementById('stok-loading-notif');
            const notifText = document.getElementById('notif-text');
            const spinner   = document.getElementById('notif-spinner');
            const check     = document.getElementById('notif-check');
            const inner     = document.getElementById('notif-inner');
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

                if (document.getElementById('detail-produk-section')) {
                    showSuccess();
                    document.getElementById('detail-produk-section')
                        .scrollIntoView({ behavior: 'smooth', block: 'start' });
                    return;
                }

                observer = new MutationObserver(() => {
                    const el = document.getElementById('detail-produk-section');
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
                Livewire.on('scroll-to-detail', () => {
                    showNotif();
                    watchForDetail();
                });
            });
        })();
    </script>

</x-filament-panels::page>
