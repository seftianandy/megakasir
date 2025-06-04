<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use App\Filament\Clusters\Pelaporan;
use Filament\Pages\Page;

class LaporanProdukTerlaris extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-document-text';

    protected static string $view = 'filament.clusters.pelaporan.pages.laporan-produk-terlaris';

    protected static ?string $cluster = Pelaporan::class;

    protected static ?int $navigationSort = 4;
}
