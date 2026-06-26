<x-filament-panels::page>

    {{-- ── SECTION 1: Informasi Opname ── --}}
    <x-filament::section>
        <x-slot name="heading">📋 Informasi Opname</x-slot>
        <x-slot name="description">
            Isi nomor opname, tanggal pelaksanaan, dan deskripsi sesi opname ini.
        </x-slot>

        {{ $this->headerForm }}
    </x-filament::section>

    {{-- ── SECTION 2: Input Item ── --}}
    <x-filament::section class="mt-4">
        <x-slot name="heading">➕ Tambah Produk ke Keranjang</x-slot>
        <x-slot name="description">
            Pilih produk dan isi hasil penghitungan fisik. Bisa ditambahkan banyak produk dalam 1 sesi opname.
        </x-slot>

        {{ $this->itemForm }}

        <div class="flex items-stretch gap-3 mt-6">
            <x-filament::button
                wire:click="addToKeranjang"
                icon="heroicon-o-shopping-cart"
                color="primary"
                class="flex-1 py-3 text-base"
            >
                Tambah ke Keranjang
            </x-filament::button>
        </div>
    </x-filament::section>

    {{-- ── SECTION 3: Keranjang ── --}}
    <x-filament::section class="mt-4">
        <x-slot name="heading">🛒 Keranjang Opname</x-slot>
        <x-slot name="description">
            Semua produk akan disimpan dalam 1 sesi opname dengan nomor <strong>{{ $headerData['nomor_opname'] ?? '—' }}</strong>.
        </x-slot>

        @if(empty($keranjang))
            <div class="py-8 text-center text-gray-500 dark:text-gray-400">
                <div class="text-4xl mb-3">🛒</div>
                <p class="text-sm font-medium">Keranjang masih kosong</p>
                <p class="text-xs mt-1">Tambahkan produk menggunakan form di atas.</p>
            </div>
        @else
            <div x-data="{ deleteIndex: null, deleteName: '' }">
                <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                                <th class="px-3 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">#</th>
                                <th class="px-3 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Produk</th>
                                <th class="px-3 py-3 text-center text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Stok Sistem</th>
                                <th class="px-3 py-3 text-center text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Stok Fisik</th>
                                <th class="px-3 py-3 text-center text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Selisih</th>
                                <th class="px-3 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Keterangan</th>
                                <th class="px-3 py-3 text-center text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($keranjang as $idx => $item)
                                @php
                                    $produk = \App\Models\Produk::find($item['produk_id']);
                                    $selisihColor = $item['selisih'] > 0 ? 'text-green-600 dark:text-green-400' : ($item['selisih'] < 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-500');
                                    $selisihPrefix = $item['selisih'] > 0 ? '+' : '';
                                @endphp
                                <tr class="bg-white dark:bg-gray-900 hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors">
                                    <td class="px-3 py-3 text-gray-500 dark:text-gray-400 font-mono text-xs">{{ $idx + 1 }}</td>
                                    <td class="px-3 py-3">
                                        <div class="font-semibold text-gray-900 dark:text-gray-100 text-sm">{{ $item['produk_label'] }}</div>
                                    </td>
                                    <td class="px-3 py-3 text-center text-gray-700 dark:text-gray-300 text-xs">
                                        {{ $produk?->formatJumlahTerkecil($item['stok_sistem']) ?? $item['stok_sistem'] }}
                                    </td>
                                    <td class="px-3 py-3 text-center text-gray-700 dark:text-gray-300 text-xs font-semibold">
                                        {{ $produk?->formatJumlahTerkecil($item['stok_fisik']) ?? $item['stok_fisik'] }}
                                    </td>
                                    <td class="px-3 py-3 text-center text-xs font-bold {{ $selisihColor }}">
                                        {{ $selisihPrefix }}{{ $produk?->formatJumlahTerkecil(abs($item['selisih'])) ?? abs($item['selisih']) }}
                                    </td>
                                    <td class="px-3 py-3 text-gray-500 dark:text-gray-400 text-xs max-w-xs truncate" title="{{ $item['keterangan'] }}">
                                        {{ $item['keterangan'] ?: '—' }}
                                    </td>
                                    <td class="px-3 py-3 text-center">
                                        <button
                                            type="button"
                                            x-on:click="deleteIndex = {{ $idx }}; deleteName = {{ json_encode($item['produk_label']) }}; $dispatch('open-modal', { id: 'confirmDeleteKeranjangOpname' })"
                                            class="p-1.5 rounded-lg text-red-500 hover:bg-red-50 dark:hover:bg-red-900/30 transition-colors"
                                            title="Hapus item"
                                        >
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
                                <td colspan="7" class="px-3 py-3 text-sm font-semibold text-gray-700 dark:text-gray-300">
                                    Total {{ $this->totalProdukKeranjang }} produk dalam sesi opname ini
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Tombol Simpan --}}
                <div class="flex items-center justify-end mt-6">
                    <x-filament::button
                        wire:click="saveAll"
                        wire:loading.attr="disabled"
                        color="primary"
                        size="lg"
                        icon="heroicon-o-check"
                    >
                        <span wire:loading.remove wire:target="saveAll">Simpan Opname ({{ count($keranjang) }} produk)</span>
                        <span wire:loading wire:target="saveAll">Menyimpan...</span>
                    </x-filament::button>
                </div>

                {{-- Modal Konfirmasi Hapus --}}
                <x-filament::modal id="confirmDeleteKeranjangOpname" width="md" alignment="center">
                    <x-slot name="heading">Hapus Item dari Keranjang</x-slot>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Apakah Anda yakin ingin menghapus <strong x-text="deleteName"></strong> dari keranjang?
                    </p>
                    <x-slot name="footer">
                        <div class="flex justify-end gap-3 w-full">
                            <x-filament::button color="gray" outlined x-on:click="$dispatch('close-modal', { id: 'confirmDeleteKeranjangOpname' })">Batal</x-filament::button>
                            <x-filament::button color="danger" x-on:click="$wire.removeKeranjangItem(deleteIndex); $dispatch('close-modal', { id: 'confirmDeleteKeranjangOpname' })">Ya, Hapus</x-filament::button>
                        </div>
                    </x-slot>
                </x-filament::modal>
            </div>
        @endif
    </x-filament::section>

    {{-- Focus helper --}}
    <div x-on:focus-produk-select.window="
        setTimeout(() => {
            const c = document.getElementById('produk-select-container');
            if (c) {
                const i = c.querySelector('.choices__input') || c.querySelector('input[type=search]') || c.querySelector('input') || c.querySelector('button');
                if (i) { i.focus(); i.click(); }
            }
        }, 150);
    "></div>

</x-filament-panels::page>
