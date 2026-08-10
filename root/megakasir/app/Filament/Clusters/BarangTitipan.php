<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

class BarangTitipan extends Cluster
{
    protected static ?string $navigationIcon = 'heroicon-o-archive-box';

    protected static ?string $navigationLabel = 'Barang Titipan';

    protected static ?int $navigationSort = 4;

    public static function getNavigationBadge(): ?string
    {
        $berjalan = \App\Models\Penitipan::where('status', 'berjalan')->count();

        return $berjalan > 0 ? (string) $berjalan : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
