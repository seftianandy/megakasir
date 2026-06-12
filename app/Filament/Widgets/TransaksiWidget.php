<?php

namespace App\Filament\Widgets;

use App\Models\Transaksi;
use App\Models\Pengeluaran;
use App\Models\DetailTransaksi;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TransaksiWidget extends BaseWidget
{
    protected function getStats(): array
    {
        $today = Carbon::today();
        $yesterday = Carbon::yesterday();

        // Transaksi total
        $totalTransaksi = Transaksi::count();

        // Transaksi hari ini dan kemarin
        $todayTransaksi = Transaksi::whereDate('created_at', $today)->count();
        $yesterdayTransaksi = Transaksi::whereDate('created_at', $yesterday)->count();

        // Hitung persentase naik/turun
        $persentase = $yesterdayTransaksi == 0
            ? ($todayTransaksi > 0 ? 100 : 0)
            : round((($todayTransaksi - $yesterdayTransaksi) / $yesterdayTransaksi) * 100, 2);

        $warna = $persentase >= 0 ? 'success' : 'danger';
        $ikon = $persentase >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down';

        // Pemasukan hari ini
        $pemasukan = Transaksi::sum('total_setelah_diskon');

        $laba = DetailTransaksi::with('produk')->get()->sum(function ($detail) {
            $hargaJual = $detail->harga_satuan; // harga jual per item
            $hargaBeli = $detail->produk->harga_beli ?? 0;
            $jumlah = $detail->jumlah;
            return ($hargaJual - $hargaBeli) * $jumlah;
        });


        // Pengeluaran
        $pengeluaran = Pengeluaran::sum('jumlah_pengeluaran');

        // Grafik 7 hari terakhir pemasukan
        $chartData = [];
        for ($i = 6; $i >= 0; $i--) {
            $tanggal = Carbon::today()->subDays($i);
            $jumlah = Transaksi::whereDate('created_at', $tanggal)->sum('total_setelah_diskon');
            $chartData[] = (float) $jumlah;
        }

        return [
            Stat::make('Transaksi', number_format($totalTransaksi))
                ->description(abs($persentase) . '% ' . ($persentase >= 0 ? 'naik' : 'turun'))
                ->descriptionIcon($ikon)
                ->color($warna),

            Stat::make('Pemasukan (Penjualan)', 'Rp ' . number_format($pemasukan, 0, ',', '.'))
                ->description('Total penjualan')
                ->descriptionIcon('heroicon-m-currency-dollar')
                ->color('success')
                ->chart($chartData),

            Stat::make('Pengeluaran', 'Rp ' . number_format($pengeluaran, 0, ',', '.'))
                ->description('Total pengeluaran')
                ->descriptionIcon('heroicon-m-banknotes')
                ->color('danger')
                ->chart($chartData),

            Stat::make('Laba Penjualan', 'Rp ' . number_format($laba, 0, ',', '.'))
                ->description('Keuntungan')
                ->descriptionIcon('heroicon-m-calculator')
                ->color($laba >= 0 ? 'info' : 'danger')
                ->chart($chartData),
        ];
    }
}
