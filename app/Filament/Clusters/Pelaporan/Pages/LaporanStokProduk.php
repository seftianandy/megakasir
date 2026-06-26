<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use App\Models\Produk;
use App\Models\StokMasuk;
use App\Models\DetailTransaksi;
use App\Filament\Clusters\Pelaporan;
use Filament\Pages\Page;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\StokProdukExport;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Collection;
use Filament\Forms\Components\Grid;
use Livewire\WithPagination;

class LaporanStokProduk extends Page implements HasForms
{
    use InteractsWithForms, HasPageShield, WithPagination;

    protected static ?string $navigationIcon = 'heroicon-o-cube';
    protected static string $view = 'filament.clusters.pelaporan.pages.laporan-stok-produk';
    protected static ?string $cluster = Pelaporan::class;
    protected static ?int $navigationSort = 5;
    protected static ?string $navigationLabel = 'Laporan Stok';

    protected $paginationTheme = 'tailwind';

    public ?string $tab = 'stok_tersedia'; // stok_tersedia atau mutasi_stok
    public ?string $tanggal_mulai = null;
    public ?string $tanggal_akhir = null;
    public ?string $kategori_id = null;
    public ?string $filter_stok = 'semua'; // semua, habis, menipis, aman

    public function mount(): void
    {
        $this->tanggal_mulai = now()->startOfMonth()->toDateString();
        $this->tanggal_akhir = now()->toDateString();
    }

    protected function getDateRange(): array
    {
        return [
            Carbon::parse($this->tanggal_mulai)->startOfDay(),
            Carbon::parse($this->tanggal_akhir)->endOfDay(),
        ];
    }

    protected function getFormSchema(): array
    {
        return [
            Grid::make(12)->schema([

                // === JENIS LAPORAN ===
                Select::make('tab')
                    ->label('Jenis Laporan')
                    ->options([
                        'stok_tersedia' => 'Stok Tersedia',
                        'mutasi_stok' => 'Mutasi Stok',
                    ])
                    ->default('stok_tersedia')
                    ->reactive()
                    ->debounce(500)
                    ->columnSpan(4),

                // === KATEGORI (STOK TERSEDIA) ===
                Select::make('kategori_id')
                    ->label('Kategori')
                    ->options(fn () =>
                        \App\Models\KategoriProduk::pluck('nama_kategori', 'id')
                            ->prepend('Semua Kategori', '')
                    )
                    ->visible(fn () => $this->tab === 'stok_tersedia')
                    ->reactive()
                    ->debounce(500)
                    ->columnSpan(4),

                // === FILTER STOK ===
                Select::make('filter_stok')
                    ->label('Filter Stok')
                    ->options([
                        'semua' => 'Semua',
                        'habis' => 'Stok Habis (0)',
                        'menipis' => 'Stok Menipis (< Min Stok)',
                        'aman' => 'Stok Aman (≥ Min Stok)',
                    ])
                    ->default('semua')
                    ->visible(fn () => $this->tab === 'stok_tersedia')
                    ->reactive()
                    ->debounce(500)
                    ->columnSpan(4),

                // === TANGGAL MULAI ===
                DatePicker::make('tanggal_mulai')
                    ->label('Tanggal Mulai')
                    ->native(false)
                    ->required()
                    ->visible(fn () => $this->tab === 'mutasi_stok')
                    ->reactive()
                    ->debounce(500)
                    ->maxDate(fn () => $this->tanggal_akhir ?: now())
                    ->columnSpan(4),

                // === TANGGAL AKHIR ===
                DatePicker::make('tanggal_akhir')
                    ->label('Tanggal Akhir')
                    ->native(false)
                    ->required()
                    ->visible(fn () => $this->tab === 'mutasi_stok')
                    ->reactive()
                    ->debounce(500)
                    ->minDate(fn () => $this->tanggal_mulai)
                    ->maxDate(now())
                    ->columnSpan(4),

            ]),
        ];
    }

    // Stok Tersedia
    public function getStokTersediaProperty()
    {
        $query = Produk::with(['kategoriProduk', 'satuanProduk']);

        if ($this->kategori_id) {
            $query->where('kategori_produk_id', $this->kategori_id);
        }

        switch ($this->filter_stok) {
            case 'habis':
                $query->where('stok', 0);
                break;

            case 'menipis':
                $query->whereColumn('stok', '<', 'stok_minimal')
                    ->where('stok', '>', 0);
                break;

            case 'aman':
                $query->whereColumn('stok', '>=', 'stok_minimal');
                break;
        }

        return $query
            ->orderBy('nama_produk')
            ->paginate(20);
    }

