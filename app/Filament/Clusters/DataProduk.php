<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

class DataProduk extends Cluster
{
    protected static ?string $navigationIcon = 'fluentui-box-24-o';

    protected static ?int $navigationSort = 3;

    // public static function shouldRegisterNavigation(): bool
    // {
    //     return auth()->user()->hasRole('admin');
    // }
}
