<?php

namespace App\Filament\Pages;

use App\Models\KodeDiskon;
use App\Models\MetodePembayaran;
use App\Models\PajakPpn;
use App\Models\Pelanggan;
use App\Models\PengaturanToko;
use App\Models\PengaturanPrinter;
use App\Models\Produk;
use App\Models\ShiftKerja;
use App\Models\Transaksi;
use App\Services\KasirThemeService;
use App\Services\TransaksiService;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\WithPagination;
use App\Traits\HasPrintStruk;

class Kasir extends Page
{
    use HasPageShield, WithPagination, HasPrintStruk;

    protected static ?string $navigationIcon = 'carbon-screen-map-set';

    protected static string $view = 'filament.pages.kasir';

    protected static ?string $navigationLabel = 'Kasir';

    protected static ?string $pluralModelLabel = 'Kasir';

    protected static ?string $label = 'Kasir';

    protected static ?string $title = 'Halaman Kasir';

    protected static ?int $navigationSort = 2;

    // Di dalam class Livewire kasir, inject service
    protected ?TransaksiService $transaksiService = null;
    protected ?KasirThemeService $kasirThemeService = null;

    public function getHeading(): string|Htmlable
    {
        return '';
    }

    // ============================================
    // PROPERTIES - CART & PRODUK
    // ============================================
    public $cart = [];

    public $produkId;

    public $jumlah = 1;

    public $selectedProduk;

    public $selectedSatuan = 'standar'; // New: satuan yang dipilih

    public $opsiSatuan = []; // New: opsi satuan untuk produk terpilih

    public $barcodeProduk = '';

    public bool $gunakanOpsiPilihanProduk = true;

    public bool $autoTambah = false;

    // ============================================
    // PROPERTIES - PEMBAYARAN
    // ============================================
    public $uangDibayar = 0;

    public $metodePembayaranId;

    public $metodePembayarans = [];

    // public $statusPembayaran = 'lunas'; // New: lunas, kasbon, cicilan
    public ?string $statusPembayaran = 'lunas';

    public $subtotal = 0;

    public $total_diskon_produk = 0;

    public $total_diskon_kode = 0;

    public $total_diskon = 0;

    public $total_akhir = 0;

    public $nilai_pajak = 0;

    public $grand_total = 0;

    public $kembalian = 0;

    public $sisa_pembayaran = 0;

    public $totalItemDanQty = '0 (0)';

    public $total_laba_kotor = 0;

    public $margin_rata_rata = 0;

    // ============================================
    // PROPERTIES - DISKON & PAJAK
    // ============================================
    public $diskon = 0; // Field lama (diskon persen) - keep untuk compatibility

    public $kodeDiskon = ''; // New: input kode diskon

    public $kodeDiskonValid = null; // New: object KodeDiskon jika valid

    public $gunakan_ppn = false; // New: checkbox PPN

    public $pajakPpn = null; // New: object PajakPpn jika digunakan

    // ============================================
    // PROPERTIES - TANGGAL TRANSAKSI
    // ============================================
    public ?string $tanggal_transaksi = null; // diisi di mount()

    // ============================================
    // PROPERTIES - SHIFT & PELANGGAN
    // ============================================
    public $shiftId; // New: shift kerja

    public $shifts = []; // New: list shift

    public $pelangganId;

    public $pelanggans = [];

    public $searchPelanggan = '';

    public $tipePrinter = 'local'; // Tipe koneksi printer: local / bluetooth

    public $daftarPelanggan = [];

    // ============================================
    // PROPERTIES - MODAL & UI
    // ============================================

    // Mobile adaptive — di-set saat mount() berdasarkan User-Agent
    public bool $isMobile = false;

    /** Mobile: tampilkan layar pembayaran fullscreen */
    public bool $showMobilePayment = false;

    public $showModalTambahPelanggan = false;

    public $editingPelangganId = null;

    public $pelangganBaru = [
        'nama' => '',
        'telepon' => '',
        'alamat' => '',
    ];

    protected $listeners = ['updateJumlahFromButton', 'auto-tambah-ke-keranjang' => 'tambahKeKeranjang', 'print-success' => 'onPrintSuccess', 'print-failed' => 'onPrintFailed'];

    // ============================================
    // MOUNT
    // ============================================
    public function mount(): void
    {
        // Deteksi mobile berdasarkan User-Agent (server-side, untuk routing view)
        $ua = request()->userAgent() ?? '';
        $this->isMobile = (bool) preg_match(
            '/Mobile|Android|iPhone|iPad|iPod|BlackBerry|IEMobile|Opera Mini/i',
            $ua
        );
        $this->tanggal_transaksi = now()->toDateString();

        // Load shift kerja
        if (! $this->shiftId) {
            $this->shiftId = ShiftKerja::orderBy('id')->value('id');
        }

        // Load daftar kode diskon aktif
        $this->daftarKodeDiskon = KodeDiskon::where('is_active', true)
            ->where(function ($q) {
                $q->whereNull('tanggal_berakhir')
                    ->orWhere('tanggal_berakhir', '>=', now());
            })
            ->orderBy('nama_diskon')
            ->get();

        // Load master data
        $this->metodePembayarans = MetodePembayaran::where('aktif', true) // TAMBAHKAN filter
            ->orderBy('nama_metode', 'desc') // UBAH ordering
            ->get();
        // $this->metodePembayarans = MetodePembayaran::orderBy('id', 'asc')->get();

        // Set default metode pembayaran ke yang cash (is_cash = true)
        $this->metodePembayaranId = $this->metodePembayarans->firstWhere('is_cash', true)?->id
            ?? $this->metodePembayarans->first()?->id;

        $this->shifts = ShiftKerja::active()->orderBy('nama_shift')->get();
        $this->muatPelanggans();

        // Set default
        $this->cart = [];
        $this->pelangganId = 1; // Umum

        // Load pajak aktif
        $this->pajakPpn = PajakPpn::getActive();

        // Load tipe printer dari database
        $pengaturanPrinter = PengaturanPrinter::first();
        $this->tipePrinter = $pengaturanPrinter->tipe_koneksi ?? 'local';

        // Load mode input produk dari pengaturan toko
        $pengaturanToko = PengaturanToko::first();
        $this->gunakanOpsiPilihanProduk = $pengaturanToko?->gunakan_opsi_pilihan_produk ?? true;

        // Hitung ulang total
        $this->hitungUlangTotal();
    }

