<?php

namespace App\Filament\Clusters\Pelaporan\Pages;

use App\Models\Transaksi;
use App\Filament\Clusters\Pelaporan;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Request;

class DetailTransaksiPage extends Page
{
    protected static bool $shouldRegisterNavigation = false;

    protected static string $view = 'filament.clusters.pelaporan.pages.detail-transaksi-page';

    protected static ?string $cluster = Pelaporan::class;

    public ?int $id = null;
    public Transaksi $transaksi;
    public int $perPage = 10;

    public function mount(): void
    {
        $id = request()->query('id');

        $this->transaksi = Transaksi::with(['detailTransaksi.produk', 'user', 'metodePembayaran'])->findOrFail($id);
    }
}
