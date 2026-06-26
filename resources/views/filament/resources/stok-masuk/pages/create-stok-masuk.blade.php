<x-filament-panels::page>

    {{-- ── SECTION 1: Informasi Nota ── --}}
    <x-filament::section>
        <x-slot name="heading">📋 Informasi Nota Pembelian</x-slot>
        <x-slot name="description">
            Isi nomor nota, pilih supplier, dan tentukan status awal order.
            Gunakan <strong>Mode Flash ⚡</strong> untuk pembelian langsung tanpa proses order.
        </x-slot>

        {{ $this->notaForm }}
    </x-filament::section>

    {{-- ── SECTION 2: Input Item ── --}}
    <x-filament::section class="mt-4">
        <x-slot name="heading">
            @if($editingIndex >= 0)
                ✏️ Edit Item #{{ $editingIndex + 1 }}
            @else
                ➕ Tambah Produk ke Keranjang
            @endif
        </x-slot>
        <x-slot name="description">
            Pilih produk dan isi jumlah. Panel analisa stok di sebelah kanan membantu menentukan berapa yang perlu diorder.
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
                <x-filament::button wire:click="cancelEdit" icon="heroicon-o-x-mark" color="gray" outlined class="px-5 py-3">
                    Batal Edit
                </x-filament::button>
            @endif
        </div>
    </x-filament::section>

    {{-- ── SECTION 3: Keranjang ── --}}
    <x-filament::section class="mt-4">
        <x-slot name="heading">🛒 Keranjang Pembelian</x-slot>
        <x-slot name="description">
            Semua item akan disimpan dengan nota <strong>{{ $notaData['no_nota'] ?? '—' }}</strong>
            dan status awal - <strong>{{ $this->statusLabel }}</strong>.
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
                                <th class="px-3 py-3 text-center text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Jml Order</th>
                                <th class="px-3 py-3 text-right text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Harga Beli</th>
                                <th class="px-3 py-3 text-right text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Subtotal</th>
                                <th class="px-3 py-3 text-center text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Tgl Masuk</th>
                                <th class="px-3 py-3 text-center text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Tgl Kadaluarsa</th>
                                <th class="px-3 py-3 text-left text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Keterangan</th>
                                <th class="px-3 py-3 text-center text-xs font-semibold text-gray-600 dark:text-gray-400 uppercase tracking-wider">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @foreach($keranjang as $idx => $item)
                                <tr class="{{ $editingIndex === $idx
                                    ? 'bg-amber-50 dark:bg-amber-900/20 ring-1 ring-inset ring-amber-300 dark:ring-amber-700'
                                    : 'bg-white dark:bg-gray-900 hover:bg-gray-50 dark:hover:bg-gray-800' }} transition-colors">

                                    <td class="px-3 py-3 text-gray-500 dark:text-gray-400 font-mono text-xs">
                                        {{ $idx + 1 }}
                                        @if($editingIndex === $idx)
                                            <span class="ml-1 text-amber-600 font-semibold">✎</span>
                                        @endif
                                    </td>

                                    <td class="px-3 py-3">
                                        <div class="font-semibold text-gray-900 dark:text-gray-100 text-sm">{{ $item['nama_produk'] }}</div>
                                        @if(isset($item['produk_label']) && $item['produk_label'] !== $item['nama_produk'])
                                            <div class="text-xs text-gray-400 mt-0.5">{{ $item['produk_label'] }}</div>
                                        @endif
                                    </td>

                                    <td class="px-3 py-3 text-center">
                                        <span class="font-semibold text-gray-900 dark:text-gray-100">{{ number_format($item['jumlah']) }}</span>
                                        <span class="text-xs text-gray-400 ml-1">{{ $item['satuan'] ?? '' }}</span>
                                        @if(($notaData['is_flash'] ?? false) || ($notaData['status'] ?? '') === 'selesai')
                                            <div class="text-xs text-green-600 dark:text-green-400 mt-0.5">✓ diterima: {{ number_format($item['jumlah']) }}</div>
                                        @endif
                                    </td>

                                    <td class="px-3 py-3 text-right text-gray-700 dark:text-gray-300 font-mono text-xs">
                                        Rp {{ number_format($item['harga_beli'] ?? 0, 0, ',', '.') }}
                                    </td>

                                    <td class="px-3 py-3 text-right font-semibold text-gray-900 dark:text-gray-100 font-mono text-xs">
                                        Rp {{ number_format(($item['harga_beli'] ?? 0) * ($item['jumlah'] ?? 0), 0, ',', '.') }}
                                    </td>

                                    <td class="px-3 py-3 text-center text-gray-600 dark:text-gray-400 text-xs">
                                        {{ \Carbon\Carbon::parse($item['tanggal_masuk'])->format('d M Y') }}
                                    </td>

                                    <td class="px-3 py-3 text-center text-gray-600 dark:text-gray-400 text-xs">
                                        {{ !empty($item['tanggal_kadaluarsa']) ? \Carbon\Carbon::parse($item['tanggal_kadaluarsa'])->format('d M Y') : '—' }}
                                    </td>

                                    <td class="px-3 py-3 text-gray-500 dark:text-gray-400 text-xs max-w-xs truncate" title="{{ $item['keterangan'] }}">
                                        {{ $item['keterangan'] ?: '—' }}
                                    </td>

                                    <td class="px-3 py-3">
                                        <div class="flex items-center justify-center gap-1">
                                            <button
                                                wire:click="editKeranjangItem({{ $idx }})"
                                                class="p-1.5 rounded-lg text-amber-600 hover:bg-amber-50 dark:hover:bg-amber-900/30 transition-colors"
                                                title="Edit item"
                                            >
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                </svg>
                                            </button>
                                            <button
                                                type="button"
                                                x-on:click="deleteIndex = {{ $idx }}; deleteName = {{ json_encode($item['nama_produk']) }}; $dispatch('open-modal', { id: 'confirmDeleteKeranjang' })"
                                                class="p-1.5 rounded-lg text-red-500 hover:bg-red-50 dark:hover:bg-red-900/30 transition-colors"
                                                title="Hapus item"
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
                        <tfoot>
                            <tr class="bg-gray-50 dark:bg-gray-800 border-t-2 border-gray-300 dark:border-gray-600">
                                <td colspan="3" class="px-3 py-3 text-sm font-semibold text-gray-700 dark:text-gray-300">
                                    Total ({{ count($keranjang) }} produk)
                                </td>
                                <td></td>
                                <td class="px-3 py-3 text-right text-base font-bold text-gray-900 dark:text-gray-100 font-mono">
                                    {{ $this->totalKeranjang }}
                                </td>
                                <td colspan="4"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                {{-- Ringkasan status sebelum simpan --}}
                <div
                    class="mt-6 mb-4"
                    style="
                        padding: 24px 12px;
                        border-radius: 12px;
                        border: 1px solid;

                        @if(($notaData['is_flash'] ?? false))
                            background-color: #fef3eeff;
                            border-color: #ff9564ff;
                        @elseif(($notaData['status'] ?? '') === 'selesai')
                            background-color: #f0fdf4;
                            border-color: #bbf7d0;
                        @elseif(($notaData['status'] ?? '') === 'proses')
                            background-color: #eff6ff;
                            border-color: #bfdbfe;
                        @else
                            background-color: #fffbeb;
                            border-color: #fde68a;
                        @endif
                    "
                >
                    <div
                        style="
                            display: flex;
                            align-items: center;
                            gap: 8px;
                            font-size: 14px;
                            font-weight: 600;

                            @if(($notaData['is_flash'] ?? false))
                                color: #994621;
                            @elseif(($notaData['status'] ?? '') === 'selesai')
                                color: #15803d;
                            @elseif(($notaData['status'] ?? '') === 'proses')
                                color: #1d4ed8;
                            @else
                                color: #b45309;
                            @endif
                        "
                    >
                        @if(($notaData['is_flash'] ?? false))
                            ⚡ Flash Mode — stok langsung diperbarui saat disimpan
                        @elseif(($notaData['status'] ?? '') === 'selesai')
                            ✅ Status Selesai — stok langsung diperbarui saat disimpan
                        @elseif(($notaData['status'] ?? '') === 'proses')
                            🚚 Status Proses — stok belum masuk, perlu konfirmasi selesai
                        @else
                            📋 Status Order — stok belum masuk, perlu diproses terlebih dahulu
                        @endif
                    </div>
                    <p class="text-xs mt-1 text-gray-500 dark:text-gray-400">
                        Nota: <span class="font-mono font-semibold">{{ $notaData['no_nota'] ?? '—' }}</span>
                        &nbsp;·&nbsp; {{ count($keranjang) }} produk
                        &nbsp;·&nbsp; {{ $this->totalKeranjang }}
                    </p>
                </div>

                {{-- Tombol Simpan --}}
                <div class="flex items-center justify-end mt-4">
                    <x-filament::button
                        wire:click="saveAll"
                        wire:loading.attr="disabled"
                        size="lg"
                        icon="{{ ($notaData['is_flash'] ?? false) ? 'heroicon-o-bolt' : 'heroicon-o-check' }}"
                    >
                        <span wire:loading.remove wire:target="saveAll">
                            @if($notaData['is_flash'] ?? false)
                                Simpan & Selesai ({{ count($keranjang) }} item)
                            @else
                                Simpan ({{ count($keranjang) }} item)
                            @endif
                        </span>
                        <span wire:loading wire:target="saveAll">Menyimpan...</span>
                    </x-filament::button>
                </div>

                {{-- Modal Konfirmasi Hapus --}}
                <x-filament::modal id="confirmDeleteKeranjang" width="md" alignment="center">
                    <x-slot name="heading">Hapus Item dari Keranjang</x-slot>
                    <p class="text-sm text-gray-500 dark:text-gray-400">
                        Apakah Anda yakin ingin menghapus <strong x-text="deleteName"></strong> dari keranjang?
                    </p>
                    <x-slot name="footer">
                        <div class="flex justify-end gap-3 w-full">
                            <x-filament::button color="gray" outlined x-on:click="$dispatch('close-modal', { id: 'confirmDeleteKeranjang' })">Batal</x-filament::button>
                            <x-filament::button color="danger" x-on:click="$wire.removeKeranjangItem(deleteIndex); $dispatch('close-modal', { id: 'confirmDeleteKeranjang' })">Ya, Hapus</x-filament::button>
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
