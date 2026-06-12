<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use App\Models\Transaksi;
use App\Filament\Clusters\Pelaporan;
use Filament\Pages\Page;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Illuminate\Support\Carbon;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Exports\TransaksiBerkalaExport;
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Filament\Forms\Components\Grid;

class LaporanPenjualanBerkala extends Page implements HasForms
{
    use InteractsWithForms, HasPageShield, WithPagination;

    protected static ?string $navigationIcon = 'heroicon-o-calendar';
    protected static string $view = 'filament.clusters.pelaporan.pages.laporan-penjualan-berkala';
    protected static ?string $cluster = Pelaporan::class;
    protected static ?int $navigationSort = 2;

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
                    ->afterStateUpdated(fn () => $this->resetPage())
                    ->columnSpan(6),

                DatePicker::make('tanggal_akhir')
                    ->label('Tanggal Akhir')
                    ->native(false)
                    ->required()
                    ->reactive()
                    ->debounce(500)
                    ->minDate(fn () => $this->tanggal_mulai)
                    ->maxDate(now())
                    ->afterStateUpdated(fn () => $this->resetPage())
                    ->columnSpan(6),

            ]),
        ];
    }

    public function getTransaksisProperty()
    {
        [$mulai, $akhir] = $this->getDateRange();

        return Transaksi::with([
            'detailTransaksi.produk',
            'detailTransaksi.satuan',
            'user',
            'pelanggan',
            'metodePembayaran'
        ])
            ->whereBetween('tanggal_transaksi', [$mulai, $akhir])
            ->orderBy('tanggal_transaksi', 'desc')
            ->paginate(10);
    }

    // Statistik
    public function getTotalTransaksiProperty(): int
    {
        [$mulai, $akhir] = $this->getDateRange();

        return Transaksi::whereBetween('tanggal_transaksi', [$mulai, $akhir])
        ->where('status_transaksi', '!=', 'batal')
        ->count();
    }

    public function getTotalPenjualanProperty(): float
    {
        [$mulai, $akhir] = $this->getDateRange();

        return Transaksi::whereBetween('tanggal_transaksi', [$mulai, $akhir])
        ->where('status_transaksi', '!=', 'batal')
        ->sum('grand_total');
    }

    public function getTotalItemTerjualProperty(): int
    {
        [$mulai, $akhir] = $this->getDateRange();

        // FIX: Gunakan qty_real untuk akurasi
        return \App\Models\DetailTransaksi::whereHas('transaksi', function ($q) use ($mulai, $akhir) {
            $q->whereBetween('tanggal_transaksi', [$mulai, $akhir])
            ->where('status_transaksi', '!=', 'batal');
        })->sum('qty_real');
    }

    public function getTotalDiskonProperty(): float
    {
        [$mulai, $akhir] = $this->getDateRange();

        return Transaksi::whereBetween('tanggal_transaksi', [$mulai, $akhir])
        ->where('status_transaksi', '!=', 'batal')
        ->sum('total_diskon');
    }

    public function getTotalPajakProperty(): float
    {
        [$mulai, $akhir] = $this->getDateRange();

        return Transaksi::whereBetween('tanggal_transaksi', [$mulai, $akhir])
        ->where('status_transaksi', '!=', 'batal')
        ->sum('nilai_pajak');
    }

    public function getTotalLunasProperty(): int
    {
        [$mulai, $akhir] = $this->getDateRange();

        return Transaksi::whereBetween('tanggal_transaksi', [$mulai, $akhir])
        ->where('status_transaksi', '!=', 'batal')
        ->where('status_pembayaran', 'lunas')
        ->count();
    }

    public function getTotalKasbonProperty(): int
    {
        [$mulai, $akhir] = $this->getDateRange();

        return Transaksi::whereBetween('tanggal_transaksi', [$mulai, $akhir])
        ->where('status_transaksi', '!=', 'batal')
        ->whereIn('status_pembayaran', ['kasbon', 'cicilan'])
        ->count();
    }

    public function getTotalSisaPembayaranProperty(): float
    {
        [$mulai, $akhir] = $this->getDateRange();

        return Transaksi::whereBetween('tanggal_transaksi', [$mulai, $akhir])
        ->where('status_transaksi', '!=', 'batal')
        ->whereIn('status_pembayaran', ['kasbon', 'cicilan'])
        ->sum('sisa_pembayaran');
    }

    public function getTotalBatalProperty(): int
    {
        [$mulai, $akhir] = $this->getDateRange();

        return Transaksi::whereBetween('tanggal_transaksi', [$mulai, $akhir])
        ->where('status_transaksi', 'batal')
        ->count();
    }

    public function exportExcel()
    {
        [$mulai, $akhir] = $this->getDateRange();

        $transaksis = Transaksi::with(['user', 'pelanggan', 'detailTransaksi.produk', 'metodePembayaran'])
            ->whereBetween('tanggal_transaksi', [$mulai, $akhir])
            ->orderBy('tanggal_transaksi', 'desc')
            ->get();

        $data = [
            'transaksis' => $transaksis,
            'tanggal_mulai' => $mulai,
            'tanggal_akhir' => $akhir,
            'statistik' => [
                'total_transaksi' => $this->totalTransaksi,
                'total_penjualan' => $this->totalPenjualan,
                'total_item' => $this->totalItemTerjual,
                'total_diskon' => $this->totalDiskon,
                'total_pajak' => $this->totalPajak,
                'total_lunas' => $this->totalLunas,
                'total_kasbon' => $this->totalKasbon,
                'total_sisa_bayar' => $this->totalSisaPembayaran,
                'total_batal' => $this->totalBatal,
            ]
        ];

        return Excel::download(
            new TransaksiBerkalaExport($data),
            'laporan-penjualan-' . $mulai . '-sd-' . $akhir . '.xlsx'
        );
    }

    public function exportPDF()
    {
        [$mulai, $akhir] = $this->getDateRange();

        $transaksis = Transaksi::with(['user', 'pelanggan', 'detailTransaksi.produk', 'metodePembayaran'])
            ->whereBetween('tanggal_transaksi', [$mulai, $akhir])
            ->orderBy('tanggal_transaksi', 'desc')
            ->get();

        $data = [
            'transaksis' => $transaksis,
            'tanggal_mulai' => $mulai,
            'tanggal_akhir' => $akhir,
            'statistik' => [
                'total_transaksi' => $this->totalTransaksi,
                'total_penjualan' => $this->totalPenjualan,
                'total_item' => $this->totalItemTerjual,
                'total_diskon' => $this->totalDiskon,
                'total_pajak' => $this->totalPajak,
            ],
            'toko' => \App\Models\PengaturanToko::first(),
        ];

        $pdf = Pdf::loadView('exports.laporan-penjualan-berkala-pdf', $data)
            ->setPaper('a4', 'landscape');

        return $pdf->download('laporan-penjualan-berkala-' . $mulai . '-sd-' . $akhir . '.pdf');
    }
}
