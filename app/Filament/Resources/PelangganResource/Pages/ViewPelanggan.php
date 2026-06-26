<?php

namespace App\Filament\Resources\PelangganResource\Pages;

use App\Filament\Resources\PelangganResource;
use Filament\Actions;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewPelanggan extends ViewRecord
{
    protected static string $resource = PelangganResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Data Pelanggan')
                    ->schema([
                        Infolists\Components\TextEntry::make('nama')
                            ->label('Nama Pelanggan')
                            ->weight('bold')
                            ->size('lg'),

                        Infolists\Components\TextEntry::make('telepon')
                            ->label('Telepon')
                            ->icon('heroicon-o-phone')
                            ->copyable()
                            ->placeholder('-'),

                        Infolists\Components\TextEntry::make('alamat')
                            ->label('Alamat')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Infolists\Components\Section::make('Ringkasan Kasbon')
                    ->schema([
                        Infolists\Components\TextEntry::make('saldo_kasbon')
                            ->label('Total Piutang Berjalan')
                            ->money('IDR')
                            ->size('lg')
                            ->weight('bold')
                            ->color(fn ($record) => $record->saldo_kasbon > 0 ? 'danger' : 'success'),

                        Infolists\Components\TextEntry::make('transaksis_kasbon_count')
                            ->label('Transaksi Kasbon Belum Lunas')
                            ->state(fn ($record) => $record->transaksis()
                                ->kasbon()
                                ->where(fn ($q) => $q
                                    ->whereNull('status_transaksi')
                                    ->orWhere('status_transaksi', '!=', 'batal')
                                )
                                ->count() . ' transaksi')
                            ->badge()
                            ->color(fn ($record) => $record->transaksis()
                                ->kasbon()
                                ->where(fn ($q) => $q
                                    ->whereNull('status_transaksi')
                                    ->orWhere('status_transaksi', '!=', 'batal')
                                )
                                ->count() > 0 ? 'danger' : 'success'),

                        Infolists\Components\TextEntry::make('total_transaksi')
                            ->label('Total Semua Transaksi')
                            ->state(fn ($record) => $record->transaksis()->count() . ' transaksi')
                            ->badge()
                            ->color('info'),

                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Terdaftar Sejak')
                            ->date('d F Y'),
                    ])
                    ->columns(4),
            ]);
    }
}
