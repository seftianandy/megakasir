<x-filament-panels::page>

    {{-- ── SECTION 1: Informasi Nota ── --}}
    <x-filament::section>
        <x-slot name="heading">Informasi Nota Pembelian</x-slot>
        <x-slot name="description">
            Isi nomor nota pembelian dan pilih supplier (opsional). Pilihan supplier akan memfilter daftar produk di bawah.
        </x-slot>

        {{ $this->notaForm }}
    </x-filament::section>

    {{-- ── SECTION 2: Input Item ── --}}
    <x-filament::section class="mt-4">
        <x-slot name="heading">
            @if($editingIndex >= 0)
                Edit Item #{{ $editingIndex + 1 }}
            @else
                Tambah Produk ke Keranjang
            @endif
        </x-slot>
        <x-slot name="description">
            Pilih produk, isi jumlah, tanggal masuk, dan keterangan. Klik "Tambah ke Keranjang" untuk menambahkan ke daftar di bawah.
            Anda bisa menambahkan banyak produk sebelum menyimpan.
        </x-slot>

        {{ $this->itemForm }}

        <div class="flex items-stretch gap-3 mt-6">
    
            <x-filament::button
                wire:click="addToKeranjang"
                icon="heroicon-o-shopping-cart"
                color="{{ $editingIndex >= 0 ? 'warning' : 'primary' }}"
                class="flex-1 py-3 text-base"
            >
                {{ $editingIndex >= 0 ? 'Perbarui Item' : 'Tambah ke Keranjang' }}
            </x-filament::button>

            @if($editingIndex >= 0)
                <x-filament::button
                    wire:click="cancelEdit"
                    icon="heroicon-o-x-mark"
                    color="gray"
                    outlined
                    class="px-5 py-3"
                >
                    Batal Edit
                </x-filament::button>
            @endif

        </div>
    </x-filament::section>

    {{-- ── SECTION 3: Keranjang Item ── --}}
    <x-filament::section class="mt-4">
        <x-slot name="heading">🛒 Keranjang Pembelian</x-slot>
        <x-slot name="description">
            Daftar produk yang akan disimpan. Semua item akan mendapatkan nomor nota
            <strong>{{ $notaData['no_nota'] ?? '—' }}</strong>.
            Edit atau hapus item sebelum menyimpan.
        </x-slot>

        @if(empty($keranjang))
            <div class="py-8 text-center text-gray-500 dark:text-gray-400">
                <div class="text-4xl mb-3">🛒</div>
                <p class="text-sm font-medium">Keranjang masih kosong</p>
                <p class="text-xs mt-1">Tambahkan produk menggunakan form di atas.</p>
            </div>
        @else
            <div x-data="{ deleteIndex: null, deleteName: '' }">
                {{-- Tabel keranjang --}}
                <div class="overflow-x-auto rounded-xl border border-gray-200 dark:border-gray-700">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="bg-gray-50 dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700">
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">#</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Produk</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Jumlah</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Harga Beli</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Subtotal</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Tanggal Masuk</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Keterangan</th>
                                <th class="px-4 py-3 text-center text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($keranjang as $idx => $item)
                                <tr class="
                                    {{ $editingIndex === $idx ? 'bg-amber-50 dark:bg-amber-900/20 ring-1 ring-inset ring-amber-300 dark:ring-amber-700' : 'bg-white dark:bg-gray-900' }}
                                    hover:bg-gray-50 dark:hover:bg-gray-800 transition-colors
                                ">
                                    <td class="px-4 py-3 text-gray-500 dark:text-gray-400 font-mono text-xs">
                                        {{ $idx + 1 }}
                                        @if($editingIndex === $idx)
                                            <span class="ml-1 text-amber-600 dark:text-amber-400 font-semibold">✎</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-gray-900 dark:text-gray-100">{{ $item['nama_produk'] }}</div>
                                        @if(isset($item['produk_label']) && $item['produk_label'] !== $item['nama_produk'])
                                            <div class="text-xs text-gray-400 dark:text-gray-500 mt-0.5">{{ $item['produk_label'] }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-center font-semibold text-gray-900 dark:text-gray-100">
                                        {{ number_format($item['jumlah'], 0, ',', '.') }}
                                        <span class="text-xs text-gray-400">{{ $item['satuan'] ?? '' }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-right text-gray-700 dark:text-gray-300 font-mono text-xs">
                                        Rp {{ number_format($item['harga_beli'] ?? 0, 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-right font-semibold text-gray-900 dark:text-gray-100 font-mono text-xs">
                                        Rp {{ number_format(($item['harga_beli'] ?? 0) * ($item['jumlah'] ?? 0), 0, ',', '.') }}
                                    </td>
                                    <td class="px-4 py-3 text-center text-gray-600 dark:text-gray-400 text-xs">
                                        {{ \Carbon\Carbon::parse($item['tanggal_masuk'])->format('d M Y') }}
                                    </td>
                                    <td class="px-4 py-3 text-gray-500 dark:text-gray-400 text-xs max-w-xs truncate" title="{{ $item['keterangan'] }}">
                                        {{ $item['keterangan'] ?: '—' }}
                                    </td>
                                    <td class="px-4 py-3">
                                        <div class="flex items-center justify-center gap-2">
                                            <button
                                                wire:click="editKeranjangItem({{ $idx }})"
                                                class="p-1.5 rounded-lg text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/30 transition-colors"
                                                title="Edit item ini"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </button>
                                            <button
                                                type="button"
                                                x-on:click="deleteIndex = {{ $idx }}; deleteName = {{ json_encode($item['nama_produk']) }}; $dispatch('open-modal', { id: 'confirmDeleteKeranjangItem' })"
                                                class="p-1.5 rounded-lg text-red-500 hover:bg-red-50 dark:hover:bg-red-900/30 transition-colors"
                                                title="Hapus item ini"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                </svg>
                                            </button>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>

                        {{-- Footer total --}}
                        <tfoot>
                            <tr class="bg-gray-50 dark:bg-gray-800 border-t-2 border-gray-300 dark:border-gray-600">
                                <td colspan="3" class="px-4 py-3 text-sm font-semibold text-gray-700 dark:text-gray-300">
                                    Total ({{ count($keranjang) }} item)
                                </td>
                                <td class="px-4 py-3"></td>
                                <td class="px-4 py-3 text-right text-base font-bold text-gray-900 dark:text-gray-100 font-mono">
                                    {{ $this->totalKeranjang }}
                                </td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Tombol simpan --}}
                <div class="flex items-center justify-between mt-6 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <div class="text-sm text-gray-500 dark:text-gray-400">
                        <span class="font-semibold text-gray-700 dark:text-gray-300">{{ count($keranjang) }} produk</span>
                        akan disimpan dengan nota
                        <span class="font-mono font-semibold text-primary-600 dark:text-primary-400">
                            {{ $notaData['no_nota'] ?? '—' }}
                        </span>
                    </div>
                    <x-filament::button
                        wire:click="saveAll"
                        wire:loading.attr="disabled"
                        color="primary"
                        size="lg"
                    >
                        <span wire:loading.remove wire:target="saveAll">
                            Simpan Semua ({{ count($keranjang) }} item)
                        </span>
                        <span wire:loading wire:target="saveAll">
                            Menyimpan...
                        </span>
                    </x-filament::button>
                </div>

                <x-filament::modal id="confirmDeleteKeranjangItem" width="md" alignment="center">
                    <x-slot name="heading">
                        Hapus Item dari Keranjang
                    </x-slot>

                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Apakah Anda yakin ingin menghapus <strong x-text="deleteName"></strong> dari keranjang?
                    </p>

                    <x-slot name="footer">
                        <div class="flex justify-end gap-3 w-full">
                            <x-filament::button color="gray" outlined x-on:click="$dispatch('close-modal', { id: 'confirmDeleteKeranjangItem' })">
                                Batal
                            </x-filament::button>

                            <x-filament::button color="danger" x-on:click="$wire.removeKeranjangItem(deleteIndex); $dispatch('close-modal', { id: 'confirmDeleteKeranjangItem' })">
                                Ya, Hapus
                            </x-filament::button>
                        </div>
                    </x-slot>
                </x-filament::modal>
            </div>
        @endif
    </x-filament::section>

    <div x-on:focus-produk-select.window="
        setTimeout(() => {
            const container = document.getElementById('produk-select-container');
            if (container) {
                const input = container.querySelector('.choices__input') || 
                              container.querySelector('input[type=\'search\']') || 
                              container.querySelector('input') || 
                              container.querySelector('button') || 
                              container.querySelector('select');
                if (input) {
                    input.focus();
                    input.click();
                }
            }
        }, 150);
    "></div>

</x-filament-panels::page>
