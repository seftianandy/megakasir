    {{-- MODAL: DATA PELANGGAN/MEMBER --}}
    <x-filament::modal id="showModalTambahPelanggan" width="2xl">
        <x-slot name="heading">Data Member</x-slot>
        <x-slot name="description">
            Isi data member baru untuk menambahkannya ke daftar member. Setelah data tersimpan, harap klik
            <strong>tombol refresh 🔄</strong> untuk memperbarui daftar member.
        </x-slot>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div>
                <label for="nama">Nama Member <span style="color: red">*</span></label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model.defer="pelangganBaru.nama" id="nama" required />
                </x-filament::input.wrapper>
                @error('pelangganBaru.nama')
                    <div class="text-sm" style="color: red">{{ $message }}</div>
                @enderror
            </div>
            <div>
                <label for="telepon">Telepon</label>
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model.defer="pelangganBaru.telepon" placeholder="Opsional" id="telepon" />
                </x-filament::input.wrapper>
            </div>
        </div>

        <div>
            <label for="alamat">Alamat</label>
            <textarea wire:model.defer="pelangganBaru.alamat" placeholder="Opsional" id="alamat" rows="3"
                    class="w-full rounded-lg border-gray-300 dark:border-gray-700 dark:bg-gray-900 text-sm focus:ring-primary-500 focus:border-primary-500"></textarea>
        </div>

        <div>
            <x-filament::button wire:click="simpanPelanggan" color="primary"
                class="w-full">Simpan</x-filament::button>
        </div>

        <div class="border rounded-md p-4" style="margin-top: 2rem;">
            <h3 class="text-lg font-semibold mb-2">Daftar Member</h3>
            <p class="text-sm text-gray-500 mb-4">Klik icon pensil untuk mengubah data member dan masukkan kata kunci
                pencarian data lalu tekan <strong>ENTER</strong>.</p>
            <div class="mb-4">
                <x-filament::input.wrapper>
                    <x-filament::input type="text" wire:model.lazy="searchPelanggan"
                        placeholder="Cari berdasarkan nama, telepon atau alamat" />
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
                        <th class="text-right">Saldo Kasbon</th>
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
                            <td class="text-right">
                                @if ($pelanggan->saldo_kasbon > 0)
                                    <span class="font-semibold text-danger-600 dark:text-danger-400">
                                        Rp {{ number_format($pelanggan->saldo_kasbon, 0, ',', '.') }}
                                    </span>
                                @else
                                    <span class="text-gray-400">Rp 0</span>
                                @endif
                            </td>
                            <td class="flex items-center justify-end space-x-2">
                                @if ($pelanggan->id != 1)
                                    <a href="{{ url('/admin/master/pelanggans/' . $pelanggan->id) }}"
                                        class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-primary-600 hover:bg-primary-50 dark:text-primary-400 dark:hover:bg-primary-900/20 transition"
                                        title="Bayar Kasbon">
                                        <x-heroicon-s-banknotes class="w-4 h-4" />
                                    </a>
                                    <x-filament::icon-button icon="heroicon-s-pencil"
                                        wire:click="editPelanggan({{ $pelanggan->id }})"
                                        style="margin-right: .4rem;" />
                                    <x-filament::icon-button icon="heroicon-s-trash" color="danger"
                                        x-on:click="
                                            if (confirm('Yakin ingin menghapus member ini?')) {
                                                $wire.hapusPelanggan({{ $pelanggan->id }});
                                            }
                                        " />
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center text-gray-500 py-4">Tidak ada data.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            <style>
                /* Modal member pagination */
                .mk-member-pagination p {
                    padding-right: 1.5rem;
                }
                .mk-member-pagination nav a,
                .mk-member-pagination nav button,
                .mk-member-pagination nav [wire\:click*="gotoPage"],
                .mk-member-pagination nav [wire\:click*="previousPage"],
                .mk-member-pagination nav [wire\:click*="nextPage"] {
                    min-width: 32px;
                    height: 32px;

                    display: inline-flex !important;
                    align-items: center;
                    justify-content: center;

                    border-radius: 6px;
                    border: 1px solid var(--mk-outline-variant);

                    background: var(--mk-surface-container-lowest);
                    color: var(--mk-on-surface);

                    text-decoration: none;
                    font-size: 13px;
                    font-weight: 500;
                }
                .mk-member-pagination nav [aria-current="page"] * {
                    background: var(--mk-primary) !important;
                    color: var(--mk-on-primary) !important;
                    border-color: var(--mk-primary) !important;
                }
            </style>
            <div class="mt-6 mk-member-pagination">
                {{ $pelanggans->links() }}
            </div>
        </div>

        {{-- <x-slot name="footer">
            <x-filament::button wire:click="simpanPelanggan" color="primary"
                class="w-full">Simpan</x-filament::button>
        </x-slot> --}}
    </x-filament::modal>

    <x-filament::modal id="modalPilihDiskon" width="lg">
        <x-slot name="heading">
            Pilih Kode Diskon
        </x-slot>

        <x-slot name="description">
            Klik salah satu kode diskon untuk mengisi otomatis ke kolom kode diskon.
            Diskon akan diterapkan setelah menekan tombol <strong>Pakai</strong>.
        </x-slot>

        <div class="space-y-2 max-h-72 overflow-y-auto">
            @forelse($daftarKodeDiskon as $diskon)
                <button wire:click="pilihKodeDiskon('{{ $diskon->kode }}')"
                    x-on:click="$dispatch('close-modal', { id: 'modalPilihDiskon' })"
                    class="relative w-full text-left rounded-xl p-1
                        hover:shadow-lg transition-all duration-200 border">
                    <div class="bg-transparent rounded-lg p-3 backdrop-blur-sm">
                        <div class="flex justify-between items-center">
                            <div>
                                <p class="text-xs text-gray-500 space-y-0.5">
                                    <span>
                                        <strong>{{ $diskon->nama_diskon }}</strong> (Kode: {{ $diskon->kode }})
                                    </span>

                                    <span class="block">
                                        @if ($diskon->tanggal_berakhir)
                                            Berlaku sampai {{ $diskon->tanggal_berakhir->format('d M Y') }}
                                        @else
                                            Berlaku tanpa batas waktu
                                        @endif
                                    </span>

                                    <span class="block">
                                        @if ($diskon->syarat_minimum_pembelian > 0)
                                            Min. pembelian Rp
                                            {{ number_format($diskon->syarat_minimum_pembelian, 0, ',', '.') }}
                                        @else
                                            Tanpa minimum pembelian
                                        @endif
                                    </span>

                                    @if ($diskon->keterangan)
                                        <span class="block italic text-gray-400">
                                            {{ $diskon->keterangan }}
                                        </span>
                                    @endif
                                </p>
                            </div>

                            <span class="text-md font-medium text-green-600">
                                @if ($diskon->tipe_diskon === 'persen')
                                    {{ $diskon->nilai_diskon }}%
                                @else
                                    Rp {{ number_format($diskon->nilai_diskon, 0, ',', '.') }}
                                @endif

                                @if ($diskon->tipe_diskon === 'persen' && $diskon->nilai_diskon >= 30)
                                    <x-filament::badge size="sm" color="danger">
                                        HOT
                                    </x-filament::badge>
                                @endif
                            </span>
                        </div>
                    </div>
                </button>
            @empty
                <p class="text-xs text-gray-500 text-center py-4">
                    Tidak ada kode diskon aktif
                </p>
            @endforelse
        </div>

        <x-slot name="footer">
            <x-filament::button color="gray" outlined
                x-on:click="$dispatch('close-modal', { id: 'modalPilihDiskon' })">
                Tutup
            </x-filament::button>
        </x-slot>
    </x-filament::modal>

    <x-filament::modal id="previewPembayaran" width="lg" close-on-click-away close-on-escape>
        <div class="space-y-4">
            <h2 class="text-lg font-bold text-center text-success-600">
                RINGKASAN PEMBAYARAN
            </h2>

            <div class="space-y-2 text-sm">
                {{-- Subtotal --}}
                <div class="flex justify-between">
                    <span class="text-gray-600 dark:text-gray-400">Subtotal</span>
                    <span class="font-medium text-gray-600 dark:text-gray-400">
                        Rp {{ number_format($subtotal ?? 0, 0, ',', '.') }}
                    </span>
                </div>

                {{-- Diskon Produk --}}
                @if (($total_diskon_produk ?? 0) > 0)
                    <div class="flex justify-between text-green-600 dark:text-green-400">
                        <span>Diskon Kuantitas</span>
                        <span>-Rp {{ number_format($total_diskon_produk, 0, ',', '.') }}</span>
                    </div>
                @endif

                {{-- Diskon Kode --}}
                @if ($kodeDiskonValid && ($total_diskon_kode ?? 0) > 0)
                    <div class="flex justify-between text-green-600 dark:text-green-400">
                        <span>Diskon Kode ({{ $kodeDiskonValid->kode }})</span>
                        <span>-Rp {{ number_format($total_diskon_kode, 0, ',', '.') }}</span>
                    </div>
                @endif

                {{-- Total Diskon --}}
                @if (!empty($total_diskon) && $total_diskon > 0)
                    <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-700">
                        <span class="font-medium">Total Diskon</span>
                        <span class="font-medium text-green-600 dark:text-green-400">
                            -Rp {{ number_format($total_diskon ?? 0, 0, ',', '.') }}
                        </span>
                    </div>
                @endif

                {{-- Total Akhir (Sebelum Pajak) --}}
                <div class="flex justify-between pt-2 border-t border-gray-200 dark:border-gray-700">
                    <span class="font-medium">Total Akhir</span>
                    <span class="font-semibold">
                        Rp {{ number_format($total_akhir ?? 0, 0, ',', '.') }}
                    </span>
                </div>

                {{-- Pajak PPN --}}
                @if (($nilai_pajak ?? 0) > 0)
                    <div class="flex justify-between text-orange-600 dark:text-orange-400">
                        <span>{{ $pajakPpn->nama }}</span>
                        <span>+Rp {{ number_format($nilai_pajak, 0, ',', '.') }}</span>
                    </div>
                @endif

                {{-- Grand Total --}}
                <div class="flex justify-between pt-3 border-t-2 border-gray-300 dark:border-gray-600">
                    <span class="text-lg font-bold">GRAND TOTAL</span>
                    <span class="text-lg font-bold text-primary-600">
                        Rp {{ number_format($grand_total ?? 0, 0, ',', '.') }}
                    </span>
                </div>

                {{-- Uang Dibayarkan --}}
                <div class="flex justify-between">
                    <span>Uang Dibayarkan</span>
                    <span class="font-medium text-gray-600 dark:text-gray-400">Rp
                        {{ number_format((float) ($this->uangDibayar ?? 0), 0, ',', '.') }}</span>
                </div>

                @if ($uangDibayar > 0)
                    <div
                        class="flex justify-between text-md font-semibold pt-2 border-t border-gray-200 dark:border-gray-700">
                        {{-- Label --}}
                        <span
                            class="
                            text-sm font-medium
                            {{ $statusPembayaran === 'lunas' ? 'text-dark-600 dark:text-dark-400' : 'text-danger-600 dark:text-danger-300' }}
                        ">
                            {{ $statusPembayaran === 'lunas' ? 'Kembalian' : 'Kurang Bayar' }}
                        </span>
                        <div class="flex flex-col items-end space-y-1">
                            {{-- Nominal --}}
                            <span
                                class="
                                text-2xl md:text-3xl font-black tracking-wide text-right break-all
                                {{ $statusPembayaran === 'lunas'
                                    ? 'text-primary-600 dark:text-primary-400'
                                    : 'text-danger-600 dark:text-danger-300' }}
                            ">
                                Rp
                                {{ number_format($statusPembayaran === 'lunas' ? $kembalian ?? 0 : $sisa_pembayaran ?? 0, 0, ',', '.') }}
                            </span>
                        </div>
                    </div>
                @endif
            </div>

            <div class="pt-4">
                {{-- Baris pertama: 2 tombol kiri-kanan --}}
                <div class="flex gap-3">
                    <x-filament::button class="w-full font-semibold font-lg" color="primary"
                        wire:click="prosesBayarDanSimpan">
                        Simpan & Kembali
                    </x-filament::button>

                    <x-filament::button class="w-full font-semibold font-lg" color="primary"
                        icon="heroicon-o-printer" wire:click="prosesBayarDanCetak">
                        Simpan & Cetak Struk
                    </x-filament::button>
                </div>

                {{-- Baris kedua: tombol kembali full width --}}
                <div class="mt-3">
                    <x-filament::button color="gray" class="w-full"
                        x-on:click="
                            window.dispatchEvent(
                                new CustomEvent('close-modal', { detail: { id: 'previewPembayaran' } })
                            )
                        ">
                        Kembali
                    </x-filament::button>
                </div>
            </div>
        </div>
    </x-filament::modal>

    <x-filament::modal id="confirmResetKeranjang" width="md" alignment="center">
        <x-slot name="heading">
            Kosongkan Keranjang Belanja
        </x-slot>

        <p class="text-sm text-gray-500 dark:text-gray-400">
            Apakah Anda yakin ingin mengosongkan semua produk dari keranjang belanja?
        </p>

        <x-slot name="footer">
            <div class="flex justify-end gap-3 w-full">
                <x-filament::button color="gray" outlined x-on:click="$dispatch('close-modal', { id: 'confirmResetKeranjang' })">
                    Batal
                </x-filament::button>

                <x-filament::button color="danger" wire:click="resetKeranjang" x-on:click="$dispatch('close-modal', { id: 'confirmResetKeranjang' })">
                    Ya, Kosongkan
                </x-filament::button>
            </div>
        </x-slot>
    </x-filament::modal>
