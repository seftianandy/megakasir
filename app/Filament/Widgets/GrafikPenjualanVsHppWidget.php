<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\Transaksi;
use App\Models\DetailTransaksi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GrafikPenjualanVsHppWidget extends ChartWidget
{
    protected static bool $isLazy = true;
    protected static ?string $heading = 'Penjualan vs HPP (FIFO)';

    protected function getData(): array
    {
        $mulai = now()->startOfMonth();
        $akhir = now()->endOfDay();

        // Penjualan per hari
        $penjualan = Transaksi::select(
                DB::raw('DATE(tanggal_transaksi) as tanggal'),
                DB::raw('SUM(grand_total) as total')
            )
            ->whereBetween('tanggal_transaksi', [$mulai, $akhir])
            ->where('status_transaksi', '!=', 'batal')
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get()
            ->keyBy('tanggal');

        // HPP FIFO per hari
        $hpp = DetailTransaksi::select(
                DB::raw('DATE(transaksis.tanggal_transaksi) as tanggal'),
                DB::raw('SUM(detail_transaksis.total_hpp) as total')
            )
            ->join('transaksis', 'transaksis.id', '=', 'detail_transaksis.transaksi_id')
            ->whereBetween('transaksis.tanggal_transaksi', [$mulai, $akhir])
            ->where('transaksis.status_transaksi', '!=', 'batal')
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get()
            ->keyBy('tanggal');

        $labels = [];
        $dataPenjualan = [];
        $dataHpp = [];

        $periode = Carbon::parse($mulai)->daysUntil($akhir);

        foreach ($periode as $date) {
            $tgl = $date->format('Y-m-d');
            $labels[] = $date->format('d M');
            $dataPenjualan[] = $penjualan[$tgl]->total ?? 0;
            $dataHpp[] = $hpp[$tgl]->total ?? 0;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Penjualan',
                    'data' => $dataPenjualan,
                    'borderWidth' => 2,
                ],
                [
                    'label' => 'HPP (FIFO)',
                    'data' => $dataHpp,
                    'borderWidth' => 2,
                ],
            ],
            'labels' => $labels,
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
