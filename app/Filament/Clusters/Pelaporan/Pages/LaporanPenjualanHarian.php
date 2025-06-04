<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use App\Models\Transaksi;
use App\Filament\Clusters\Pelaporan;
use Filament\Pages\Page;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Carbon;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\TransaksiExport;
use Barryvdh\DomPDF\Facade\Pdf;

class LaporanPenjualanHarian extends Page implements HasForms
{
    use InteractsWithForms, WithPagination;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'filament.clusters.pelaporan.pages.laporan-penjualan-harian';

    protected static ?string $cluster = Pelaporan::class;

    protected static ?int $navigationSort = 1;

    public ?string $tanggal = null;
    public int $perPage = 10;

    public function mount(): void
    {
        $this->tanggal = now()->toDateString();
    }

    protected function getFormSchema(): array
    {
        return [
            DatePicker::make('tanggal')
                ->label('Tanggal')
                ->native(false)
                ->reactive()
                ->afterStateUpdated(fn () => $this->resetPage()),
        ];
    }

    public function getTransaksisProperty()
    {
        return Transaksi::with(['detailTransaksi.produk', 'user'])
            ->whereDate('created_at', $this->tanggal)
            ->latest()
            ->paginate($this->perPage);
    }

    public function getTotalPenjualanProperty(): float
    {
        return $this->transaksis->sum('total_setelah_diskon');
    }

    public function getTotalItemTerjualProperty(): int
    {
        return collect($this->transaksis->items())->flatMap->detailTransaksi->sum('jumlah');
    }

    public function exportExcel()
    {
        $tanggal = $this->tanggal;
        $transaksis = Transaksi::with(['user', 'detailTransaksi.produk'])
            ->whereDate('created_at', $tanggal)
            ->get();

        $rows = [];
        foreach ($transaksis as $trx) {
            foreach ($trx->detailTransaksi as $item) {
                $rows[] = [
                    'nota'     => $trx->nota_transaksi,
                    'kasir'    => $trx->user->name ?? '-',
                    'item'     => $item->produk->nama_produk ?? '-',
                    'harga'    => $item->harga_satuan,
                    'jumlah'   => $item->jumlah,
                    'subtotal' => $item->total_harga,
                    'total'    => $trx->total_bayar,
                    'tanggal'  => Carbon::parse($trx->created_at)->format('d-m-Y H:i:s'),
                ];
            }
        }

        return \Maatwebsite\Excel\Facades\Excel::download(new TransaksiExport($rows), 'laporan-harian.xlsx');
    }

    // Laporan bentuk PDF masih error
    public function exportPDF()
    {
        $tanggal = $this->tanggal;

        $transaksis = Transaksi::with(['user', 'detailTransaksi.produk'])
            ->whereDate('created_at', $tanggal)
            ->get();

        $rows = [];
        foreach ($transaksis as $trx) {
            foreach ($trx->detailTransaksi as $item) {
                $rows[] = [
                    'nota'     => $trx->nota_transaksi,
                    'kasir'    => $trx->user->name ?? '-',
                    'item'     => $item->produk->nama_produk ?? '-',
                    'harga'    => number_format($item->harga_satuan, 0, ',', '.'),
                    'jumlah'   => $item->jumlah,
                    'subtotal' => number_format($item->total_harga, 0, ',', '.'),
                    'total'    => number_format($trx->total_setelah_diskon, 0, ',', '.'),
                ];
            }
        }

        $pdf = Pdf::loadView('exports.laporan-harian', [
            'rows' => $rows,
            'tanggal' => \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y'),
        ])->setPaper('a4', 'portrait');

        return $pdf->download('laporan-penjualan-harian-' . now()->format('Ymd') . '.pdf');
    }

}
