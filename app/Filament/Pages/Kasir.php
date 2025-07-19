<?php

namespace App\Filament\Pages;

use Filament\Pages\Page;
use App\Models\Produk;
use App\Models\MetodePembayaran;
use App\Models\Pelanggan;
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
use Livewire\WithPagination;

class Kasir extends Page
{
    use WithPagination;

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
    public $pelangganId;

    public $uangDibayar = 0;

    public $metodeSimpanTransaksi;

    protected $listeners = ['updateJumlahFromButton'];

    public $pelangganBaru = [
        'nama' => '',
        'telepon' => '',
        'alamat' => '',
    ];

    public $pelanggans = [];
    public $searchPelanggan = '';
    public $daftarPelanggan = [];
    public $showModalTambahPelanggan = false;
    public $editingPelangganId = null;

    public function mount(): void
    {
        abort_unless(auth()->user()?->hasRole('kasir'), 403);
        $this->metodePembayarans = MetodePembayaran::orderBy('id', 'asc')->get();
        $this->cart = [];
        $this->muatPelanggans();
        $this->pelangganId = 1;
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

        // Cek apakah produk adalah kategori "jasa"
        $isJasa = strtolower($produk->kategoriProduk->nama_kategori ?? '') === 'jasa';

        // Cek apakah jumlah melebihi stok total (termasuk yang sudah ada)
        $itemIndex = collect($this->cart)->search(fn ($item) => $item['produk_id'] == $this->produkId);
        $jumlahSebelumnya = $itemIndex !== false ? $this->cart[$itemIndex]['jumlah'] : 0;
        $jumlahTotal = $jumlahSebelumnya + $this->jumlah;

        if (!$isJasa && $jumlahTotal > $produk->stok) {
            Notification::make()
                ->title('Jumlah total melebihi stok! Sisa stok: ' . $produk->stok)
                ->danger()
                ->send();

            $this->jumlah = 1;
            return;
        }

        if ($itemIndex !== false) {
            // Produk sudah ada, update jumlah & subtotal
            $this->cart[$itemIndex]['jumlah'] += $this->jumlah;
            $this->cart[$itemIndex]['subtotal'] = $this->cart[$itemIndex]['jumlah'] * $produk->harga_jual;
        } else {
            // Produk baru, tambahkan ke keranjang
            $this->cart[] = [
                'produk_id' => $produk->id,
                'nama' => $produk->nama_produk,
                'gambar' => $produk->gambar ? asset('storage/' . $produk->gambar) : null,
                'stok' => $produk->stok,
                'harga' => $produk->harga_jual,
                'jumlah' => $this->jumlah,
                'subtotal' => $produk->harga_jual * $this->jumlah,
                'kategori' => strtolower($produk->kategoriProduk->nama_kategori ?? ''),
            ];
        }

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

        // Cek apakah produk adalah kategori "jasa"
        $isJasa = strtolower($produk->kategoriProduk->nama_kategori ?? '') === 'jasa';

        if (!$isJasa) {
            // Batas maksimum tetap stok
            if ($jumlahBaru > $produk->stok) {
                Notification::make()
                    ->title('Jumlah melebihi stok! Otomatis disesuaikan ke maksimal: ' . $produk->stok)
                    ->warning()
                    ->send();

                $jumlahBaru = $produk->stok;
            }

            // Minimal tetap 1
            if ($jumlahBaru < 1) {
                $jumlahBaru = 1;
            }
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

        $this->simpanTransaksi('bayardancetak');
    }

    public function prosesBayarDanSimpan()
    {
        if ($this->uangDibayar < $this->totalSetelahDiskon) {
            Notification::make()
                ->title('Jumlah uang tidak mencukupi!')
                ->danger()
                ->send();
            return;
        }

        $this->simpanTransaksi('bayardansimpan');
    }

    public function simpanTransaksi($metodeSimpanTransaksi)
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
                'pelangganId' => 'nullable|exists:pelanggans,id',
            ]);

            $transaksi = Transaksi::create([
                'user_id' => Auth::id(),
                'diskon' => $this->diskon,
                'total_setelah_diskon' => $this->totalSetelahDiskon,
                'total_bayar' => $this->uangDibayar,
                'nota_transaksi' => $kodeTransaksi,
                'keterangan' => 'Transaksi kasir',
                'metode_pembayaran_id' => $this->metodePembayaranId,
                'pelanggan_id' => $this->pelangganId,
            ]);

            foreach ($this->cart as $item) {
                $produk = Produk::find($item['produk_id']);
                if (! $produk) {
                    throw new \Exception("Produk tidak ditemukan.");
                }

                $isJasa = strtolower($produk->kategoriProduk->nama_kategori ?? '') === 'jasa';

                // Buat detail transaksi
                $detail = $transaksi->detailTransaksi()->create([
                    'produk_id' => $produk->id,
                    'jumlah' => $item['jumlah'],
                    'harga_satuan' => $item['harga'],
                    'total_harga' => $item['subtotal'],
                ]);

                if (! $isJasa) {
                    // FIFO dari stok masuk
                    $sisa = $item['jumlah'];
                    $stokMasuks = $produk->stokMasuk()
                        ->where('sisa_jumlah', '>', 0)
                        ->orderBy('tanggal_masuk')
                        ->lockForUpdate()
                        ->get();

                    foreach ($stokMasuks as $stok) {
                        if ($sisa <= 0) break;

                        $pakai = min($stok->sisa_jumlah, $sisa);

                        $detail->fifoDetails()->create([
                            'stok_masuk_id' => $stok->id,
                            'jumlah' => $pakai,
                            'harga_beli' => $stok->harga_beli ?? $produk->harga_beli,
                        ]);

                        $stok->decrement('sisa_jumlah', $pakai);
                        $sisa -= $pakai;
                    }

                    if ($sisa > 0) {
                        throw new \Exception("Stok produk '{$produk->nama_produk}' tidak mencukupi.");
                    }

                    // Kurangi stok total produk (opsional, jika kamu masih simpan di kolom `stok`)
                    $produk->decrement('stok', $item['jumlah']);
                }
            }

            DB::commit();

            $this->resetFormKasir();

            Notification::make()
                ->title('Transaksi berhasil disimpan!')
                ->success()
                ->send();

            if($metodeSimpanTransaksi === 'bayardancetak'){
                return redirect()->route('transaksi.cetak-struk', $transaksi->id);
            }else{
                return redirect(request()->header('Referer'));
            }

        } catch (\Throwable $e) {
            DB::rollback();
            Log::error('Gagal simpan transaksi: ' . $e->getMessage());

            Notification::make()
                ->title('Gagal menyimpan transaksi!')
                ->danger()
                ->send();
        }
    }

    public function resetFormKasir()
    {
        $this->cart = [];
        $this->produkId = null;
        $this->jumlah = 1;
        $this->selectedProduk = null;
        $this->uangDibayar = 0;
        $this->diskon = 0;
        $this->metodePembayaranId = null;

        $this->dispatch('resetForm');
        $this->dispatch('fokus-produk');

        $this->dispatch('close-modal', id: 'modalPembayaran');
    }

    public function resetKeranjang()
    {
        $this->reset(['cart', 'produkId', 'jumlah', 'selectedProduk']);

        Notification::make()
            ->title('Keranjang dikosongkan.')
            ->success()
            ->send();
    }

    // Data Pelanggan Pelanggan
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
                $query->whereRaw("nama ILIKE ?", ["%{$this->searchPelanggan}%"])
                    ->orWhereRaw("telepon ILIKE ?", ["%{$this->searchPelanggan}%"])
                    ->orWhereRaw("alamat ILIKE ?", ["%{$this->searchPelanggan}%"]);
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

            if (!$pelanggan) {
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

        // Reset state
        $this->reset(['pelangganBaru', 'editingPelangganId', 'showModalTambahPelanggan']);
        $this->daftarPelanggan();

        Notification::make()
            ->title($message)
            ->success()
            ->send();
    }

    public function hapusPelanggan($id)
    {
        Pelanggan::findOrFail($id)->delete();
        $this->daftarPelanggan();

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