    public function boot(KasirThemeService $kasirThemeService, TransaksiService $transaksiService): void
    {
        $this->kasirThemeService = $kasirThemeService;
        $this->transaksiService = $transaksiService;
    }

    public function getView(): string
    {
        // Mobile → selalu gunakan kasir-mobile, terlepas dari tema yang aktif
        if ($this->isMobile) {
            return 'filament.pages.kasir-mobile';
        }

        return $this->kasirThemeService?->resolveViewPath() ?? app(KasirThemeService::class)->resolveViewPath();
    }

    protected function getViewData(): array
    {
        return [
            'kasirTheme' => $this->kasirThemeService?->currentTheme() ?? app(KasirThemeService::class)->currentTheme(),
        ];
    }

    protected function resetProdukSelection(): void
    {
        $this->produkId = null;
        $this->selectedProduk = null;
        $this->opsiSatuan = [];
        $this->selectedSatuan = null;
        $this->jumlah = 1;
        $this->autoTambah = false;
        $this->barcodeProduk = '';
    }

    protected function loadSelectedProduk(Produk $produk): void
    {
        $this->selectedProduk = [
            'id' => $produk->id,
            'nama_produk' => $produk->nama_produk,
            'kode_produk' => $produk->kode_produk,
            'barcode' => $produk->barcode,
            'harga_jual' => $produk->harga_jual,
            'stok' => $produk->stok,
            'gambar' => $produk->gambar,
            'kategori' => [
                'nama_kategori' => $produk->kategoriProduk->nama_kategori ?? '',
            ],
            'has_harga_eceran' => $produk->has_harga_eceran,
            'has_diskon_kuantitas' => $produk->has_diskon_kuantitas,
            'nama_satuan' => $produk->satuanProduk->nama_satuan ?? '',
            'nama_satuan_terkecil' => $this->getNamaSatuanTerkecil($produk),
            'stok_display' => $this->getStokDisplay($produk),
        ];

        $this->opsiSatuan = $produk->opsi_satuan;
        $this->selectedSatuan = $this->opsiSatuan[0]['value'] ?? 'standar';
    }

    // ✅ TAMBAHAN BARU: Helper untuk resolve nama satuan terkecil
    private function getNamaSatuanTerkecil(Produk $produk): string
    {
        $default = $produk->satuanProduk->nama_satuan ?? '';

        if (! $produk->has_harga_eceran || ! $produk->hargaEceranAktif) {
            return $default;
        }

        $eceran = $produk->hargaEceranAktif;

        // Handle jika relasi hasMany (collection)
        if ($eceran instanceof \Illuminate\Database\Eloquent\Collection) {
            $eceran = $eceran->first();
        }

        return $eceran?->satuanEceran?->nama_satuan ?? $default;
    }

    // ✅ TAMBAHAN BARU: Helper untuk string stok display yang benar
    private function getStokDisplay(Produk $produk): string
    {
        $stok = $produk->stok ?? 0;
        $default = $produk->satuanProduk->nama_satuan ?? '';
        $terkecil = $this->getNamaSatuanTerkecil($produk);

        if (! $produk->has_harga_eceran || ! $produk->hargaEceranAktif) {
            return "{$stok} {$terkecil}";
        }

        $eceran = $produk->hargaEceranAktif;
        if ($eceran instanceof \Illuminate\Database\Eloquent\Collection) {
            $eceran = $eceran->first();
        }

        $isi = $eceran->isi_per_paket ?? $eceran->jumlah_per_paket ?? 0;

        if ($isi > 0 && $terkecil !== $default) {
            $stokPaket = floor($stok / $isi);

            return "{$stok} {$terkecil} ({$stokPaket} {$default})";
        }

        return "{$stok} {$terkecil}";
    }

    public function updatedProdukId($value)
    {
        if (! $value) {
            $this->resetProdukSelection();

            return;
        }

        $produk = Produk::with([
            'satuanProduk',
            'kategoriProduk',
            'hargaEceranAktif.satuanPaket',
            'hargaEceranAktif.satuanEceran',
        ])->find($value);

        if (! $produk) {
            $this->resetProdukSelection();

            return;
        }

        $this->loadSelectedProduk($produk);

        Log::debug('Opsi Satuan:', [
            'produk' => $produk->nama_produk,
            'has_harga_eceran' => $produk->has_harga_eceran,
            'opsi_satuan' => $this->opsiSatuan,
            'count' => count($this->opsiSatuan),
            'stok_display' => $this->selectedProduk['stok_display'],  // ✅
        ]);

        // DEFAULT QTY
        $this->jumlah = $this->jumlah ?: 1;

        // === LOGIKA KUNCI ===
        if (count($this->opsiSatuan) === 1) {
            $this->autoTambah = true;
            $this->dispatch('auto-tambah-ke-keranjang');
        } else {
            $this->autoTambah = false;
        }
    }

    public function handleBarcodeProduk(): void
    {
        $barcode = trim((string) $this->barcodeProduk);

        if ($barcode === '') {
            return;
        }

        $produk = Produk::with([
            'satuanProduk',
            'kategoriProduk',
            'hargaEceranAktif.satuanPaket',
            'hargaEceranAktif.satuanEceran',
        ])->where('is_active', true)
            ->where('barcode', $barcode)
            ->first();

        if (! $produk) {
            Notification::make()
                ->title('Produk tidak ditemukan!')
                ->body('Barcode tidak terdaftar pada produk aktif.')
                ->danger()
                ->send();

            $this->barcodeProduk = '';

            return;
        }

        $this->produkId = $produk->id;
        $this->loadSelectedProduk($produk);
        $this->jumlah = $this->jumlah ?: 1;

        // Jika produk punya lebih dari satu opsi satuan, kasir harus memilih
        // apakah pembelian paket atau eceran terlebih dahulu.
        if (count($this->opsiSatuan) === 1) {
            $this->autoTambah = true;
            $this->dispatch('auto-tambah-ke-keranjang');
        } else {
            $this->autoTambah = false;
            $this->selectedSatuan = null;
        }
    }

