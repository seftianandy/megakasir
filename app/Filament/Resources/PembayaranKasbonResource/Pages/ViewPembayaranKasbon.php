<?php

namespace App\Filament\Resources\PembayaranKasbonResource\Pages;

use App\Filament\Resources\PembayaranKasbonResource;
use App\Models\PembayaranKasbon;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewPembayaranKasbon extends ViewRecord
{
    protected static string $resource = PembayaranKasbonResource::class;

    protected static ?string $title = 'Detail Pembayaran Kasbon';

    public function infolist(Infolist $infolist): Infolist
    {
        $record = $this->record;

        return $infolist
            ->schema([
                // ── Informasi Pembayaran ──────────────────────────────
                Infolists\Components\Section::make('Informasi Pembayaran')
                    ->schema([
                        Infolists\Components\TextEntry::make('pelanggan.nama')
                            ->label('Pelanggan')
                            ->weight('bold')
                            ->size('lg'),

                        Infolists\Components\TextEntry::make('tanggal_bayar')
                            ->label('Tanggal Bayar')
                            ->dateTime('d/m/Y H:i'),

                        Infolists\Components\TextEntry::make('jumlah_bayar')
                            ->label('Jumlah Dibayar')
                            ->money('IDR')
                            ->weight('bold')
                            ->size('lg')
                            ->color('success'),

                        Infolists\Components\TextEntry::make('metodePembayaran.nama_metode')
                            ->label('Metode')
                            ->badge()
                            ->color('info')
                            ->placeholder('-'),

                        Infolists\Components\TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->color(fn ($state) => match ($state) {
                                'lunas'    => 'success',
                                'sebagian' => 'warning',
                                default    => 'gray',
                            })
                            ->formatStateUsing(fn ($state) => match ($state) {
                                'lunas'    => 'Lunas',
                                'sebagian' => 'Sebagian',
                                default    => ucfirst($state),
                            }),

                        Infolists\Components\TextEntry::make('catatan')
                            ->label('Catatan')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])
                    ->columns(3),

                // ── Ringkasan Transaksi ──────────────────────────────
                Infolists\Components\Section::make('Ringkasan Transaksi')
                    ->schema([
                        Infolists\Components\TextEntry::make('transaksi.nota_transaksi')
                            ->label('No. Nota')
                            ->copyable()
                            ->weight('bold'),

                        Infolists\Components\TextEntry::make('transaksi.tanggal_transaksi')
                            ->label('Tanggal Transaksi')
                            ->dateTime('d/m/Y H:i'),

                        Infolists\Components\TextEntry::make('transaksi_grand_total')
                            ->label('Total Tagihan')
                            ->state(fn () => $record->transaksi
                                ? (float) $record->transaksi->getGrandTotalValue()
                                : null)
                            ->money('IDR'),

                        Infolists\Components\TextEntry::make('transaksi_total_dibayar')
                            ->label('Total Dibayar')
                            ->state(fn () => $record->transaksi
                                ? (float) $record->transaksi->pembayaranKasbon->sum('jumlah_bayar')
                                : (float) $record->jumlah_bayar)
                            ->money('IDR')
                            ->weight('bold')
                            ->color('success'),

                        Infolists\Components\TextEntry::make('transaksi.sisa_pembayaran')
                            ->label('Sisa Tagihan')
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
                                default  => ucfirst($state ?? '-'),
                            }),
                    ])
                    ->columns(3)
                    ->visible(fn () => $record->transaksi !== null),

                // ── Riwayat Pembayaran ───────────────────────────────
                Infolists\Components\ViewEntry::make('riwayat_pembayaran')
                    ->view('filament.resources.pembayaran-kasbon-resource.pages.partials.riwayat-pembayaran')
                    ->viewData(['record' => $record])
                    ->columnSpanFull()
                    ->visible(fn () => $record->transaksi !== null),

                // ── Sistem ───────────────────────────────────────────
                Infolists\Components\Section::make('Informasi Sistem')
                    ->schema([
                        Infolists\Components\TextEntry::make('user.name')
                            ->label('Dicatat Oleh'),

                        Infolists\Components\TextEntry::make('created_at')
                            ->label('Waktu Input')
                            ->dateTime('d/m/Y H:i'),
                    ])
                    ->columns(2)
                    ->collapsed(),
            ]);
    }
}
