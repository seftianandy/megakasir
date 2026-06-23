<?php

namespace App\Filament\Resources\StokKeluarResource\Pages;

use App\Filament\Resources\StokKeluarResource;
use App\Models\NotaPembelian;
use App\Models\StokKeluar;
use App\Models\StokMasuk;
use App\Models\Supplier;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Illuminate\Support\Facades\DB;
use Livewire\WithPagination;

class CreateStokKeluar extends Page implements HasForms
{
    use InteractsWithForms, WithPagination;

    protected static string $resource = StokKeluarResource::class;
    protected static string $view     = 'filament.resources.stok-keluar.pages.create-stok-keluar';
    protected static ?string $title   = 'Tambah Stok Keluar';

    // ─── State ────────────────────────────────────────────────────────────────

    public ?int  $selectedNotaId = null;
    public array $keranjang      = [];
    public int   $editingIndex   = -1;

    // Filters
    public ?string $filterDari     = null;
    public ?string $filterSampai   = null;
    public ?string $filterSupplier = '';
    public int     $notaPerPage    = 15;

    // Per-row input state (indexed by stok_masuk_id)
    public array $rowInput = [];

    // ─── Mount ────────────────────────────────────────────────────────────────

    public function mount(): void
    {
        // Reset row inputs
        $this->rowInput = [];
    }

