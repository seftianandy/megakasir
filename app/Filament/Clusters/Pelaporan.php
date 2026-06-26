<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

class Pelaporan extends Cluster
{
    protected static ?string $navigationIcon = 'carbon-report';

    protected static ?int $navigationSort = 6;

    public static function getNavigationBadge(): ?string
    {
        $sudah     = \App\Models\StokMasuk::sudahKadaluarsa()->count();
        $mendekati = \App\Models\StokMasuk::mendekatiKadaluarsa()->count();
        $total     = $sudah + $mendekati;

        return $total > 0 ? (string) $total : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        $sudah = \App\Models\StokMasuk::sudahKadaluarsa()->count();
        return $sudah > 0 ? 'danger' : 'warning';
    }
}
