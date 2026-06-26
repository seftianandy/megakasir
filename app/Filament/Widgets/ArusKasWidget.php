<?php

namespace App\Filament\Widgets;

use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use App\Models\Transaksi;
use App\Models\Pengeluaran;
use App\Models\PembayaranKasbon;
use Illuminate\Support\Carbon;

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

        // Exclude transaksi yang pernah lewat kasbon (lalu lunas karena dicicil penuh) —
        // sudah terhitung di $kasMasukKasbon di bawah berdasarkan PembayaranKasbon.
        $kasMasukLunas = Transaksi::whereBetween('tanggal_transaksi', [$mulai, $akhir])
            ->where('status_transaksi', '!=', 'batal')
            ->where('status_pembayaran', 'lunas')
            ->whereDoesntHave('pembayaranKasbon')
            ->sum('total_bayar');

        // Pembayaran kasbon/cicilan (DP awal + pelunasan susulan) berdasarkan tanggal_bayar aktual
        $kasMasukKasbon = PembayaranKasbon::whereBetween('tanggal_bayar', [$mulai, $akhir])
            ->whereHas('transaksi', fn ($q) => $q->where('status_transaksi', '!=', 'batal'))
            ->sum('jumlah_bayar');

        $kasMasuk = $kasMasukLunas + $kasMasukKasbon;

        // ========================
        // KAS KELUAR (OPERASIONAL)
        // ========================

        // NB: 'jumlah' & 'jumlah_pengeluaran' adalah kolom format baru/lama untuk NILAI YANG SAMA
        // (disinkron lewat accessor/hook di model Pengeluaran), jadi tidak boleh dijumlah bersamaan
        // di SQL (akan menghitung dua kali). Pakai accessor getJumlahAttribute() lewat collection sum.
        $kasKeluar = Pengeluaran::where(function ($q) use ($mulai, $akhir) {
                $q->whereBetween('tanggal', [$mulai, $akhir])
                  ->orWhereBetween('tanggal_pengeluaran', [$mulai, $akhir]);
            })
            ->whereNull('stok_masuk_id') // PENTING: exclude pembelian stok
            ->get()
            ->sum(fn ($item) => $item->jumlah ?? $item->jumlah_pengeluaran ?? 0);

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
