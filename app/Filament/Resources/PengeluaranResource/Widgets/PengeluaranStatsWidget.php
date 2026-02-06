<?php

namespace App\Filament\Resources\PengeluaranResource\Widgets;

use App\Models\Pengeluaran;
use App\Models\KategoriPengeluaran;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\DB;

class PengeluaranStatsWidget extends BaseWidget
{
    protected function getStats(): array
    {
        // Total semua pengeluaran
        $totalPengeluaran = Pengeluaran::get()->sum('jumlah');

        // Pengeluaran bulan ini
        $pengeluaranBulanIni = Pengeluaran::where(function ($q) {
            $q->whereBetween('tanggal_pengeluaran', [
                now()->startOfMonth(),
                now()->endOfMonth()
            ])->orWhereBetween('tanggal', [
                now()->startOfMonth(),
                now()->endOfMonth()
            ]);
        })->get()->sum('jumlah');

        // Pengeluaran bulan lalu
        $pengeluaranBulanLalu = Pengeluaran::where(function ($q) {
            $q->whereBetween('tanggal_pengeluaran', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth()
            ])->orWhereBetween('tanggal', [
                now()->subMonth()->startOfMonth(),
                now()->subMonth()->endOfMonth()
            ]);
        })->get()->sum('jumlah');

        // Hitung persentase perubahan
        $persentasePerubahan = 0;
        $deskripsiPerubahan = 'Sama dengan bulan lalu';

        if ($pengeluaranBulanLalu > 0) {
            $persentasePerubahan = (($pengeluaranBulanIni - $pengeluaranBulanLalu) / $pengeluaranBulanLalu) * 100;

            if ($persentasePerubahan > 0) {
                $deskripsiPerubahan = '+' . number_format($persentasePerubahan, 1) . '% dari bulan lalu';
            } elseif ($persentasePerubahan < 0) {
                $deskripsiPerubahan = number_format($persentasePerubahan, 1) . '% dari bulan lalu';
            }
        }

        // Pengeluaran operasional vs pembelian bulan ini
        $operasionalBulanIni = Pengeluaran::operasional()
            ->where(function ($q) {
                $q->whereBetween('tanggal_pengeluaran', [
                    now()->startOfMonth(),
                    now()->endOfMonth()
                ])->orWhereBetween('tanggal', [
                    now()->startOfMonth(),
                    now()->endOfMonth()
                ]);
            })->get()->sum('jumlah');

        $pembelianBulanIni = Pengeluaran::pembelian()
            ->where(function ($q) {
                $q->whereBetween('tanggal_pengeluaran', [
                    now()->startOfMonth(),
                    now()->endOfMonth()
                ])->orWhereBetween('tanggal', [
                    now()->startOfMonth(),
                    now()->endOfMonth()
                ]);
            })->get()->sum('jumlah');

        // Kategori terbesar bulan ini
        $kategoriTerbesar = Pengeluaran::operasional()
            ->where(function ($q) {
                $q->whereBetween('tanggal_pengeluaran', [
                    now()->startOfMonth(),
                    now()->endOfMonth()
                ])->orWhereBetween('tanggal', [
                    now()->startOfMonth(),
                    now()->endOfMonth()
                ]);
            })
            ->whereNotNull('kategori_pengeluaran_id')
            ->with('kategori')
            ->get()
            ->groupBy('kategori_pengeluaran_id')
            ->map(fn ($items) => $items->sum('jumlah'))
            ->sortDesc()
            ->first();

        $namaKategoriTerbesar = '';
        if ($kategoriTerbesar) {
            $kategoriId = Pengeluaran::operasional()
                ->where(function ($q) {
                    $q->whereBetween('tanggal_pengeluaran', [
                        now()->startOfMonth(),
                        now()->endOfMonth()
                    ])->orWhereBetween('tanggal', [
                        now()->startOfMonth(),
                        now()->endOfMonth()
                    ]);
                })
                ->whereNotNull('kategori_pengeluaran_id')
                ->select('kategori_pengeluaran_id', DB::raw('SUM(COALESCE(jumlah, jumlah_pengeluaran)) as total'))
                ->groupBy('kategori_pengeluaran_id')
                ->orderByDesc('total')
                ->first();

            if ($kategoriId) {
                $kategori = KategoriPengeluaran::find($kategoriId->kategori_pengeluaran_id);
                $namaKategoriTerbesar = $kategori ? $kategori->nama_kategori : '-';
            }
        }

        return [
            Stat::make('Total Pengeluaran', 'Rp ' . number_format($totalPengeluaran, 0, ',', '.'))
                ->description('Semua pengeluaran')
                ->descriptionIcon('heroicon-o-arrow-trending-up')
                ->color('danger')
                ->chart([7, 8, 6, 9, 7, 10, 8, 11]),

            Stat::make('Pengeluaran Bulan Ini', 'Rp ' . number_format($pengeluaranBulanIni, 0, ',', '.'))
                ->description($deskripsiPerubahan)
                ->descriptionIcon($persentasePerubahan >= 0 ? 'heroicon-o-arrow-trending-up' : 'heroicon-o-arrow-trending-down')
                ->descriptionColor($persentasePerubahan >= 0 ? 'danger' : 'success')
                ->color('warning')
                ->chart([5, 6, 7, 8, 6, 9, 7, 10]),

            Stat::make('Operasional Bulan Ini', 'Rp ' . number_format($operasionalBulanIni, 0, ',', '.'))
                ->description('Pembelian: Rp ' . number_format($pembelianBulanIni, 0, ',', '.'))
                ->descriptionIcon('heroicon-o-shopping-cart')
                ->color('info')
                ->chart([3, 4, 5, 6, 5, 7, 6, 8]),

            Stat::make('Kategori Terbesar', $namaKategoriTerbesar ?: '-')
                ->description('Rp ' . number_format($kategoriTerbesar ?? 0, 0, ',', '.'))
                ->descriptionIcon('heroicon-o-chart-bar')
                ->color('primary')
                ->chart([2, 3, 4, 3, 5, 4, 6, 5]),
        ];
    }
}
