<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

class Master extends Cluster
{
    protected static ?string $navigationIcon = 'carbon-data-format';

    protected static ?int $navigationSort = 2;

    // public static function shouldRegisterNavigation(): bool
    // {
    //     return auth()->user()->hasRole('admin');
    // }
}
