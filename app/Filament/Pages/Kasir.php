<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Produk;
use App\Models\MetodePembayaran;
use App\Models\Transaksi;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
use Filament\Notifications\Notification;
use Livewire\Component;
use Filament\Support\Enums\Alignment;
use Filament\Support\Enums\VerticalAlignment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class Kasir extends Page
{
    protected static ?string $navigationIcon = 'carbon-screen-map-set';

    protected static string $view = 'filament.pages.kasir';

    protected static ?string $navigationLabel = 'Kasir';

    protected static ?string $pluralModelLabel = 'Kasir';

    protected static ?string $label = 'Kasir';

    protected static ?string $title = '';

    protected static ?int $navigationSort = 8;

    public $cart = [];
    public $produkId;
    public $jumlah = 1;
    public $diskon = 0;
    public $metodePembayaranId;
    public $metodePembayarans = [];
    public $selectedProduk;

    public $uangDibayar = 0;

    protected $listeners = ['updateJumlahFromButton'];

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasRole('kasir'), 403);
        $this->metodePembayarans = MetodePembayaran::orderBy('id', 'asc')->get();
        $this->cart = [];
    }

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasRole('kasir');
    }

    public function updatedProdukId($value)
    {
        if(!empty($value)) {
            $this->selectedProduk = Produk::find($value);
        } else {
            $this->selectedProduk = null;
        }

        if (empty($this->jumlah)) {
            $this->jumlah = 1;
        }
    }

    public function tambahKeKeranjang()
    {
        $produk = Produk::find($this->produkId);

        if (!$produk) return;

        $this->validate([
            'produkId' => 'required|exists:produks,id',
        ]);

        // Cek apakah produk sudah ada di dalam cart
        $sudahAda = collect($this->cart)->contains('produk_id', $this->produkId);
        if ($sudahAda) {
            Notification::make()
                ->title('Produk sudah ada di keranjang!')
                ->warning()
                ->send();

            // Reset input agar bisa pilih ulang
            $this->produkId = null;
            $this->jumlah = 1;
            return;
        }

        // Cek apakah jumlah melebihi stok
        if ($this->jumlah > $produk->stok) {
            Notification::make()
                ->title('Jumlah melebihi stok! Sisa stok: ' . $produk->stok)
                ->danger()
                ->send();

            // Reset input
            $this->jumlah = 1;
            return;
        }

        $this->cart[] = [
            'produk_id' => $produk->id,
            'nama' => $produk->nama_produk,
            'gambar' => $produk->gambar ? asset('storage/' . $produk->gambar) : null,
            'stok' => $produk->stok,
            'harga' => $produk->harga_jual,
            'jumlah' => $this->jumlah,
            'subtotal' => $produk->harga_jual * $this->jumlah,
        ];

        // Reset input setelah berhasil ditambahkan
        $this->produkId = null;
        $this->jumlah = 1;

        $this->dispatch('fokus-produk');
        Notification::make()
            ->title('Produk berhasil ditambahkan ke keranjang!')
            ->success()
            ->send();
    }

    public function updateJumlah($index, $jumlahBaru)
    {
        if (!isset($this->cart[$index])) return;

        $produk = Produk::find($this->cart[$index]['produk_id']);
        if (!$produk) return;

        $jumlahBaru = (int) $jumlahBaru;

        // Ubah jika jumlah melebihi stok
        if ($jumlahBaru > $produk->stok) {
            Notification::make()
                ->title('Jumlah melebihi stok! Otomatis disesuaikan ke maksimal: ' . $produk->stok)
                ->warning()
                ->send();

            // Set ke maksimal stok
            $jumlahBaru = $produk->stok;
        }

        // Jika kurang dari 1, set ke 1
        if ($jumlahBaru < 1) {
            $jumlahBaru = 1;
        }

        // Update nilai input di cart dan input tampilan
        $this->cart[$index]['jumlah'] = $jumlahBaru;
        $this->cart[$index]['subtotal'] = $jumlahBaru * $produk->harga_jual;
    }

    public function getTotalItemDanQtyProperty()
    {
        $totalItem = count($this->cart); // jumlah item unik
        $totalQty = collect($this->cart)->sum('jumlah'); // total jumlah dari semua item

        return "{$totalItem} ({$totalQty})";
    }

    public function hapusItem($index)
    {
        if (isset($this->cart[$index])) {
            unset($this->cart[$index]);
            $this->cart = array_values($this->cart); // Reindex array
        }
    }

    public function getTotalProperty()
    {
        return collect($this->cart)->sum('subtotal');
    }

    public function getTotalSetelahDiskonProperty()
    {
        $total = $this->total;
        $diskon = $this->diskon;
        if ($diskon > 0) {
            return $total - ($total * ($diskon / 100));
        }
        return $total;
    }

    public function getUangDibayarFormattedProperty()
    {
        return 'Rp ' . number_format((int) $this->uangDibayar, 0, ',', '.');
    }

    public function getKembalianProperty()
    {
        return max(0, (int) $this->uangDibayar - $this->totalSetelahDiskon);
    }

    public function prosesBayarDanCetak()
    {
        if ($this->uangDibayar < $this->totalSetelahDiskon) {
            Notification::make()
                ->title('Jumlah uang tidak mencukupi!')
                ->danger()
                ->send();
            return;
        }

        $this->simpanTransaksi();
    }

    public function simpanTransaksi()
    {
        if (empty($this->cart)) {
            Notification::make()
                ->title('Keranjang kosong!')
                ->danger()
                ->send();
            return;
        }

        DB::beginTransaction();

        try {
            $kodeTransaksi = 'TRX-' . strtoupper(Str::random(8));

            $this->validate([
                'metodePembayaranId' => 'required|exists:metode_pembayarans,id',
            ]);

            $transaksi = Transaksi::create([
                'user_id' => Auth::id(),
                'diskon' => $this->diskon,
                'total_setelah_diskon' => $this->totalSetelahDiskon,
                'total_bayar' => $this->uangDibayar,
                'nota_transaksi' => $kodeTransaksi,
                'keterangan' => 'Transaksi kasir',
                // 'metode_pembayaran_id' => $this->metodePembayaranId,
                'metode_pembayaran_id' => $this->metodePembayaranId, // Default metode pembayaran, bisa diubah sesuai kebutuhan
            ]);

            foreach ($this->cart as $item) {
                $transaksi->detailTransaksi()->create([
                    'transaksi_id' => $transaksi->id,
                    'produk_id' => $item['produk_id'],
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $item['harga'],
                    'total_harga' => $item['subtotal'],
                ]);

                // Kurangi stok produk
                $produk = Produk::find($item['produk_id']);
                if ($produk) {
                    $produk->stok -= $item['jumlah'];
                    $produk->save();
                }
            }

            DB::commit();

            $this->reset(['cart', 'produkId', 'jumlah', 'selectedProduk', 'uangDibayar', 'diskon', 'metodePembayaranId']);
            $this->dispatch('resetForm');
            $this->dispatch('fokus-produk');

            Notification::make()
                ->title('Transaksi berhasil disimpan!')
                ->success()
                ->send();

            return redirect()->route('transaksi.cetak-struk', $transaksi->id);

        } catch (\Throwable $e) {
            DB::rollback();
            Log::error('Gagal simpan transaksi: ' . $e->getMessage());

            Notification::make()
                ->title('Gagal menyimpan transaksi!')
                ->danger()
                ->send();
        }
    }

    public function resetKeranjang()
    {
        $this->reset(['cart', 'produkId', 'jumlah', 'selectedProduk']);

        Notification::make()
            ->title('Keranjang dikosongkan.')
            ->success()
            ->send();
    }
}