    public function updated($property)
    {
        if (in_array($property, [
            'kategori_id',
            'filter_stok',
            'tab',
            'tanggal_mulai',
            'tanggal_akhir',
        ])) {
            $this->resetPage();
        }
    }

    public function getTotalProdukProperty(): int
    {
        $query = Produk::query();

        if ($this->kategori_id) {
            $query->where('kategori_produk_id', $this->kategori_id);
        }

        return $query->count();
    }

    public function getTotalNilaiStokProperty(): float
    {
        $query = Produk::query();

        if ($this->kategori_id) {
            $query->where('kategori_produk_id', $this->kategori_id);
        }

        switch ($this->filter_stok) {
            case 'habis':
                $query->where('stok', 0);
                break;

            case 'menipis':
                $query->whereColumn('stok', '<', 'stok_minimal')
                    ->where('stok', '>', 0);
                break;

            case 'aman':
                $query->whereColumn('stok', '>=', 'stok_minimal');
                break;
        }

        return (float) $query->selectRaw('SUM(stok * harga_beli) as total')
            ->value('total') ?? 0;
    }

    public function getStokHabisProperty(): int
    {
        return Produk::where('stok', 0)->count();
    }

    public function getStokMenipisProperty(): int
    {
        return Produk::whereColumn('stok', '<', 'stok_minimal')
                     ->where('stok', '>', 0)
                     ->count();
    }

    // Mutasi Stok
    public function getMutasiStokProperty()
    {
        [$mulai, $akhir] = $this->getDateRange();

        $stokMasuk = StokMasuk::with(['produk.supplier', 'produk.satuanProduk', 'user'])
            ->whereBetween('tanggal_masuk', [$mulai, $akhir])
            ->get()
            ->map(fn ($item) => [
                'tanggal' => $item->tanggal_masuk,
                'jenis' => 'Masuk',
                'produk' => $item->produk->nama_produk ?? '-',
                'kode_produk' => $item->produk->kode_produk ?? '-',
                'barcode' => $item->produk->barcode ?? '-',
                'jumlah' => $item->jumlah,
                'satuan' => $item->produk->satuan->nama_satuan ?? '-',
                'keterangan' => 'Pembelian dari ' . ($item->produk->supplier->nama_supplier ?? 'Supplier'),
                'user' => $item->user->name ?? '-',
            ]);

        $stokKeluar = DetailTransaksi::with(['produk', 'transaksi.user'])
            ->whereHas('transaksi', fn ($q) =>
                $q->whereBetween('tanggal_transaksi', [$mulai, $akhir])
                ->where('status_transaksi', '!=', 'batal')
            )
            ->get()
            ->map(fn ($item) => [
                'tanggal' => $item->transaksi->tanggal_transaksi,
                'jenis' => 'Keluar',
                'produk' => $item->nama_produk,
                'kode_produk' => $item->kode_produk,
                'barcode' => $item->barcode ?? $item->produk?->barcode ?? '-',
                'jumlah' => $item->qty_real,
                'satuan' => $item->nama_satuan,
                'keterangan' => 'Penjualan - ' . $item->transaksi->nota_transaksi,
                'user' => $item->transaksi->user->name ?? '-',
            ]);

        $mutasi = $stokMasuk
            ->concat($stokKeluar)
            ->sortByDesc('tanggal')
            ->values();

        $perPage = 20;

        // 🔑 ambil page dengan cara yang benar
        $currentPage = Paginator::resolveCurrentPage();

        return new LengthAwarePaginator(
            $mutasi->forPage($currentPage, $perPage),
            $mutasi->count(),
            $perPage,
            $currentPage,
            [
                'path' => request()->url(),
                'query' => request()->query(),
            ]
        );
    }


    public function getTotalMasukProperty(): int
    {
        return $this->mutasiStok->where('jenis', 'Masuk')->sum('jumlah');
    }

    public function getTotalKeluarProperty(): int
    {
        return $this->mutasiStok->where('jenis', 'Keluar')->sum('jumlah');
    }

    public function exportExcel()
    {
        $data = [
            'tab' => $this->tab,
            'stok_tersedia' => $this->tab === 'stok_tersedia' ? $this->stokTersedia : null,
            'mutasi_stok' => $this->tab === 'mutasi_stok' ? $this->mutasiStok : null,
            'tanggal_mulai' => $this->tanggal_mulai,
            'tanggal_akhir' => $this->tanggal_akhir,
        ];

        $filename = $this->tab === 'stok_tersedia'
            ? 'laporan-stok-tersedia-' . now()->format('Y-m-d') . '.xlsx'
            : 'laporan-mutasi-stok-' . $this->tanggal_mulai . '-sd-' . $this->tanggal_akhir . '.xlsx';

        return Excel::download(new StokProdukExport($data), $filename);
    }
}
