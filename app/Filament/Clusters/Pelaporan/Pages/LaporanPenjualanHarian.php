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
use BezhanSalleh\FilamentShield\Traits\HasPageShield;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanPenjualanHarian extends Page implements HasForms
{
    use InteractsWithForms, WithPagination, HasPageShield;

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
        return Transaksi::with(['detailTransaksi.produk', 'user', 'pelanggan', 'metodePembayaran'])
            ->whereDate('tanggal_transaksi', $this->tanggal)
            ->latest('tanggal_transaksi')
            ->paginate($this->perPage);
    }

    public function getTotalPenjualanProperty(): float
    {
        return Transaksi::whereDate('tanggal_transaksi', $this->tanggal)
            ->where('status_transaksi', '!=', 'batal')
            ->sum('grand_total');
    }

    public function getTotalItemTerjualProperty(): int
    {
        return Transaksi::whereDate('tanggal_transaksi', $this->tanggal)
            ->where('status_transaksi', '!=', 'batal')
            ->withSum('detailTransaksi', 'jumlah')
            ->get()
            ->sum('detail_transaksi_sum_jumlah');
    }

    public function getTotalTransaksiProperty(): int
    {
        return Transaksi::whereDate('tanggal_transaksi', $this->tanggal)
            ->where('status_transaksi', '!=', 'batal')
            ->count();
    }

    public function getTotalLunasProperty(): int
    {
        return Transaksi::whereDate('tanggal_transaksi', $this->tanggal)
            ->where('status_pembayaran', 'lunas')
            ->where('status_transaksi', '!=', 'batal')
            ->count();
    }

    public function getTotalKasbonProperty(): int
    {
        return Transaksi::whereDate('tanggal_transaksi', $this->tanggal)
            ->whereIn('status_pembayaran', ['kasbon', 'cicilan'])
            ->where('status_transaksi', '!=', 'batal')
            ->count();
    }

    public function getTotalSisaPembayaranProperty(): float
    {
        return Transaksi::whereDate('tanggal_transaksi', $this->tanggal)
            ->whereIn('status_pembayaran', ['kasbon', 'cicilan'])
            ->where('status_transaksi', '!=', 'batal')
            ->sum('sisa_pembayaran');
    }

    public function exportExcel()
    {
        $tanggal = $this->tanggal;
        $transaksis = Transaksi::with(['user', 'detailTransaksi.produk', 'pelanggan', 'metodePembayaran'])
            ->whereDate('tanggal_transaksi', $tanggal)
            ->get();

        $rows = [];
        foreach ($transaksis as $trx) {
            foreach ($trx->detailTransaksi as $item) {
                $rows[] = [
                    'nota'              => $trx->nota_transaksi,
                    'tanggal'           => Carbon::parse($trx->tanggal_transaksi)->format('d-m-Y H:i:s'),
                    'kasir'             => $trx->user->name ?? '-',
                    'pelanggan'         => $trx->pelanggan->nama_pelanggan ?? 'Umum',
                    'item'              => $item->nama_produk ?? '-',
                    'barcode'           => $item->barcode ?? $item->produk?->barcode ?? '-',
                    'satuan'            => $item->nama_satuan ?? '-',
                    'harga'             => $item->harga_satuan,
                    'jumlah'            => $item->jumlah,
                    'subtotal'          => $item->subtotal,
                    'diskon_item'       => $item->total_diskon,
                    'total_item'        => $item->total_akhir,
                    'subtotal_transaksi'=> $trx->subtotal,
                    'total_diskon'      => $trx->total_diskon,
                    'pajak'             => $trx->nilai_pajak,
                    'grand_total'       => $trx->grand_total,
                    'total_bayar'       => $trx->total_bayar,
                    'kembalian'         => $trx->kembalian,
                    'sisa_pembayaran'   => $trx->sisa_pembayaran,
                    'status_pembayaran' => ucfirst($trx->status_pembayaran),
                    'status_transaksi'  => ucfirst($trx->status_transaksi ?? 'normal'),
                    'metode_pembayaran' => $trx->metodePembayaran->nama_metode ?? '-',
                ];
            }
        }

        return \Maatwebsite\Excel\Facades\Excel::download(new TransaksiExport($rows), 'laporan-harian-' . $tanggal . '.xlsx');
    }

    // public function exportPDF()
    // {
    //     $tanggal = $this->tanggal;

    //     $transaksis = Transaksi::with(['user', 'detailTransaksi.produk', 'pelanggan', 'metodePembayaran'])
    //         ->whereDate('tanggal_transaksi', $tanggal)
    //         ->get();

    //     $rows = [];
    //     foreach ($transaksis as $trx) {
    //         foreach ($trx->detailTransaksi as $item) {
    //             $rows[] = [
    //                 'nota'      => (string) $trx->nota_transaksi,
    //                 'kasir'     => (string) ($trx->user->name ?? '-'),
    //                 'pelanggan' => (string) ($trx->pelanggan->nama_pelanggan ?? 'Umum'),
    //                 'item'      => (string) ($item->nama_produk ?? '-'),
    //                 'harga'     => number_format($item->harga_satuan, 0, ',', '.'),
    //                 'jumlah'    => $item->jumlah . ' ' . ($item->nama_satuan ?? ''),
    //                 'diskon'    => number_format($item->total_diskon, 0, ',', '.'),
    //                 'subtotal'  => number_format($item->total_akhir, 0, ',', '.'),
    //                 'tanggal'   => (string) $item->created_at,
    //             ];
    //         }
    //     }

    //     $summary = [
    //         'total_transaksi'  => $this->totalTransaksi,
    //         'total_penjualan'  => number_format($this->totalPenjualan, 0, ',', '.'),
    //         'total_item'       => $this->totalItemTerjual,
    //     ];

    //     return response()->streamDownload(function () use ($rows, $summary, $tanggal) {
    //         echo Pdf::loadView('exports.laporan-harian', [
    //             'rows'    => $rows,
    //             'summary' => $summary,
    //             'tanggal' => \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y'),
    //             'periode' => \Carbon\Carbon::parse($tanggal)->translatedFormat('d F Y'),
    //         ])
    //         ->setPaper('a4', 'landscape')
    //         ->output();
    //     }, 'laporan-penjualan-harian-' . $tanggal . '.pdf');
    // }
}
