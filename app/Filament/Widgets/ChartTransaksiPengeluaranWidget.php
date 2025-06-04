<?php

namespace App\Filament\Widgets;

use App\Models\Pengeluaran;
use Carbon\Carbon;
use Filament\Widgets\ChartWidget;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;

class ChartTransaksiPengeluaranWidget extends ChartWidget
{
    protected static ?string $heading = 'Pengeluaran';

    protected static string $color = 'danger'; // Warna merah untuk pengeluaran

    protected function getData(): array
    {
        $filter = $this->filter; // Mendapatkan filter aktif
        $trend = null;

        switch ($filter) {
            case 'monthly':
                $trend = Trend::model(Pengeluaran::class)
                    ->between(
                        now()->startOfMonth(),
                        now()->endOfMonth(),
                    )
                    ->perDay()
                    ->sum('jumlah_pengeluaran');
                break;

            case 'yearly':
                $trend = Trend::model(Pengeluaran::class)
                    ->between(
                        now()->startOfYear(),
                        now()->endOfYear(),
                    )
                    ->perMonth()
                    ->sum('jumlah_pengeluaran');
                break;

            default: // weekly
                $trend = Trend::model(Pengeluaran::class)
                    ->between(
                        now()->startOfWeek(),
                        now()->endOfWeek(),
                    )
                    ->perDay()
                    ->sum('jumlah_pengeluaran');
                break;
        }

        return [
            'datasets' => [
                [
                    'label' => 'Total Pengeluaran',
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
