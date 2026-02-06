<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

class Stok extends Cluster
{
    protected static ?string $navigationIcon = 'fluentui-box-search-24-o';

    protected static ?string $navigationLabel = 'Mutasi Stok';

    protected static ?int $navigationSort = 4;

    // public static function shouldRegisterNavigation(): bool
    // {
    //     return auth()->user()->hasRole('admin');
    // }
}
