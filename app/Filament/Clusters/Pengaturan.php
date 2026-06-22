<?php

namespace App\Filament\Clusters;

use Filament\Clusters\Cluster;

class Pengaturan extends Cluster
{
    protected static ?string $navigationIcon = 'fluentui-settings-48-o';

    protected static ?int $navigationSort = 9;

    public static function shouldRegisterNavigation(): bool
    {
        return false;
    }
}
