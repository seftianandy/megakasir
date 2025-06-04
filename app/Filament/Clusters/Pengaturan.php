<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

class Pengaturan extends Cluster
{
    protected static ?string $navigationIcon = 'fluentui-settings-48-o';

    protected static ?int $navigationSort = 7;

    public static function shouldRegisterNavigation(): bool
    {
        return auth()->user()->hasRole('admin');
    }
}
