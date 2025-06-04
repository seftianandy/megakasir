<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

class Pelaporan extends Cluster
{
    protected static ?string $navigationIcon = 'carbon-report';

    protected static ?int $navigationSort = 6;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasRole('admin');
    }
}