    // ─── Header Actions ───────────────────────────────────────────────────────

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali ke Daftar')
                ->url(StokKeluarResource::getUrl('index'))
                ->color('gray')
                ->icon('heroicon-o-arrow-left'),
        ];
    }

    // ─── Data: Tabel Nota ─────────────────────────────────────────────────────

    public function getNotasProperty()
    {
        $query = NotaPembelian::query()
            ->where('status', NotaPembelian::STATUS_SELESAI)
            ->whereHas('stokMasuks', fn ($q) => $q->where('sisa_terkecil', '>', 0))
            ->withCount('stokMasuks')
            ->with(['supplier', 'stokMasuks.produk.supplier'])
            ->withSum('stokMasuks as total_nilai_item', DB::raw('jumlah * harga_beli'));

        if ($this->filterDari) {
            $query->whereDate('tanggal_selesai', '>=', $this->filterDari);
        }
        if ($this->filterSampai) {
            $query->whereDate('tanggal_selesai', '<=', $this->filterSampai);
        }
        if ($this->filterSupplier !== '' && $this->filterSupplier !== null) {
            $query->where('supplier_id', $this->filterSupplier);
        }

        return $query->orderByDesc('tanggal_selesai')
            ->orderByDesc('id')
            ->paginate($this->notaPerPage, ['*'], 'nota_page');
    }

    public function getSuppliersProperty()
    {
        return Supplier::orderBy('name')->pluck('name', 'id');
    }

    // ─── Data: Detail Produk ──────────────────────────────────────────────────

    public function getDetailItemsProperty()
    {
        if (!$this->selectedNotaId) return collect();

        return StokMasuk::query()
            ->where('nota_pembelian_id', $this->selectedNotaId)
            ->where('sisa_terkecil', '>', 0)
            ->with(['produk.satuanProduk', 'produk.hargaEceranAktif.satuanEceran', 'satuan'])
            ->orderBy('id')
            ->get();
    }

    public function getSelectedNotaProperty(): ?NotaPembelian
    {
        if (!$this->selectedNotaId) return null;
        return NotaPembelian::with(['supplier'])->find($this->selectedNotaId);
    }

    // ─── Actions ──────────────────────────────────────────────────────────────

    public function selectNota(int $notaId): void
    {
        $this->selectedNotaId = ($this->selectedNotaId === $notaId) ? null : $notaId;

        if ($this->selectedNotaId) {
            $this->dispatch('scroll-to-detail-keluar');
        }
    }

    public function addToKeranjang(int $stokMasukId): void
    {
        $sm = StokMasuk::with(['produk.satuanProduk', 'produk.hargaEceranAktif.satuanEceran', 'satuan'])->find($stokMasukId);
        if (!$sm) {
            Notification::make()->title('Data stok tidak ditemukan')->danger()->send();
            return;
        }

        $produk = $sm->produk;
        $input  = $this->rowInput[$stokMasukId] ?? [];
        $jumlah = (int) ($input['jumlah'] ?? 0);
        $kategori = $input['kategori_keluar'] ?? '';
        $keterangan = $input['keterangan'] ?? '';

        // Max in smallest unit
        $maxQty = (int) $sm->sisa_terkecil;

        if ($jumlah < 1) {
            Notification::make()->title('Jumlah harus minimal 1')->warning()->send();
            return;
        }
        if ($jumlah > $maxQty) {
            Notification::make()->title("Jumlah melebihi sisa stok ({$maxQty})")->warning()->send();
            return;
        }
        if (!$kategori) {
            Notification::make()->title('Pilih kategori stok keluar')->warning()->send();
            return;
        }

        // Determine satuan label (smallest unit)
        $satuanLabel = $this->getSmallestUnitLabel($sm);

        $row = [
            'stok_masuk_id' => $stokMasukId,
            'produk_id'     => $produk->id,
            'produk_label'  => ($produk->kode_produk ? $produk->kode_produk . ' - ' : '') . $produk->nama_produk,
            'jumlah'        => $jumlah,
            'max_jumlah'    => $maxQty,
            'satuan_label'  => $satuanLabel,
            'harga_beli'    => (float) ($sm->harga_beli ?? 0),
            'kategori_keluar' => $kategori,
            'keterangan'    => $keterangan,
        ];

        // Check if same stok_masuk_id already in cart
        $existingIdx = null;
        foreach ($this->keranjang as $i => $item) {
            if ($item['stok_masuk_id'] === $stokMasukId) {
                $existingIdx = $i;
                break;
            }
        }

        if ($existingIdx !== null) {
            $this->keranjang[$existingIdx] = $row;
            Notification::make()->title('Item diperbarui di keranjang')->success()->send();
        } else {
            $this->keranjang[] = $row;
            Notification::make()->title('Produk ditambahkan ke keranjang')->success()->send();
        }

        // Reset row input
        unset($this->rowInput[$stokMasukId]);
    }

    public function removeKeranjangItem(int $index): void
    {
        if (isset($this->keranjang[$index])) {
            $nama = $this->keranjang[$index]['produk_label'];
            array_splice($this->keranjang, $index, 1);
            Notification::make()->title("'{$nama}' dihapus dari keranjang")->info()->send();
        }
    }

    public function resetFilter(): void
    {
        $this->filterDari     = null;
        $this->filterSampai   = null;
        $this->filterSupplier = '';
    }

    // ─── Simpan Semua ─────────────────────────────────────────────────────────

    public function saveAll(): void
    {
        if (empty($this->keranjang)) {
            Notification::make()
                ->title('Keranjang kosong')
                ->body('Tambahkan minimal satu produk ke keranjang sebelum menyimpan.')
                ->warning()->send();
            return;
        }

        $today = now()->format('Y-m-d');
        $saved = 0;

        DB::transaction(function () use ($today, &$saved) {
            foreach ($this->keranjang as $item) {
                StokKeluar::create([
                    'produk_id'       => $item['produk_id'],
                    'kategori_keluar' => $item['kategori_keluar'],
                    'jumlah'          => $item['jumlah'],
                    'keterangan'      => $item['keterangan'] ?: null,
                    'tanggal_keluar'  => $today,
                    'stok_masuk_id'   => $item['stok_masuk_id'],
                    'harga_beli'      => $item['harga_beli'],
                ]);
                $saved++;
            }
        });

        Notification::make()
            ->title('Stok Keluar Berhasil Disimpan')
            ->body($saved . ' item berhasil diproses.')
            ->success()->send();

        $this->redirect(StokKeluarResource::getUrl('index'));
    }

    // ─── Computed ─────────────────────────────────────────────────────────────

    public function getTotalKeranjangProperty(): string
    {
        $total = collect($this->keranjang)->sum(
            fn ($item) => (float) ($item['harga_beli'] ?? 0) * (int) ($item['jumlah'] ?? 0)
        );
        return 'Rp ' . number_format($total, 0, ',', '.');
    }

    public function getTotalQtyKeranjangProperty(): int
    {
        return collect($this->keranjang)->sum('jumlah');
    }

    // ─── Helpers ──────────────────────────────────────────────────────────────

    /**
     * Get display info for a StokMasuk's remaining stock.
     * Returns [display_string, max_qty_int, satuan_label]
     */
    public function getSisaInfo(StokMasuk $sm): array
    {
        $produk = $sm->produk;
        $sisaTerkecil = (int) ($sm->sisa_terkecil ?? 0);

        if (!$produk) {
            return [$sisaTerkecil . ' unit', $sisaTerkecil, 'unit'];
        }

        // If product has harga_eceran (multiple selling units)
        if ($produk->has_harga_eceran && $produk->hargaEceranAktif) {
            $he = $produk->hargaEceranAktif;
            $satuanEceran = $he->satuanEceran?->nama_satuan ?? 'pcs';
            return [$sisaTerkecil . ' ' . $satuanEceran, $sisaTerkecil, $satuanEceran];
        }

        // No conversion — show in product's satuan
        $satuanNama = $sm->satuan?->nama_satuan ?? $produk->satuanProduk?->nama_satuan ?? 'unit';
        return [$sisaTerkecil . ' ' . $satuanNama, $sisaTerkecil, $satuanNama];
    }

    /**
     * Get smallest unit label for a StokMasuk
     */
    protected function getSmallestUnitLabel(StokMasuk $sm): string
    {
        $produk = $sm->produk;
        if (!$produk) return 'unit';

        if ($produk->has_harga_eceran && $produk->hargaEceranAktif) {
            return $produk->hargaEceranAktif->satuanEceran?->nama_satuan ?? 'pcs';
        }

        return $sm->satuan?->nama_satuan ?? $produk->satuanProduk?->nama_satuan ?? 'unit';
    }
}
