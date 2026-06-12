<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\Transaksi;
use App\Models\Pengeluaran;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

class ArusKasWidget extends StatsOverviewWidget
{
    protected int|string|array $columnSpan = 'full';

    protected function getStats(): array
    {
        $mulai = now()->startOfMonth();
        $akhir = now()->endOfDay();

        // ========================
        // KAS MASUK
        // ========================

        $kasMasuk = Transaksi::whereBetween('tanggal_transaksi', [$mulai, $akhir])
            ->where('status_transaksi', '!=', 'batal')
            ->sum('total_bayar'); // yang benar-benar dibayar

        // ========================
        // KAS KELUAR (OPERASIONAL)
        // ========================

        $kasKeluar = 0;

        if (Schema::hasTable('pengeluarans')) {
            $kasKeluar = Pengeluaran::where(function ($q) use ($mulai, $akhir) {
                    $q->whereBetween('tanggal', [$mulai, $akhir])
                      ->orWhereBetween('tanggal_pengeluaran', [$mulai, $akhir]);
                })
                ->whereNull('stok_masuk_id') // PENTING: exclude pembelian stok
                ->get()
                ->sum(function ($item) {
                    return $item->jumlah ?? $item->jumlah_pengeluaran ?? 0;
                });
        }

        $arusKasBersih = $kasMasuk - $kasKeluar;

        return [
            Stat::make('Kas Masuk', 'Rp ' . number_format($kasMasuk, 0, ',', '.'))
                ->description('Uang masuk ke kas')
                ->color('success'),

            Stat::make('Kas Keluar', 'Rp ' . number_format($kasKeluar, 0, ',', '.'))
                ->description('Beban operasional')
                ->color('danger'),

            Stat::make('Arus Kas Bersih', 'Rp ' . number_format($arusKasBersih, 0, ',', '.'))
                ->description('Kas Masuk - Kas Keluar')
                ->color($arusKasBersih >= 0 ? 'success' : 'danger'),
        ];
    }
}
