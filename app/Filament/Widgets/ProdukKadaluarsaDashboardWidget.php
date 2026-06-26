<?php

namespace App\Filament\Widgets;

use App\Filament\Clusters\Pelaporan\Pages\LaporanKadaluarsaProduk;
use App\Models\StokMasuk;
use Filament\Widgets\Widget;

class ProdukKadaluarsaDashboardWidget extends Widget
{
    protected static bool $isLazy = true;
    protected int|string|array $columnSpan = 'full';

    protected static string $view = 'filament.widgets.produk-kadaluarsa-dashboard';

    protected function getViewData(): array
    {
        $user = auth()->user();
        $name = $user?->name ?? 'Pengguna';
        $hour = now()->hour;

        if ($hour < 11) {
            $greeting = 'Selamat Pagi';
            $emoji = '🌅';
        } elseif ($hour < 15) {
            $greeting = 'Selamat Siang';
            $emoji = '☀️';
        } elseif ($hour < 18) {
            $greeting = 'Selamat Sore';
            $emoji = '🌤️';
        } else {
            $greeting = 'Selamat Malam';
            $emoji = '🌙';
        }

        $tanggal = now()->translatedFormat('l, d F Y');
        $bulan = now()->translatedFormat('F Y');

        $mendekati = StokMasuk::mendekatiKadaluarsa()->count();
        $sudah = StokMasuk::sudahKadaluarsa()->count();

        $urlMendekati = LaporanKadaluarsaProduk::getUrl(['filter' => 'mendekati']);
        $urlSudah = LaporanKadaluarsaProduk::getUrl(['filter' => 'sudah']);

        return compact(
            'name', 'greeting', 'emoji', 'tanggal', 'bulan',
            'mendekati', 'sudah', 'urlMendekati', 'urlSudah'
        );
    }
}
