<?php

namespace App\Filament\Resources\StokMasukResource\Widgets;

use App\Models\StokMasuk;
use Filament\Widgets\ChartWidget;
use Flowframe\Trend\Trend;
use Flowframe\Trend\TrendValue;

class StokMasukChartWidget extends ChartWidget
{
    protected static ?string $heading = 'Grafik Stok Masuk (30 Hari Terakhir)';

    protected static ?int $sort = 2;

    protected function getData(): array
    {
        $data = Trend::model(StokMasuk::class)
            ->between(
                start: now()->subDays(30),
                end: now(),
            )
            ->perDay()
            ->count();

        return [
            'datasets' => [
                [
                    'label' => 'Jumlah Stok Masuk',
                    'data' => $data->map(fn (TrendValue $value) => $value->aggregate),
                    'backgroundColor' => 'rgba(59, 130, 246, 0.1)',
                    'borderColor' => 'rgb(59, 130, 246)',
                    'fill' => true,
                ],
            ],
            'labels' => $data->map(fn (TrendValue $value) => $value->date),
        ];
    }

    protected function getType(): string
    {
        return 'line';
    }
}
