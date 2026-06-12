<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use App\Models\DetailTransaksi;
use App\Filament\Clusters\Pelaporan;
use Filament\Pages\Page;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ProdukTerlarisExport;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Grid;

class LaporanProdukTerlaris extends Page implements HasForms
{
    use InteractsWithForms, HasPageShield;

    protected static ?string $navigationIcon = 'heroicon-o-fire';
    protected static string $view = 'filament.clusters.pelaporan.pages.laporan-produk-terlaris';
    protected static ?string $cluster = Pelaporan::class;
    protected static ?int $navigationSort = 4;
    protected static ?string $navigationLabel = 'Produk Terlaris';

    public ?string $tanggal_mulai = null;
    public ?string $tanggal_akhir = null;
    public ?string $urutan = 'qty'; // qty atau omzet
    public int $limit = 20;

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

                // === TANGGAL MULAI ===
                DatePicker::make('tanggal_mulai')
                    ->label('Tanggal Mulai')
                    ->native(false)
                    ->required()
                    ->reactive()
                    ->debounce(500)
                    ->maxDate(fn () => $this->tanggal_akhir ?: now())
                    ->columnSpan(3),

                // === TANGGAL AKHIR ===
                DatePicker::make('tanggal_akhir')
                    ->label('Tanggal Akhir')
                    ->native(false)
                    ->required()
                    ->reactive()
                    ->debounce(500)
                    ->minDate(fn () => $this->tanggal_mulai)
                    ->maxDate(now())
                    ->columnSpan(3),

                // === URUTKAN ===
                Select::make('urutan')
                    ->label('Urutkan Berdasarkan')
                    ->options([
                        'qty' => 'Jumlah Terjual (Qty)',
                        'omzet' => 'Total Omzet (Rp)',
                        'transaksi' => 'Jumlah Transaksi',
                    ])
                    ->default('qty')
                    ->reactive()
                    ->debounce(500)
                    ->required()
                    ->columnSpan(3),

                // === LIMIT ===
                Select::make('limit')
                    ->label('Tampilkan')
                    ->options([
                        10 => 'Top 10',
                        20 => 'Top 20',
                        50 => 'Top 50',
                        100 => 'Top 100',
                        999999 => 'Semua',
                    ])
                    ->default(20)
                    ->reactive()
                    ->debounce(500)
                    ->required()
                    ->columnSpan(3),

            ]),
        ];
    }

    public function getProdukTerlarisProperty()
    {
        [$mulai, $akhir] = $this->getDateRange();

        $query = DetailTransaksi::selectRaw('
                produk_id,
                nama_produk,
                kode_produk,
                COUNT(DISTINCT transaksi_id) as jumlah_transaksi,
                SUM(qty_real) as total_qty,
                SUM(total_akhir) as total_omzet,
                AVG(harga_satuan) as harga_rata_rata
            ')
            ->whereHas('transaksi', function ($q) use ($mulai, $akhir) {
                $q->whereBetween('tanggal_transaksi', [$mulai, $akhir])
                ->where('status_transaksi', '!=', 'batal');
            })
            ->groupBy('produk_id', 'nama_produk', 'kode_produk');

        // Sorting
        switch ($this->urutan) {
            case 'omzet':
                $query->orderByDesc('total_omzet');
                break;
            case 'transaksi':
                $query->orderByDesc('jumlah_transaksi');
                break;
            default: // qty
                $query->orderByDesc('total_qty');
                break;
        }

        if ($this->limit != 999999) {
            $query->limit($this->limit);
        }

        return $query->get();
    }

    public function getTotalProdukTerjualProperty(): int
    {
        return $this->produkTerlaris->count();
    }

    public function getTotalQtyKeseluruhanProperty(): int
    {
        return $this->produkTerlaris->sum('total_qty');
    }

    public function getTotalOmzetKeseluruhanProperty(): float
    {
        return $this->produkTerlaris->sum('total_omzet');
    }

    public function exportExcel()
    {
        $data = [
            'produk_terlaris' => $this->produkTerlaris,
            'tanggal_mulai' => $this->tanggal_mulai,
            'tanggal_akhir' => $this->tanggal_akhir,
            'urutan' => $this->urutan,
            'ringkasan' => [
                'total_produk' => $this->totalProdukTerjual,
                'total_qty' => $this->totalQtyKeseluruhan,
                'total_omzet' => $this->totalOmzetKeseluruhan,
            ]
        ];

        return Excel::download(
            new ProdukTerlarisExport($data),
            'laporan-produk-terlaris-' . $this->tanggal_mulai . '-sd-' . $this->tanggal_akhir . '.xlsx'
        );
    }
}
