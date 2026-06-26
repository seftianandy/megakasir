<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use App\Models\Transaksi;
use App\Models\DetailTransaksi;
use App\Filament\Clusters\Pelaporan;
use Filament\Pages\Page;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Illuminate\Support\Carbon;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\KeuntunganExport;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Grid;

class LaporanKeuntungan extends Page implements HasForms
{
    use InteractsWithForms, HasPageShield;

    protected static ?string $navigationIcon = 'heroicon-o-chart-bar';
    protected static string $view = 'filament.clusters.pelaporan.pages.laporan-keuntungan';
    protected static ?string $cluster = Pelaporan::class;
    protected static ?int $navigationSort = 3;
    protected static ?string $navigationLabel = 'Laporan Keuntungan';

    public ?string $tanggal_mulai = null;
    public ?string $tanggal_akhir = null;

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

                DatePicker::make('tanggal_mulai')
                    ->label('Tanggal Mulai')
                    ->native(false)
                    ->required()
                    ->reactive()
                    ->debounce(500)
                    ->maxDate(fn () => $this->tanggal_akhir ?: now())
                    ->columnSpan(6),

                DatePicker::make('tanggal_akhir')
                    ->label('Tanggal Akhir')
                    ->native(false)
                    ->required()
                    ->reactive()
                    ->debounce(500)
                    ->minDate(fn () => $this->tanggal_mulai)
                    ->maxDate(now())
                    ->columnSpan(6),

            ]),
        ];
    }

    public function getDetailTransaksisProperty()
    {
        [$mulai, $akhir] = $this->getDateRange();

        return DetailTransaksi::with(['produk', 'transaksi.user'])
            ->whereHas('transaksi', function ($query) use ($mulai, $akhir) {
                $query->whereBetween('tanggal_transaksi', [$mulai, $akhir])
                ->where('status_transaksi', '!=', 'batal');
            })
            ->get();
    }

    // Ringkasan per produk
    public function getKeuntunganPerProdukProperty()
    {
        return $this->detailTransaksis
            ->groupBy('produk_id')
            ->map(function ($items) {
                $first = $items->first();
                return [
                    'produk_id' => $first->produk_id,
                    'nama_produk' => $first->nama_produk,
                    'kode_produk' => $first->kode_produk,
                    'barcode' => $first->barcode ?? $first->produk?->barcode ?? '-',
                    'total_qty' => $items->sum('qty_real'),
                    'total_penjualan' => $items->sum('total_akhir'),
                    'total_hpp' => $items->sum('total_hpp'),
                    'laba_kotor' => $items->sum('laba_kotor'),
                    'margin_rata' => $items->avg('margin_persen'),
                ];
            })
            ->sortByDesc('laba_kotor')
            ->values();
    }

    // Total keuntungan keseluruhan
    public function getTotalPenjualanProperty(): float
    {
        return $this->detailTransaksis->sum('total_akhir');
    }

    public function getTotalHppProperty(): float
    {
        return $this->detailTransaksis->sum('total_hpp');
    }

    public function getTotalLabaKotorProperty(): float
    {
        return $this->detailTransaksis->sum('laba_kotor');
    }

    public function getMarginRataRataProperty(): float
    {
        $total = $this->totalPenjualan;
        if ($total == 0) return 0;

        return ($this->totalLabaKotor / $total) * 100;
    }

    public function getTotalTransaksiProperty(): int
    {
        [$mulai, $akhir] = $this->getDateRange();

        return Transaksi::whereBetween('tanggal_transaksi', [$mulai, $akhir])
        ->where('status_transaksi', '!=', 'batal')
        ->count();
    }

    public function exportExcel()
    {
        $data = [
            'keuntungan_per_produk' => $this->keuntunganPerProduk,
            'tanggal_mulai' => $this->tanggal_mulai,
            'tanggal_akhir' => $this->tanggal_akhir,
            'ringkasan' => [
                'total_transaksi' => $this->totalTransaksi,
                'total_penjualan' => $this->totalPenjualan,
                'total_hpp' => $this->totalHpp,
                'total_laba_kotor' => $this->totalLabaKotor,
                'margin_rata_rata' => $this->marginRataRata,
            ]
        ];

        return Excel::download(
            new KeuntunganExport($data),
            'laporan-keuntungan-' . $this->tanggal_mulai . '-sd-' . $this->tanggal_akhir . '.xlsx'
        );
    }
}
