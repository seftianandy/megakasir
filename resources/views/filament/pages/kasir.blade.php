<x-filament-panels::page>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        {{-- Kiri: Tabel Keranjang --}}
        <div class="bg-white rounded-xl shadow p-4">
            <form wire:submit.prevent="tambahKeKeranjang" class="space-y-4">
                <div class="flex flex-col space-y-2 md:flex-row md:space-y-0 md:space-x-4 items-end">
                    <div class="flex-1" wire:ignore>
                        <label for="produkId" class="block text-sm font-medium text-gray-700 mb-2">Pilih Produk</label>
                        <select id="produkId" class="produk-select w-full rounded-lg px-2 py-1 text-sm">
                            <option value="">-- Cari Produk --</option>
                            @foreach (\App\Models\Produk::all() as $produk)
                                <option value="{{ $produk->id }}">
                                    {{ $produk->barcode }} - {{ $produk->kode_produk }} - {{ $produk->nama_produk }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                {{-- Menampilkan info produk setelah dipilih --}}
                @if ($selectedProduk)
                    <div class="mt-2 text-sm text-gray-700">
                        <p><strong>Nama Produk:</strong> {{ $selectedProduk->nama_produk }}</p>
                        <p><strong>Stok Tersedia:</strong> {{ $selectedProduk->stok }}</p>
                    </div>
                @endif

                <div class="flex flex-col space-y-2 md:flex-row md:space-y-0 md:space-x-4 items-end">
                    {{-- <x-filament::button type="submit" class="w-full" icon="heroicon-s-shopping-bag">
                        Tambah ke Keranjang
                    </x-filament::button> --}}

                    <x-filament::button wire:click="resetKeranjang" color="danger" icon="fluentui-shopping-bag-dismiss-24">
                        Kosongkan Keranjang
                    </x-filament::button>
                </div>
            </form>
        </div>

        {{-- Kanan: Input Produk + Total + Simpan --}}
        <div class="space-y-6">
            <div class="space-y-4">
                <div class="bg-gray-50 p-4 rounded-xl space-y-1 text-sm">
                    <p class="flex items-center gap-4">
                        <strong class="text-xl">Total Belanja (Rp) :</strong>
                        <span class="ml-auto text-3xl font-bold" style="font-size: 3.5rem;">{{ number_format($this->totalSetelahDiskon, 0, ',', '.') }}</span>
                    </p>
                    <p class="flex items-center gap-4">
                        Item (Qty) : {{ $this->totalItemDanQty }}
                    </p>
                    <p class="flex items-center gap-4">
                        Total Item : Rp {{ number_format($this->totalSetelahDiskon, 0, ',', '.') }}
                    </p>
                </div>
                <div class="flex flex-col space-y-2 md:flex-row md:space-y-0 md:space-x-4 items-end">
                    <x-filament::button
                        color="success"
                        class="w-full"
                        style="margin-left: 2rem;"
                        wire:click="$dispatch('open-modal', { id: 'modalPembayaran' })"
                    >
                        Bayar Rp {{ number_format($this->totalSetelahDiskon, 0, ',', '.') }}
                    </x-filament::button>
                </div>
            </div>
        </div>
    </div>

    <div class="bg-white rounded-xl shadow p-4">
        <h2 class="text-lg font-bold mb-4">Keranjang</h2>
        <table class="w-full text-sm">
            <thead class="bg-gray-100">
                <tr>
                    <th class="p-2 text-center"></th>
                    <th class="p-2 text-left">Produk</th>
                    <th class="p-2 text-right">Harga</th>
                    <th class="p-2 text-center">Jumlah</th>
                    <th class="p-2 text-right">Subtotal</th>
                    <th class="p-2"></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($cart as $index => $item)
                    <tr class="border-b">
                        <td class="p-2 text-center">
                            <div class="flex items-center justify-center">
                                {{-- Gambar Produk --}}
                                @if ($item['gambar'])
                                    <img src="{{ $item['gambar'] }}" alt="{{ $item['nama'] }}" class="w-11 h-11 object-cover rounded">
                                @else
                                    <div class="w-12 h-12 bg-gray-200 flex items-center justify-center rounded">
                                        <span class="text-gray-500">No Image</span>
                                    </div>
                                @endif
                            </div>
                        </td>
                        <td class="p-2">
                            {{ $item['nama'] }} <br>
                            <span class="text-xs text-gray-500">Stok: {{ $item['stok'] }}</span>
                            <span class="text-xs text-gray-500"></span>
                        </td>
                        <td class="p-2 text-right">Rp {{ number_format($item['harga'], 0, ',', '.') }}</td>
                        <td class="p-2 text-center flex items-center justify-center space-x-2">
                            <x-filament::button
                                type="button"
                                wire:click="updateJumlah({{ $index }}, {{ $cart[$index]['jumlah'] - 1 }})"
                                class="select-none"
                            >
                                <strong style="font-size: 1.5rem;">-</strong>
                            </x-filament::button>
                            &nbsp;
                            <input
                                type="number"
                                min="1"
                                wire:change="updateJumlah({{ $index }}, $event.target.value)"
                                wire:model="cart.{{ $index }}.jumlah"
                                class="w-16 text-center border rounded"
                            >
                            &nbsp;
                            <x-filament::button
                                type="button"
                                wire:click="updateJumlah({{ $index }}, {{ $cart[$index]['jumlah'] + 1 }})"
                                class="select-none"
                            >
                                <strong style="font-size: 1.5rem;">+</strong>
                            </x-filament::button>
                        </td>
                        <td class="p-2 text-right">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                        <td class="p-2 text-center">
                            <x-filament::button wire:click="hapusItem({{ $index }})" type="button" color="danger">
                                Hapus
                            </x-filament::button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="text-center p-4">Keranjang kosong</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <x-filament::modal
        id="modalPembayaran"
        close-on-click-away
        close-on-escape
    >
        <x-slot name="header">
            Konfirmasi Pembayaran
        </x-slot>

        <div class="space-y-4 px-4">
            <div>
                <label>Total yang harus dibayar:</label>
                <p class="text-2xl font-bold">
                    Rp {{ number_format($this->totalSetelahDiskon, 0, ',', '.') }}
                </p>
            </div>

            <div>
                <label>Jumlah Uang Dibayar</label>
                <input
                    type="number"
                    wire:model.live="uangDibayar"
                    min="0"
                    class="w-full filament-input rounded-lg border-gray-300 px-2 py-2"
                    id="input-uang" />

                <p class="mt-2 text-xl font-semibold" style="color: #2E7DF6;">
                    {{ $this->uangDibayarFormatted }}
                </p>
            </div>

            <div>
                <label for="metodePembayaranId" class="block mb-1">Metode Pembayaran</label>
                <select wire:model="metodePembayaranId" id="metodePembayaranId" class="w-full filament-input rounded-lg border-gray-300 px-2 py-2">
                    <option value="">-- Pilih Metode Pembayaran --</option>
                    @foreach ($metodePembayarans as $metode)
                        <option value="{{ $metode->id }}">{{ $metode->nama_metode }}</option>
                    @endforeach
                </select>

                @error('metodePembayaranId')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label>Kembalian</label>
                <p class="text-xl font-semibold">
                    Rp {{ number_format($this->kembalian, 0, ',', '.') }}
                </p>
            </div>
        </div>


        <x-slot name="footer">
            <x-filament::button wire:click="prosesBayarDanCetak" color="success">
                Bayar & Cetak Struk
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    {{-- TomSelect Script --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" />
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const select = document.querySelector('.produk-select');
            if (select) {
                const tomSelect = new TomSelect(select, {
                    create: false,
                    sortField: {
                        field: 'text',
                        direction: 'asc'
                    },
                    onChange(value) {
                        @this.set('produkId', value ? value : null);

                        // Simulasikan tekan Enter setelah pemilihan opsi
                        const enterEvent = new KeyboardEvent('keydown', { key: 'Enter' });
                        select.dispatchEvent(enterEvent);

                        setTimeout(() => {
                            tomSelect.clear(); // Reset select option
                            @this.set('produkId', null); // Kosongkan nilai di Livewire
                        }, 2000);
                    }
                });

                // Tambah event keydown untuk Enter
                select.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault(); // Cegah submit form biasa
                        @this.call('tambahKeKeranjang');
                    }
                });
            }
        });

        window.addEventListener('cetak-struk', event => {
            console.log('Event diterima:', event.detail); // Debug event

            const transaksiId = event.detail.transaksiId;
            console.log('Transaksi ID:', transaksiId); // Debug ID

            if (!transaksiId) {
                alert("Transaksi ID tidak tersedia!");
                return;
            }

            const url = `/transaksi/${transaksiId}/cetak-struk`;
            const win = window.open(url, '_blank');

            if (win) {
                win.focus();
            } else {
                alert("Popup diblokir! Harap izinkan pop-up untuk situs ini.");
            }
        });


        Livewire.on('fokus-produk', () => {
            const select = document.querySelector('.produk-select');
            if (select) {
                select.focus();
            }
        });
    </script>
</x-filament-panels::page>