    // ============================================
    // TAMBAH KE KERANJANG (UPDATED)
    // ============================================
    public function tambahKeKeranjang()
    {
        $produk = Produk::with([
            'satuanProduk',
            'kategoriProduk',
            'hargaEceranAktif.satuanPaket',
            'hargaEceranAktif.satuanEceran',
        ])->find($this->produkId);

        if (! $produk) {
            return;
        }

        $this->validate([
            'produkId' => 'required|exists:produks,id',
            'jumlah' => 'required|integer|min:1',
        ]);

        // Hitung harga dengan fitur lengkap
        if (count($this->opsiSatuan) > 1 && empty($this->selectedSatuan)) {
            Notification::make()
                ->title('Pilih opsi pembelian dahulu!')
                ->body('Produk ini memiliki lebih dari 1 pilihan satuan (opsi pembelian). Silakan pilih salah satu opsi pembelian terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        $hasil = $produk->hitungHargaLengkap($this->jumlah, $this->selectedSatuan);

        if (isset($hasil['error'])) {
            Notification::make()
                ->title($hasil['error'])
                ->danger()
                ->send();

            return;
        }

        // Cek apakah produk adalah kategori "jasa"
        $isJasa = strtolower($produk->kategoriProduk->nama_kategori ?? '') === 'jasa';

        // ✅ Resolve nama satuan terkecil untuk pesan error
        $namaSatuanTerkecil = $this->getNamaSatuanTerkecil($produk);
        $stokDisplay = $this->getStokDisplay($produk);

        // Cek stok (qty_real untuk validasi stok)
        $itemIndex = collect($this->cart)->search(
            fn ($item) => $item['produk_id'] == $this->produkId &&
                $item['tipe_satuan'] == $this->selectedSatuan
        );

        $jumlahSebelumnya = $itemIndex !== false ? $this->cart[$itemIndex]['qty_real'] : 0;
        $jumlahTotalReal = $jumlahSebelumnya + $hasil['qty_real'];

        if (! $isJasa && $jumlahTotalReal > $produk->stok) {
            Notification::make()
                // ✅ Pesan dengan satuan yang BENAR
                ->title('Jumlah total melebihi stok!')
                ->body("Sisa stok: {$stokDisplay}")
                ->danger()
                ->send();

            $this->jumlah = 1;

            return;
        }

        if ($itemIndex !== false) {
            // Produk dengan satuan yang sama sudah ada, update jumlah
            $this->cart[$itemIndex]['jumlah'] += $this->jumlah;
            $this->cart[$itemIndex]['qty_real'] += $hasil['qty_real'];

            // Recalculate dengan qty baru
            $hasilUpdate = $produk->hitungHargaLengkap(
                $this->cart[$itemIndex]['jumlah'],
                $this->selectedSatuan
            );

            $this->cart[$itemIndex]['harga_satuan'] = $hasilUpdate['harga_satuan'];
            $this->cart[$itemIndex]['subtotal'] = $hasilUpdate['subtotal'];
            $this->cart[$itemIndex]['diskon_qty'] = $hasilUpdate['diskon'];
            $this->cart[$itemIndex]['total'] = $hasilUpdate['total_akhir'];
            $this->cart[$itemIndex]['diskon_kuantitas_id'] = $hasilUpdate['diskon_kuantitas']->id ?? null;

            // ✅ Update stok display
            $this->cart[$itemIndex]['stok_display'] = $stokDisplay;
            $this->cart[$itemIndex]['nama_satuan_terkecil'] = $namaSatuanTerkecil;
        } else {
            // Produk baru, tambahkan ke keranjang
            $this->cart[] = [
                'produk_id' => $produk->id,
                'nama' => $produk->nama_produk,
                'kode_produk' => $produk->kode_produk,
                'barcode' => $produk->barcode,
                'gambar' => $produk->gambar ? asset('storage/'.$produk->gambar) : null,
                'stok' => $produk->stok,

                // ✅ TAMBAHAN: Info stok dengan satuan yang benar
                'stok_display' => $stokDisplay,
                'nama_satuan_terkecil' => $namaSatuanTerkecil,

                // Satuan
                'satuan_id' => $hasil['satuan_id'],
                'nama_satuan' => $hasil['nama_satuan'],
                'tipe_satuan' => $hasil['tipe_satuan'],

                // Qty
                'jumlah' => $this->jumlah,
                'qty_real' => $hasil['qty_real'],

                // Harga & Diskon
                'harga_satuan' => $hasil['harga_satuan'],
                'subtotal' => $hasil['subtotal'],
                'diskon_qty' => $hasil['diskon'],
                'diskon_kuantitas_id' => $hasil['diskon_kuantitas']->id ?? null,
                'total' => $hasil['total_akhir'],

                // HPP & Laba (untuk preview)
                'hpp' => $hasil['hpp'],
                'laba_kotor' => $hasil['laba_kotor'],
                'margin_persen' => $hasil['margin_persen'],

                'kategori' => strtolower($produk->kategoriProduk->nama_kategori ?? ''),

                // Barang titipan (konsinyasi) — nilai per unit
                'is_titipan' => (bool) $produk->is_titipan,
                'penitipan_item_id' => $produk->penitipan_item_id,
                'keuntungan_toko' => $produk->is_titipan
                    ? ((float) $produk->harga_jual - (float) $produk->harga_beli)
                    : 0,
                'hak_penjual' => $produk->is_titipan ? (float) $produk->harga_beli : 0,
            ];
        }

        // Reset form
        $this->produkId = null;
        $this->jumlah = 1;
        $this->selectedProduk = null;
        $this->selectedSatuan = 'standar';
        $this->opsiSatuan = [];
        $this->barcodeProduk = '';

        // Validasi ulang kode diskon jika ada (karena subtotal berubah)
        if (! empty($this->kodeDiskon)) {
            $this->validateKodeDiskon();
        }

        $this->resetProdukSelection();

        $this->dispatch('reset-produk-select');
        $this->dispatch('fokus-produk');

        $this->hitungUlangTotal();

        Notification::make()
            ->title('Produk berhasil ditambahkan ke keranjang!')
            ->success()
            ->send();
    }

    // ============================================
    // UPDATE JUMLAH (UPDATED)
    // ============================================
    public function updateJumlah($index, $jumlahBaru)
    {
        if (! isset($this->cart[$index])) {
            return;
        }

        $produk = Produk::with([
            'satuanProduk',
            'kategoriProduk',
            'hargaEceranAktif.satuanPaket',
            'hargaEceranAktif.satuanEceran',
        ])->find($this->cart[$index]['produk_id']);

        if (! $produk) {
            return;
        }

        $jumlahBaru = (int) $jumlahBaru;
        $tipeSatuan = $this->cart[$index]['tipe_satuan'];

        // Cek apakah produk adalah kategori "jasa"
        $isJasa = strtolower($produk->kategoriProduk->nama_kategori ?? '') === 'jasa';

        // Minimal 1
        if ($jumlahBaru < 1) {
            $jumlahBaru = 1;
        }

        // Recalculate dengan qty baru
        $hasil = $produk->hitungHargaLengkap($jumlahBaru, $tipeSatuan);

        // ✅ Resolve satuan yang benar untuk pesan error
        $namaSatuanTerkecil = $this->getNamaSatuanTerkecil($produk);
        $stokDisplay = $this->getStokDisplay($produk);

        if (! $isJasa) {
            // Validasi stok
            if ($hasil['qty_real'] > $produk->stok) {
                Notification::make()
                    // ✅ Pesan dengan satuan yang BENAR
                    ->title('Jumlah melebihi stok! Otomatis disesuaikan.')
                    ->body("Sisa stok: {$stokDisplay}")
                    ->warning()
                    ->send();

                // Hitung max jumlah yang bisa dibeli
                if ($tipeSatuan === 'paket' && $produk->has_harga_eceran) {
                    $hargaEceran = $produk->hargaEceranAktif;
                    if ($hargaEceran instanceof \Illuminate\Database\Eloquent\Collection) {
                        $hargaEceran = $hargaEceran->first();
                    }
                    $isiPerPaket = $hargaEceran->isi_per_paket
                        ?? $hargaEceran->jumlah_per_paket
                        ?? 1;
                    $maxJumlah = floor($produk->stok / $isiPerPaket);
                } else {
                    $maxJumlah = $produk->stok;
                }

                $jumlahBaru = max(1, $maxJumlah);
                $hasil = $produk->hitungHargaLengkap($jumlahBaru, $tipeSatuan);
            }
        }

        // Update cart
        $this->cart[$index]['jumlah'] = $jumlahBaru;
        $this->cart[$index]['qty_real'] = $hasil['qty_real'];
        $this->cart[$index]['subtotal'] = $hasil['subtotal'];
        $this->cart[$index]['diskon_qty'] = $hasil['diskon'];
        $this->cart[$index]['total'] = $hasil['total_akhir'];
        $this->cart[$index]['diskon_kuantitas_id'] = $hasil['diskon_kuantitas']->id ?? null;
        $this->cart[$index]['laba_kotor'] = $hasil['laba_kotor'];
        $this->cart[$index]['margin_persen'] = $hasil['margin_persen'];

        // ✅ Update stok display
        $this->cart[$index]['stok_display'] = $stokDisplay;
        $this->cart[$index]['nama_satuan_terkecil'] = $namaSatuanTerkecil;

        $this->hitungUlangTotal();

        // Validasi ulang kode diskon
        if (! empty($this->kodeDiskon)) {
            $this->validateKodeDiskon();
        }
    }

    // ============================================
    // HAPUS ITEM
    // ============================================
    public function hapusItem($index)
    {
        if (isset($this->cart[$index])) {
            unset($this->cart[$index]);
            $this->cart = array_values($this->cart); // Reindex array
        }

        $this->hitungUlangTotal();

        // Validasi ulang kode diskon
        if (! empty($this->kodeDiskon)) {
            $this->validateKodeDiskon();
        }
    }

    // ============================================
    // KODE DISKON
    // ============================================
    public function validateKodeDiskon()
    {
        if (empty($this->kodeDiskon)) {
            $this->kodeDiskonValid = null;

            return;
        }

        $kode = KodeDiskon::where('kode', strtoupper($this->kodeDiskon))->first();

        if (! $kode) {
            $this->kodeDiskonValid = null;
            Notification::make()
                ->title('Kode diskon tidak ditemukan!')
                ->danger()
                ->send();

            return;
        }

        $subtotalProduk = $this->getSubtotalSetelahDiskonProduk();

        if (! $kode->isValid($subtotalProduk)) {
            $this->kodeDiskonValid = null;

            $reason = '';
            if (! $kode->is_active) {
                $reason = 'Kode tidak aktif.';
            } elseif ($kode->minimal_pembelian && $subtotalProduk < $kode->minimal_pembelian) {
                $reason = 'Minimal belanja Rp '.number_format($kode->minimal_pembelian, 0, ',', '.');
            } elseif ($kode->maksimal_penggunaan && $kode->jumlah_terpakai >= $kode->maksimal_penggunaan) {
                $reason = 'Kode sudah mencapai batas penggunaan.';
            } elseif ($kode->tanggal_mulai && now()->lt($kode->tanggal_mulai)) {
                $reason = 'Kode belum berlaku.';
            } elseif ($kode->tanggal_berakhir && now()->gt($kode->tanggal_berakhir)) {
                $reason = 'Kode sudah kadaluarsa.';
            }

            Notification::make()
                ->title('Kode diskon tidak valid!')
                ->body($reason)
                ->warning()
                ->send();

            return;
        }

        $this->kodeDiskonValid = $kode;

        $this->hitungUlangTotal();

        Notification::make()
            ->title('Kode diskon berhasil diterapkan!')
            ->body($kode->nama_diskon)
            ->success()
            ->send();
    }

    public function hapusKodeDiskon()
    {
        $this->kodeDiskon = '';
        $this->kodeDiskonValid = null;

        $this->hitungUlangTotal();
    }

    public function updatedGunakanPpn()
    {
        $this->hitungUlangTotal();
    }

    public function updatedUangDibayar($value)
    {
        $this->uangDibayar = (int) $value;
        $this->hitungUlangTotal();
    }

    public function updatedMetodePembayaranId($value)
    {
        // Mobile: tampil/sembunyikan tombol nominal cepat sesuai metode tunai
        $isCash = (bool) ($this->metodePembayarans->firstWhere('id', (int) $value)?->is_cash ?? false);
        $this->dispatch('toggle-cash-buttons', show: $isCash);
    }

    public function updatedStatusPembayaran($value)
    {
        // Jika pilih kasbon
        if ($value === 'kasbon') {

            // pelanggan umum (null atau ID 1)
            if (! $this->pelangganId || $this->pelangganId == 1) {

                // kembalikan ke lunas
                $this->statusPembayaran = 'lunas';

                Notification::make()
                    ->title('Kasbon tidak diizinkan')
                    ->body('Pelanggan umum tidak dapat melakukan pembayaran kasbon. Silakan pilih member / pelanggan terdaftar.')
                    ->danger()
                    ->persistent()
                    ->send();

                // (opsional) fokus ke pelanggan
                $this->dispatch('fokus-pelanggan');

                return;
            }
        }

        // tetap jalankan logika lama
        $this->hitungUlangTotal();
    }

    public $daftarKodeDiskon = [];

    public function pilihKodeDiskon(string $kode)
    {
        $this->kodeDiskon = $kode;
    }

    // ============================================
    // COMPUTED PROPERTIES - TOTAL
    // ============================================

    /**
     * Subtotal dari semua item (sebelum diskon apapun)
     */
    public function getSubtotalProperty()
    {
        return collect($this->cart)->sum('subtotal');
    }

    /**
     * Total diskon dari produk (diskon kuantitas)
     */
    public function getTotalDiskonProdukProperty()
    {
        return collect($this->cart)->sum('diskon_qty');
    }

    /**
     * Subtotal setelah diskon produk (sebelum diskon kode)
     */
    public function getSubtotalSetelahDiskonProduk()
    {
        return $this->subtotal - $this->total_diskon_produk;
    }

    /**
     * Total diskon dari kode voucher
     */
    public function getTotalDiskonKodeProperty()
    {
        if (! $this->kodeDiskonValid) {
            return 0;
        }

        return $this->kodeDiskonValid->hitungDiskon($this->getSubtotalSetelahDiskonProduk());
    }

    /**
     * Total semua diskon
     */
    public function getTotalDiskonProperty()
    {
        return $this->total_diskon_produk + $this->total_diskon_kode;
    }

    /**
     * Total setelah semua diskon (sebelum pajak)
     */
    public function getTotalAkhirProperty()
    {
        return $this->subtotal - $this->total_diskon;
    }

    /**
     * Nilai pajak (jika digunakan)
     */
    public function getNilaiPajakProperty()
    {
        if (! $this->gunakan_ppn || ! $this->pajakPpn) {
            return 0;
        }

        return $this->pajakPpn->hitungPajak($this->total_akhir);
    }

    /**
     * Grand Total (total + pajak)
     */
    public function getGrandTotalProperty()
    {
        return $this->total_akhir + $this->nilai_pajak;
    }

    /**
     * Kembalian
     */
    public function getKembalianProperty()
    {
        return max(0, (int) $this->uangDibayar - $this->grand_total);
    }

    /**
     * Sisa pembayaran (untuk kasbon)
     */
    public function getSisaPembayaranProperty()
    {
        if ($this->statusPembayaran === 'lunas') {
            return 0;
        }

        return max(0, $this->grand_total - (int) $this->uangDibayar);
    }

    /**
     * Total item dan qty (untuk display)
     */
    public function getTotalItemDanQtyProperty()
    {
        $totalItem = count($this->cart);
        $totalQty = collect($this->cart)->sum('jumlah');

        return "{$totalItem} ({$totalQty})";
    }

    /**
     * Total laba kotor
     */
    public function getTotalLabaKotorProperty()
    {
        return collect($this->cart)->sum('laba_kotor');
    }

    /**
     * Margin rata-rata
     */
    public function getMarginRataRataProperty()
    {
        if ($this->grand_total == 0) {
            return 0;
        }

        return ($this->total_laba_kotor / $this->grand_total) * 100;
    }

    // ============================================
    // FORMATTED VALUES (untuk display)
    // ============================================
    public function getUangDibayarFormattedProperty()
    {
        return 'Rp '.number_format((int) $this->uangDibayar, 0, ',', '.');
    }

    // ============================================
    // PROSES PEMBAYARAN
    // ============================================

    public function previewPembayaran()
    {
        $uangDibayar = (int) str_replace('.', '', $this->uangDibayar);

        if ($this->statusPembayaran === 'lunas' && $uangDibayar < $this->grand_total) {
            Notification::make()
                ->title('Jumlah uang tidak mencukupi!')
                ->danger()
                ->send();

            return;
        }

        if (empty($this->cart)) {
            Notification::make()
                ->title('Keranjang kosong!')
                ->danger()
                ->send();

            return;
        }
    }

    public function prosesBayarDanCetak()
    {
        if ($this->statusPembayaran === 'lunas' && $this->uangDibayar < $this->grand_total) {
            Notification::make()->title('Jumlah uang tidak mencukupi!')->danger()->send();
            return;
        }

        if ($this->hasActivePrintTerminal()) {
            $transaksi = $this->simpanTransaksi();

            if ($transaksi instanceof \App\Models\Transaksi) {
                $this->printStruk($transaksi);
            }

            return;
        }

        if ($this->tipePrinter === 'bluetooth') {
            $this->prosesBayarDanCetakBluetooth();
            return;
        }

        $transaksi = $this->simpanTransaksi();
        if ($transaksi instanceof \App\Models\Transaksi) {
            $this->printStruk($transaksi); // ← pakai method dari trait
        }
    }

    public function prosesBayarDanCetakBluetooth()
    {
        if ($this->statusPembayaran === 'lunas' && $this->uangDibayar < $this->grand_total) {
            Notification::make()
                ->title('Jumlah uang tidak mencukupi!')
                ->danger()
                ->send();

            return;
        }

        $transaksi = $this->simpanTransaksi('bayardancetakbluetooth');

        if ($transaksi instanceof \App\Models\Transaksi) {
            // Dispatch event ke browser untuk cetak via Bluetooth
            $this->dispatch('cetak-struk-bluetooth', transaksiId: $transaksi->id);

            Notification::make()
                ->title('Transaksi berhasil! Mencetak via Bluetooth...')
                ->success()
                ->send();
        }
    }

    public function prosesBayarDanSimpan()
    {
        $uangDibayar = (int) str_replace('.', '', $this->uangDibayar);

        if ($this->statusPembayaran === 'lunas' && $uangDibayar < $this->grand_total) {
            Log::warning('Pembayaran tidak mencukupi', [
                'uang_dibayar' => $uangDibayar,
                'grand_total' => $this->grand_total,
                'status_pembayaran' => $this->statusPembayaran,
            ]);

            Notification::make()
                ->title('Jumlah uang tidak mencukupi!')
                ->danger()
                ->send();

            return;
        }

        $transaksi = $this->simpanTransaksi('bayardansimpan');

        if ($transaksi instanceof \App\Models\Transaksi) {
            return redirect(request()->header('Referer'));
        }
    }

    // ============================================
    // SIMPAN TRANSAKSI (UPDATED LENGKAP)
    // ============================================
    public function simpanTransaksi()
    {
        if (empty($this->cart)) {
            Notification::make()
                ->title('Keranjang kosong!')
                ->danger()
                ->send();

            return;
        }

        if (! $this->shiftId) {
            Notification::make()
                ->title('Shift kerja belum dipilih')
                ->body('Silahkan pilih shift kerja terlebih dahulu.')
                ->warning()
                ->persistent()
                ->send();

            return;
        }

        if (! $this->statusPembayaran) {
            Notification::make()
                ->title('Status pembayaran belum dipilih')
                ->body('Silahkan pilih status pembayaran terlebih dahulu.')
                ->warning()
                ->persistent()
                ->send();

            return;
        }

        if (! $this->metodePembayaranId) {
            Notification::make()
                ->title('Metode pembayaran belum dipilih')
                ->body('Silahkan pilih metode pembayaran dahulu.')
                ->warning()
                ->persistent()
                ->send();
            $this->dispatch('fokus-metode-pembayaran');

            return;
        }

        DB::beginTransaction();

        try {
            // Generate kode transaksi
            $kodeTransaksi = Transaksi::generateKodeTransaksi($this->tanggal_transaksi);

            // Validasi
            $this->validate([
                'metodePembayaranId' => 'required|exists:metode_pembayarans,id',
                'pelangganId' => 'nullable|exists:pelanggans,id',
                'statusPembayaran' => 'required|in:lunas,kasbon,cicilan',
                'shiftId' => 'required|exists:shift_kerja,id',
            ]);

            // Hitung total bayar sebenarnya
            // $totalBayar = $this->statusPembayaran === 'lunas'
            //     ? $this->grand_total
            //     : (int) $this->uangDibayar;

            $totalBayar = (int) $this->uangDibayar;

            // 📦 SIAPKAN DATA HEADER
            $headerData = [
                'user_id' => Auth::id(),
                'pelanggan_id' => $this->pelangganId,
                'metode_pembayaran_id' => $this->metodePembayaranId,
                'kode_diskon_id' => $this->kodeDiskonValid->id ?? null,
                'shift_id' => $this->shiftId,
                'pajak_ppn_id' => $this->gunakan_ppn ? $this->pajakPpn->id : null,

                // Field lama (tetap diisi untuk compatibility)
                'diskon' => 0,
                'total_setelah_diskon' => $this->total_akhir,
                'total_bayar' => $totalBayar,

                // Field baru
                'subtotal' => $this->subtotal,
                'total_diskon_produk' => $this->total_diskon_produk,
                'total_diskon_kode' => $this->total_diskon_kode,
                'total_diskon' => $this->total_diskon,
                'nilai_pajak' => $this->nilai_pajak,
                'grand_total' => $this->grand_total,
                'total_titipan' => (float) collect($this->cart)->where('is_titipan', true)->sum('total'),
                'kembalian' => $this->statusPembayaran === 'lunas' ? $this->kembalian : 0,
                'sisa_pembayaran' => $this->sisa_pembayaran,

                'nota_transaksi' => $kodeTransaksi,
                'tanggal_transaksi' => \Carbon\Carbon::parse($this->tanggal_transaksi)->setTimeFrom(now()),
                'status_pembayaran' => $this->statusPembayaran,
                'keterangan' => 'Transaksi kasir',
                'status_transaksi' => 'selesai',
            ];

            // 📦 SIAPKAN DATA DETAILS
            $detailsData = [];

            foreach ($this->cart as $item) {
                // SESUDAH: ✅
                $produk = Produk::with([
                    'satuanProduk',
                    'kategoriProduk',
                    'hargaEceranAktif.satuanEceran',
                ])->find($item['produk_id']);

                if (! $produk) {
                    throw new \Exception("Produk tidak ditemukan: {$item['nama']}");
                }

                $isJasa = strtolower($produk->kategoriProduk->nama_kategori ?? '') === 'jasa';
                $isTitipan = (bool) ($item['is_titipan'] ?? false) || (bool) $produk->is_titipan;

                Log::info('Processing cart item untuk transaksi', [
                    'produk' => $produk->nama_produk,
                    'jumlah' => $item['jumlah'],
                    'tipe_satuan' => $item['tipe_satuan'],
                    'satuan_id' => $item['satuan_id'],
                    'qty_real' => $item['qty_real'],
                    'is_jasa' => $isJasa,
                    'is_titipan' => $isTitipan,
                ]);

                // === KONVERSI QTY KE SATUAN TERKECIL ===
                $qtyTerkecil = $produk->konversiKeSatuanTerkecil(
                    $item['jumlah'],
                    $item['satuan_id']
                );

                Log::info('Konversi satuan untuk FIFO', [
                    'jumlah_input' => $item['jumlah'],
                    'satuan_id_input' => $item['satuan_id'],
                    'qty_terkecil' => $qtyTerkecil,
                    'qty_real_cart' => $item['qty_real'],
                ]);

                // === VALIDASI STOK (untuk non-jasa & non-titipan) ===
                // Barang titipan tidak melewati FIFO/stok_masuks; stok divalidasi
                // di hook DetailTransaksi berdasarkan sisa item titipan.
                if (! $isJasa && ! $isTitipan) {
                    $stokTersedia = \App\Models\StokMasuk::where('produk_id', $produk->id)
                        ->hasStock()
                        ->sum('sisa_terkecil');

                    if ($stokTersedia < $qtyTerkecil) {
                        // ✅ Pesan error dengan satuan yang BENAR
                        $namaSatuanTerkecil = $this->getNamaSatuanTerkecil($produk);

                        throw new \Exception(
                            "Stok tidak cukup untuk {$produk->nama_produk}. ".
                                "Dibutuhkan: {$qtyTerkecil} {$namaSatuanTerkecil}, ".
                                "Tersedia: {$stokTersedia} {$namaSatuanTerkecil}"
                        );
                    }
                }

                // Tambahkan ke array details
                $detailsData[] = [
                    'produk_id' => $produk->id,

                    // Barang titipan (konsinyasi) — total per baris (x qty)
                    'is_titipan' => $isTitipan,
                    'penitipan_item_id' => $isTitipan ? ($item['penitipan_item_id'] ?? $produk->penitipan_item_id) : null,
                    'keuntungan_toko' => $isTitipan ? ((float) ($item['keuntungan_toko'] ?? 0) * (int) $item['jumlah']) : 0,
                    'hak_penjual' => $isTitipan ? ((float) ($item['hak_penjual'] ?? 0) * (int) $item['jumlah']) : 0,

                    // Snapshot produk
                    'nama_produk' => $item['nama'],
                    'kode_produk' => $item['kode_produk'],
                    'barcode' => $item['barcode'],

                    // Satuan
                    'satuan_id' => $item['satuan_id'],
                    'nama_satuan' => $item['nama_satuan'],
                    'tipe_satuan' => $item['tipe_satuan'],

                    // Qty
                    'jumlah' => $item['jumlah'],
                    'qty_real' => $item['qty_real'],
                    'qty_terkecil' => $qtyTerkecil,

                    // Harga & Diskon
                    'harga_satuan' => $item['harga_satuan'],
                    'nilai_diskon_per_item' => $item['diskon_qty'] / max(1, $item['jumlah']),
                    'diskon_kuantitas_id' => $item['diskon_kuantitas_id'],

                    // Total
                    'subtotal' => $item['subtotal'],
                    'total_diskon' => $item['diskon_qty'],
                    'total_akhir' => $item['total'],
                    'total_harga' => $item['total'],

                    // HPP & Laba (akan diupdate via observer)
                    'harga_beli_avg' => 0,
                    'total_hpp' => 0,
                    'laba_kotor' => 0,
                    'margin_persen' => 0,
                ];
            }

            // 🚀 PANGGIL SERVICE (semua proses + jurnal di sini)
            $transaksi = $this->transaksiService->buatTransaksi($headerData, $detailsData);

            // Update jumlah terpakai kode diskon
            if ($this->kodeDiskonValid) {
                $this->kodeDiskonValid->increment('jumlah_terpakai');
            }

            // === BARANG TITIPAN: catat bagi hasil & jurnal utang titipan ===
            $transaksi->load('detailTransaksi');
            $titipanDetails = $transaksi->detailTransaksi->where('is_titipan', true);

            if ($titipanDetails->isNotEmpty()) {
                $totalKeuntunganToko = (float) $titipanDetails->sum('keuntungan_toko');

                // 1) Keuntungan toko diakui real-time sebagai Pemasukan Bagi Hasil.
                //    Hook Pemasukan otomatis menjurnal Dr Kas / Cr Pendapatan Bagi Hasil (402).
                if ($totalKeuntunganToko > 0) {
                    \App\Models\Pemasukan::create([
                        'tipe_pemasukan' => 'bagi_hasil',
                        'tanggal' => $transaksi->tanggal_transaksi,
                        'jumlah' => $totalKeuntunganToko,
                        'keterangan' => 'Bagi hasil penjualan barang titipan - Nota ' . $transaksi->nota_transaksi,
                        'user_id' => Auth::id(),
                        'is_saldo_awal' => false,
                    ]);
                }

                // 2) Hak penjual dicatat sebagai Utang Titipan (Dr Kas / Cr 202).
                app(\App\Services\JurnalService::class)->penjualanTitipan($transaksi);
            }

            // Jika kasbon, create pembayaran pertama
            if ($this->statusPembayaran !== 'lunas' && $totalBayar > 0) {
                $transaksi->pembayaranKasbon()->create([
                    'pelanggan_id' => $this->pelangganId,
                    'jumlah_bayar' => $totalBayar,
                    'metode_pembayaran_id' => $this->metodePembayaranId,
                    'user_id' => Auth::id(),
                    'shift_id' => $this->shiftId,
                    'status' => 'sebagian',
                    'catatan' => 'Pembayaran pertama',
                    'tanggal_bayar' => now(),
                ]);
            }

            // Tambahkan sisa_pembayaran ke saldo_kasbon pelanggan
            // (hanya jika ada sisa yang belum dilunasi)
            if ($this->statusPembayaran !== 'lunas' && $this->sisa_pembayaran > 0 && $this->pelangganId) {
                \App\Models\Pelanggan::where('id', $this->pelangganId)
                    ->increment('saldo_kasbon', $this->sisa_pembayaran);
            }

            DB::commit();

            Log::info('Transaksi berhasil disimpan dengan jurnal', [
                'transaksi_id' => $transaksi->id,
                'kode' => $kodeTransaksi,
                'total_items' => count($this->cart),
                'total_hpp' => $transaksi->detailTransaksi->sum('total_hpp'),
            ]);

            $this->resetFormKasir();

            Notification::make()
                ->title('Transaksi berhasil disimpan!')
                ->body("Kode: {$kodeTransaksi}")
                ->success()
                ->send();

            return $transaksi;
        } catch (\Throwable $e) {
            DB::rollback();

            Log::error('Gagal simpan transaksi kasir', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'cart' => $this->cart,
            ]);

            Notification::make()
                ->title('Gagal menyimpan transaksi!')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();

            return null;
        }
    }

    // ============================================
    // RESET & HELPER
    // ============================================
    public function selesaiTransaksi()
    {
        $this->resetFormKasir();
    }

    public function resetFormKasir()
    {
        $this->cart = [];
        $this->produkId = null;
        $this->jumlah = 1;
        $this->selectedProduk = null;
        $this->selectedSatuan = 'standar';
        $this->opsiSatuan = [];
        $this->barcodeProduk = '';
        $this->uangDibayar = 0;
        $this->diskon = 0;
        $this->kodeDiskon = '';
        $this->kodeDiskonValid = null;
        $this->gunakan_ppn = false;
        $this->statusPembayaran = 'lunas';
        $this->showMobilePayment = false;
        $this->metodePembayaranId = $this->metodePembayarans->firstWhere('is_cash', true)?->id
            ?? $this->metodePembayarans->first()?->id;

        // Recalculate all computed totals so UI shows zeros
        $this->hitungUlangTotal();

        $this->dispatch('resetForm');
        $this->dispatch('fokus-produk');
        $this->dispatch('close-modal', id: 'previewPembayaran');
    }

    public function resetKeranjang()
    {
        $this->reset([
            'cart',
            'produkId',
            'jumlah',
            'selectedProduk',
            'selectedSatuan',
            'opsiSatuan',
            'kodeDiskon',
            'kodeDiskonValid',
            'barcodeProduk',
            'uangDibayar',
        ]);

        // Recalculate all computed totals so UI shows zeros
        $this->hitungUlangTotal();

        $this->dispatch('resetForm');
        $this->dispatch('fokus-produk');

        Notification::make()
            ->title('Keranjang dikosongkan.')
            ->success()
            ->send();
    }

    public function hitungUlangTotal()
    {
        // Subtotal
        $this->subtotal = collect($this->cart)->sum('subtotal');

        // Total diskon produk
        $this->total_diskon_produk = collect($this->cart)->sum('diskon_qty');

        // Barang titipan dijual pada harga tetap: dikecualikan dari diskon kode & PPN,
        // tetapi tetap masuk grand total (pelanggan membayar satu total).
        $totalTitipan = (float) collect($this->cart)->where('is_titipan', true)->sum('total');

        // Basis diskon kode = hanya produk toko (setelah diskon kuantitas produk)
        $subtotalTokoSetelahDiskonProduk = (float) collect($this->cart)
            ->where('is_titipan', false)
            ->sum('total');

        $this->total_diskon_kode = 0;
        if ($this->kodeDiskonValid) {
            $this->total_diskon_kode = $this->kodeDiskonValid->hitungDiskon($subtotalTokoSetelahDiskonProduk);
        }

        // Total diskon
        $this->total_diskon = $this->total_diskon_produk + $this->total_diskon_kode;

        // Total akhir produk toko (setelah semua diskon)
        $tokoAkhir = $subtotalTokoSetelahDiskonProduk - $this->total_diskon_kode;

        // Total akhir keseluruhan (toko + titipan)
        $this->total_akhir = $tokoAkhir + $totalTitipan;

        // Nilai pajak (hanya atas produk toko)
        $this->nilai_pajak = 0;
        if ($this->gunakan_ppn && $this->pajakPpn) {
            $this->nilai_pajak = $this->pajakPpn->hitungPajak($tokoAkhir);
        }

        // Grand total
        $this->grand_total = $this->total_akhir + $this->nilai_pajak;

        // Kembalian
        $this->kembalian = max(0, (int) $this->uangDibayar - $this->grand_total);

        // Sisa pembayaran
        if ($this->statusPembayaran === 'lunas') {
            $this->sisa_pembayaran = 0;
        } else {
            $this->sisa_pembayaran = max(0, $this->grand_total - (int) $this->uangDibayar);
        }

        // Total item dan qty
        $totalItem = count($this->cart);
        $totalQty = collect($this->cart)->sum('jumlah');
        $this->totalItemDanQty = "{$totalItem} ({$totalQty})";

        // Laba
        $this->total_laba_kotor = collect($this->cart)->sum('laba_kotor');

        if ($this->grand_total > 0) {
            $this->margin_rata_rata = ($this->total_laba_kotor / $this->grand_total) * 100;
        } else {
            $this->margin_rata_rata = 0;
        }
    }

    // ============================================
    // PELANGGAN MANAGEMENT
    // ============================================
    public function muatPelanggans()
    {
        $this->pelanggans = Pelanggan::orderByRaw('id = 1 desc, id')->get();
    }

    public function tambahPelanggan()
    {
        $this->reset('pelangganBaru');
        $this->dispatch('open-modal', id: 'showModalTambahPelanggan');
    }

    public function updatingSearchPelanggan()
    {
        $this->resetPage();
    }

    public function daftarPelanggan()
    {
        return Pelanggan::query()
            ->when($this->searchPelanggan, function ($query) {
                $query->whereRaw('nama ILIKE ?', ["%{$this->searchPelanggan}%"])
                    ->orWhereRaw('telepon ILIKE ?', ["%{$this->searchPelanggan}%"])
                    ->orWhereRaw('alamat ILIKE ?', ["%{$this->searchPelanggan}%"]);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(5);
    }

    public function simpanPelanggan()
    {
        $this->validate([
            'pelangganBaru.nama' => 'required|string|max:255',
            'pelangganBaru.telepon' => 'nullable|string|max:20',
            'pelangganBaru.alamat' => 'nullable|string',
        ], [
            'pelangganBaru.nama.required' => 'Nama pelanggan tidak boleh kosong!',
            'pelangganBaru.nama.max' => 'Nama maksimal 255 karakter ya!',
        ]);

        if (isset($this->editingPelangganId)) {
            $pelanggan = Pelanggan::find($this->editingPelangganId);

            if (! $pelanggan) {
                Notification::make()
                    ->title('Member tidak ditemukan!')
                    ->danger()
                    ->send();

                return;
            }

            $pelanggan->update($this->pelangganBaru);
            $message = 'Data member diperbarui.';
        } else {
            Pelanggan::create($this->pelangganBaru);
            $message = 'Member baru berhasil ditambahkan.';
        }

        $this->reset(['pelangganBaru', 'editingPelangganId', 'showModalTambahPelanggan']);
        $this->muatPelanggans();

        Notification::make()
            ->title($message)
            ->success()
            ->send();
    }

    public function hapusPelanggan($id)
    {
        Pelanggan::findOrFail($id)->delete();
        $this->muatPelanggans();

        Notification::make()
            ->title('Data member berhasil dihapus.')
            ->success()
            ->send();
    }

    public function editPelanggan($id)
    {
        $pelanggan = Pelanggan::findOrFail($id);
        $this->pelangganBaru = [
            'nama' => $pelanggan->nama,
            'telepon' => $pelanggan->telepon,
            'alamat' => $pelanggan->alamat,
        ];
        $this->editingPelangganId = $pelanggan->id;
        $this->showModalTambahPelanggan = true;
    }
}
