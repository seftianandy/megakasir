<x-filament-panels::page>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        {{-- Kiri: Tabel Keranjang --}}
        <div class="bg-white rounded-xl shadow p-4">
            <form wire:submit.prevent="tambahKeKeranjang" class="space-y-4">
                <div class="flex flex-col space-y-2 md:flex-row md:space-y-0 md:space-x-4 items-end">
                    <div class="flex-1" wire:ignore>
                        <label for="produkId" class="block text-sm font-medium text-gray-700 mb-2" style="font-weight: 600;">Pilih Produk</label>
                        <select id="produkId" class="produk-select w-full rounded-lg px-2 py-1 text-sm">
                            <option value="">-- Cari Produk --</option>
                            @foreach (\App\Models\Produk::all() as $produk)
                                <option value="{{ $produk->id }}">
                                    {{ $produk->barcode }} - {{ $produk->kode_produk }} - {{ $produk->nama_produk }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <x-filament::button wire:click="resetKeranjang" color="danger" icon="fluentui-shopping-bag-dismiss-24" style="margin-bottom: .3rem; margin-left: 2rem;">
                        Kosongkan Keranjang
                    </x-filament::button>
                </div>

                {{-- Menampilkan info produk setelah dipilih --}}
                @if ($selectedProduk)
                    <div class="mt-2 text-sm text-gray-700">
                        <p><strong>Nama Produk:</strong> {{ $selectedProduk->nama_produk }}</p>
                        <p><strong>Stok Tersedia:</strong> {{ $selectedProduk->stok }}</p>
                    </div>
                @endif

                <div class="flex flex-col space-y-4 md:flex-row md:space-y-0 md:space-x-4 items-end">
                    <div class="flex-1" wire:ignore>
                        <label for="pelangganId" class="block text-sm font-medium text-gray-700 mb-2" style="font-weight: 600;">Pelanggan / Member</label>
                        <select
                            x-data
                            x-init="new TomSelect($el)"
                            wire:model="pelangganId"
                            wire:ignore
                            x-ref="select"
                            class="w-full rounded-lg px-2 py-1 text-sm"
                        >
                            @foreach ($pelanggans as $pelanggan)
                                <option value="{{ $pelanggan->id }}">{{ $pelanggan->nama }}</option>
                            @endforeach
                        </select>
                    </div>
                    <x-filament::button
                        color="gray"
                        style="margin-bottom: .2rem; margin-left: 1rem;"
                        x-on:click="location.reload()"
                    >
                        <x-filament::icon
                                    icon="carbon-renew"
                                    class="h-5 w-5"
                                />
                    </x-filament::button>
                    <x-filament::button wire:click="tambahPelanggan" color="gray" icon="heroicon-s-user-plus" style="margin-bottom: .2rem; margin-left: 1rem;">
                        Data Member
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
                                    <x-filament::icon
                                        icon="fluentui-box-24-o"
                                        class="h-10 w-10 text-gray-500 dark:text-gray-400"
                                    />
                                @endif
                            </div>
                        </td>
                        <td class="p-2">
                            {{ $item['nama'] }} <br>
                            <span class="text-xs text-gray-500">Stok: {{ $item['stok'] }}</span>
                            {{-- <span class="text-xs text-gray-500"></span> --}}
                            @if ($item['kategori'] === 'jasa')
                                <span class="text-xs ml-1" style="color: #1673A7">(Jasa)</span>
                            @endif
                        </td>
                        <td class="p-2 text-right">Rp {{ number_format($item['harga'], 0, ',', '.') }}</td>
                        <td class="p-2 text-center flex items-center justify-center space-x-2">
                            <x-filament::button
                                type="button"
                                color="success"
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
                                class="w-16 text-center border rounded border-gray-300 px-2 py-2"
                            >
                            &nbsp;
                            <x-filament::button
                                type="button"
                                color="success"
                                wire:click="updateJumlah({{ $index }}, {{ $cart[$index]['jumlah'] + 1 }})"
                                class="select-none"
                            >
                                <strong style="font-size: 1.5rem;">+</strong>
                            </x-filament::button>
                        </td>
                        <td class="p-2 text-right">Rp {{ number_format($item['subtotal'], 0, ',', '.') }}</td>
                        <td class="p-2 text-center">
                            <x-filament::button wire:click="hapusItem({{ $index }})" type="button" color="danger">
                                <x-filament::icon
                                    icon="heroicon-c-x-mark"
                                    class="h-5 w-5"
                                />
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
                <input type="hidden" id="totalSetelahDiskonValue" value="{{ $this->totalSetelahDiskon }}">
            </div>

            <div>
                <label for="metodePembayaranId" class="block mb-1">Metode Pembayaran</label>
                <select wire:model="metodePembayaranId" id="metodePembayaranId" class="w-full filament-input rounded-lg border-gray-300 px-2 py-2">
                    <option value="">-- Pilih Metode Pembayaran --</option>
                    @foreach ($metodePembayarans as $metode)
                        <option value="{{ $metode->id }}" isCash="{{ $metode->is_cash ? 'true' : 'false' }}">{{ $metode->nama_metode }}</option>
                    @endforeach
                </select>

                @error('metodePembayaranId')
                    <p class="text-red-500 text-sm mt-1">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label>Jumlah Uang Dibayar</label>
                <input
                    type="number"
                    wire:model.live="uangDibayar"
                    min="0"
                    class="w-full filament-input rounded-lg border-gray-300 px-2 py-2"
                    id="input-uang"
                />

                <p class="mt-2 text-xl font-semibold" id="uangDibayarFormat" style="color: #2E7DF6;">
                    {{ $this->uangDibayarFormatted }}
                </p>
            </div>

            <div>
                <label>Kembalian</label>
                <p class="text-xl font-semibold" id="kembalianFormat">
                    Rp {{ number_format($this->kembalian, 0, ',', '.') }}
                </p>
            </div>
        </div>


        <x-slot name="footer">
            <div class="flex justify-between w-full">
                <x-filament::button wire:click="prosesBayarDanSimpan" color="primary">
                    Bayar & Simpan
                </x-filament::button>

                <x-filament::button wire:click="prosesBayarDanCetak" color="success">
                    Bayar & Cetak Struk
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>

    {{-- Model Data Pelanggan --}}
    <x-filament::modal id="showModalTambahPelanggan" width="lg">
        <x-slot name="heading">Data Member</x-slot>
        <x-slot name="description">
            Isi data member baru untuk menambahkannya ke daftar member. Setelah data tersimpan, harap klik <strong>tombol refresh 🔄</strong> untuk memperbarui daftar member.
        </x-slot>

        <label for="nama">Nama Member <span style="color: red">*</span></label>
        <x-filament::input.wrapper>
            <x-filament::input type="text" wire:model.defer="pelangganBaru.nama" id="nama" required />
        </x-filament::input.wrapper>
        @error('pelangganBaru.nama')
            <div class="text-sm" style="color: red">{{ $message }}</div>
        @enderror

        <label for="telepon">Telepon</label>
        <x-filament::input.wrapper>
            <x-filament::input type="text" wire:model.defer="pelangganBaru.telepon" placeholder="Opsional" id="telepon" />
        </x-filament::input.wrapper>

        <label for="alamat">Alamat</label>
        <x-filament::input.wrapper>
            <x-filament::input type="text" wire:model.defer="pelangganBaru.alamat" placeholder="Opsional" id="alamat" />
        </x-filament::input.wrapper>

        <div class="border rounded-md p-4" style="margin-top: 2rem;">
            <h3 class="text-lg font-semibold mb-2">Daftar Member</h3>
            <p class="text-sm text-gray-500 mb-4">Klik icon pensil untuk mengubah data member dan masukkan kata kunci pencarian data lalu tekan <strong>ENTER</strong>.</p>
            <div class="mb-4">
                <x-filament::input.wrapper>
                    <x-filament::input
                        type="text"
                        wire:model.lazy="searchPelanggan"
                        placeholder="Cari berdasarkan nama, telepon atau alamat"
                    />
                </x-filament::input.wrapper>
            </div>

            @php
                $pelanggans = $this->daftarPelanggan();
            @endphp

            <table class="w-full text-sm">
                <thead>
                    <tr>
                        <th class="text-left">Nama</th>
                        <th class="text-left">Detail</th>
                        <th class="text-left"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pelanggans as $pelanggan)
                        <tr class="border-t">
                            <td>{{ $pelanggan->nama }}</td>
                            <td>
                                No. Telp : <i>{{ $pelanggan->telepon ?: '-' }}</i><br>
                                <i>{{ $pelanggan->alamat ?: '-' }}</i>
                            </td>
                            <td class="flex items-center justify-end space-x-2">
                                @if ($pelanggan->id != 1)
                                    <x-filament::icon-button
                                        icon="heroicon-s-pencil"
                                        wire:click="editPelanggan({{ $pelanggan->id }})"
                                        style="margin-right: .4rem;"
                                    />
                                    <x-filament::icon-button
                                        icon="heroicon-s-trash"
                                        color="danger"
                                        x-on:click="
                                            if (confirm('Yakin ingin menghapus member ini?')) {
                                                $wire.hapusPelanggan({{ $pelanggan->id }});
                                            }
                                        "
                                    />
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="text-center text-gray-500 py-4">Tidak ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <div style="margin-top: 1.5rem;">
                {{-- Pagination --}}
                {{ $pelanggans->links() }}
            </div>
        </div>

        <x-slot name="footer">
            <x-filament::button wire:click="simpanPelanggan" color="success" class="w-full">Simpan</x-filament::button>
        </x-slot>
    </x-filament::modal>

    {{-- TomSelect Script --}}
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/css/tom-select.css" />
    <script src="https://cdn.jsdelivr.net/npm/tom-select@2.2.2/dist/js/tom-select.complete.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            // === TomSelect Produk ===
            const produkSelect = document.querySelector('.produk-select');
            if (produkSelect) {
                const tomSelect = new TomSelect(produkSelect, {
                    create: false,
                    sortField: {
                        field: 'text',
                        direction: 'asc'
                    },
                    onChange(value) {
                        @this.set('produkId', value || null);

                        const enterEvent = new KeyboardEvent('keydown', { key: 'Enter' });
                        produkSelect.dispatchEvent(enterEvent);

                        setTimeout(() => {
                            tomSelect.clear();
                            @this.set('produkId', null);
                        }, 2000);
                    }
                });

                // 💡 Simpan ke global agar bisa diakses dari event Livewire
                window.produkTomSelect = tomSelect;

                produkSelect.addEventListener('keydown', function (e) {
                    if (e.key === 'Enter') {
                        e.preventDefault();
                        @this.call('tambahKeKeranjang');
                    }
                });
            }

            // === Fokus Produk ===
            Livewire.on('fokus-produk', () => {
                setTimeout(() => {
                    if (window.produkTomSelect) {
                        window.produkTomSelect.focus();
                    }
                }, 100); // beri jeda agar DOM dan re-render Livewire selesai
            });

            // === Cetak Struk ===
            window.addEventListener('cetak-struk', event => {
                const transaksiId = event.detail.transaksiId;
                if (!transaksiId) {
                    alert("Transaksi ID tidak tersedia!");
                    return;
                }

                const win = window.open(`/transaksi/${transaksiId}/cetak-struk`, '_blank');
                if (win) win.focus();
                else alert("Popup diblokir! Harap izinkan pop-up untuk situs ini.");
            });

            // === Deteksi iscash pada Metode Pembayaran ===
            const metodeSelect = document.querySelector("#metodePembayaranId");

            const inputUang = document.getElementById('input-uang');
            const totalInput = document.getElementById('totalSetelahDiskonValue');

            if (metodeSelect && inputUang && totalInput) {
                metodeSelect.addEventListener('change', function () {
                    // const selectedOption = this.options[this.selectedIndex];
                    const isCash = metodeSelect.options[metodeSelect.selectedIndex].getAttribute('isCash');
                    const formatRupiah = (angka) => {
                        return 'Rp ' + angka.toLocaleString('id-ID');
                    };

                    if (isCash === 'false') {
                        console.log(totalInput.value);
                        inputUang.value = parseInt(totalInput.value || '0');
                        inputUang.dispatchEvent(new Event('input'));
                        document.getElementById('uangDibayarFormat').textContent = formatRupiah(parseInt(totalInput.value || '0'));
                        document.getElementById('kembalianFormat').textContent = formatRupiah(parseInt('0'));
                    } else {
                        inputUang.value = '0';
                        inputUang.readOnly = false;
                        document.getElementById('uangDibayarFormat').textContent = formatRupiah(parseInt('0'));
                        document.getElementById('kembalianFormat').textContent = formatRupiah(parseInt('0'));
                    }
                });
            }
        });
    </script>
</x-filament-panels::page>
