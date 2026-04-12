<?php

namespace App\Filament\Resources\PembayaranKasbonResource\Pages;

use App\Filament\Resources\PembayaranKasbonResource;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewPembayaranKasbon extends ViewRecord
{
    protected static string $resource = PembayaranKasbonResource::class;

    protected static ?string $title = 'Detail Pembayaran Kasbon';

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Infolists\Components\Section::make('Informasi Pembayaran')
                    ->schema([
                        Infolists\Components\TextEntry::make('pelanggan.nama')
                            ->label('Pelanggan')
                            ->weight('bold')
                            ->size('lg'),

                        Infolists\Components\TextEntry::make('transaksi.nota_transaksi')
                            ->label('No. Nota Transaksi')
                            ->copyable(),

                        Infolists\Components\TextEntry::make('tanggal_bayar')
                            ->label('Tanggal Bayar')
                            ->dateTime('d F Y, H:i'),

                        Infolists\Components\TextEntry::make('jumlah_bayar')
                            ->label('Jumlah Dibayar')
                            ->money('IDR')
                            ->weight('bold')
                            ->size('lg')
                            ->color('success'),

                        Infolists\Components\TextEntry::make('metodePembayaran.nama_metode')
                            ->label('Metode Pembayaran')
                            ->badge()
                            ->color('info'),

                        Infolists\Components\TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->color(fn ($state) => match ($state) {
                                'lunas'   => 'success',
                                'sebagian' => 'warning',
                                default   => 'gray',
                            })
                            ->formatStateUsing(fn ($state) => match ($state) {
                                'lunas'   => 'Lunas',
                                'sebagian' => 'Sebagian',
                                default   => ucfirst($state),
                            }),

                        Infolists\Components\TextEntry::make('catatan')
                            ->label('Catatan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(3),

                Infolists\Components\Section::make('Informasi Transaksi Terkait')
                    ->schema([
                        Infolists\Components\TextEntry::make('transaksi.tanggal_transaksi')
                            ->label('Tanggal Transaksi')
                            ->dateTime('d F Y, H:i'),

                        Infolists\Components\TextEntry::make('transaksi.grand_total')
                            ->label('Total Tagihan Asal')
                            ->money('IDR'),

                        Infolists\Components\TextEntry::make('transaksi.sisa_pembayaran')
                            ->label('Sisa Tagihan Setelah Pembayaran Ini')
                            ->money('IDR')
                            ->color(fn ($state) => $state > 0 ? 'danger' : 'success')
                            ->weight('bold'),

                        Infolists\Components\TextEntry::make('transaksi.status_pembayaran')
                            ->label('Status Transaksi')
                            ->badge()
                            ->color(fn ($state) => match ($state) {
                                'lunas'  => 'success',
                                'kasbon' => 'danger',
                                default  => 'gray',
                            })
                            ->formatStateUsing(fn ($state) => match ($state) {
                                'lunas'  => 'Lunas',
                                'kasbon' => 'Kasbon',
                                default  => ucfirst($state),
                            }),
                    ])
                    ->columns(4)
                    ->visible(fn ($record) => $record->transaksi !== null),

                Infolists\Components\Section::make('Informasi Sistem')
                    ->schema([
                        Infolists\Components\TextEntry::make('user.name')
                            ->label('Dicatat Oleh'),

                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Waktu Input')
                            ->dateTime('d F Y, H:i'),
                    ])
                    ->columns(2),
            ]);
    }
}
