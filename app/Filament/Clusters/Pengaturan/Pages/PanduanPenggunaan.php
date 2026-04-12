<?php

namespace App\Filament\Clusters\Pengaturan\Pages;

use App\Filament\Clusters\Pengaturan;
use Filament\Pages\Page;

class PanduanPenggunaan extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-book-open';

    protected static string $view = 'filament.clusters.pengaturan.pages.panduan-penggunaan';

    protected static ?string $cluster = Pengaturan::class;

    protected static ?int $navigationSort = 6;

    protected static ?string $navigationLabel = 'Panduan Penggunaan';

    protected static ?string $title = 'Panduan Penggunaan';
}
