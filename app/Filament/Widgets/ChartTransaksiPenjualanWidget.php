<?php

namespace App\Filament\Widgets;

use App\Models\Transaksi;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;

class ChartTransaksiPenjualanWidget extends ChartWidget
{
    protected static ?string $heading = 'Pemasukan Penjualan';

    protected static string $color = 'success'; // Warna hijau untuk pemasukan

    protected function getData(): array
    {
        $filter = $this->filter; // Mendapatkan filter aktif
        $trend = null;

        switch ($filter) {
            case 'monthly':
                $trend = Trend::model(Transaksi::class)
                    ->between(
                        now()->startOfMonth(),
                        now()->endOfMonth(),
                    )
                    ->perDay()
                    ->sum('total_setelah_diskon');
                break;

            case 'yearly':
                $trend = Trend::model(Transaksi::class)
                    ->between(
                        now()->startOfYear(),
                        now()->endOfYear(),
                    )
                    ->perMonth()
                    ->sum('total_setelah_diskon');
                break;

            default: // weekly
                $trend = Trend::model(Transaksi::class)
                    ->between(
                        now()->startOfWeek(),
                        now()->endOfWeek(),
                    )
                    ->perDay()
                    ->sum('total_setelah_diskon');
                break;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total Pemasukan',
                    'data' => $trend->map(fn (TrendValue $value) => $value->aggregate),
                ],
            ],
            'labels' => $trend->map(fn (TrendValue $value) => $value->date),
        ];
    }

    protected function getType(): string
    {
        return 'bar'; // Bisa juga 'line'
    }

    protected function getFilters(): ?array
    {
        return [
            'weekly' => 'Mingguan',
            'monthly' => 'Bulanan',
            'yearly' => 'Tahunan',
        ];
    }
}
