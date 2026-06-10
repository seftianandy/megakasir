<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;
use App\Models\DetailTransaksi;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class GrafikLabaHarianWidget extends ChartWidget
{
    protected static bool $isLazy = true;
    protected static ?string $heading = 'Laba Kotor Harian';

    protected function getData(): array
    {
        $mulai = now()->startOfMonth();
        $akhir = now()->endOfDay();

        $data = DetailTransaksi::select(
                DB::raw('DATE(transaksis.tanggal_transaksi) as tanggal'),
                DB::raw('SUM(detail_transaksis.laba_kotor) as laba')
            )
            ->join('transaksis', 'transaksis.id', '=', 'detail_transaksis.transaksi_id')
            ->whereBetween('transaksis.tanggal_transaksi', [$mulai, $akhir])
            ->where('transaksis.status_transaksi', '!=', 'batal')
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get()
            ->keyBy('tanggal');

        $labels = [];
        $labaHarian = [];

        $periode = Carbon::parse($mulai)->daysUntil($akhir);

        foreach ($periode as $date) {
            $tgl = $date->format('Y-m-d');
            $labels[] = $date->format('d M');
            $labaHarian[] = $data[$tgl]->laba ?? 0;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Laba Kotor',
                    'data' => $labaHarian,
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
