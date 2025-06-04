<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use App\Filament\Clusters\Pelaporan;
use App\Models\Transaksi;
use Filament\Pages\Page;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Concerns\InteractsWithForms;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\TransaksiExport;
use Illuminate\Support\Carbon;

class LaporanPenjualanBerkala extends Page implements HasForms
{
    use InteractsWithForms;

    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'filament.clusters.pelaporan.pages.laporan-penjualan-berkala';

    protected static ?string $cluster = Pelaporan::class;

    protected static ?int $navigationSort = 2;

    public ?string $tanggalAwal = null;
    public ?string $tanggalAkhir = null;

    public function mount(): void
    {
        $this->tanggalAwal = now()->startOfMonth()->toDateString();
        $this->tanggalAkhir = now()->toDateString();
    }

    public function getFormSchema(): array
    {
        return [
            Grid::make(2)->schema([
                DatePicker::make('tanggalAwal')->label('Dari Tanggal')->native(false)->reactive(),
                DatePicker::make('tanggalAkhir')->label('Sampai Tanggal')->native(false)->reactive(),
            ]),
        ];
    }

    public function getTransaksisProperty()
    {
        return Transaksi::with(['detailTransaksi.produk', 'user'])
            ->whereBetween('created_at', [$this->tanggalAwal, $this->tanggalAkhir])
            ->orderByDesc('created_at')
            ->get(); // Tanpa paginate()
    }

    public function getTotalPenjualanProperty(): float
    {
        return $this->transaksis->sum('total_setelah_diskon');
    }

    public function getTotalItemTerjualProperty(): int
    {
        return $this->transaksis->flatMap->detailTransaksi->sum('jumlah');
    }

    public function exportExcel()
    {
        $transaksis = Transaksi::with(['user', 'detailTransaksi.produk'])
            ->whereBetween('created_at', [$this->tanggalAwal, $this->tanggalAkhir])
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
                    'subtotal' => $item->harga_satuan * $item->jumlah,
                    'total'    => $trx->total_setelah_diskon,
                    'tanggal'  => $trx->created_at->format('Y-m-d H:i'),
                ];
            }
        }

        return \Maatwebsite\Excel\Facades\Excel::download(new \App\Exports\TransaksiExport($rows), 'laporan-penjualan-berkala.xlsx');
    }
}
