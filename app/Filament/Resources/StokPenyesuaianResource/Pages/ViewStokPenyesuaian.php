<?php
// File: app/Filament/Resources/StokPenyesuaianResource/Pages/ViewStokPenyesuaian.php

namespace App\Filament\Resources\StokPenyesuaianResource\Pages;

use App\Filament\Resources\StokPenyesuaianResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;
use Filament\Infolists\Infolist;
use Filament\Infolists\Components;

class ViewStokPenyesuaian extends ViewRecord
{
    protected static string $resource = StokPenyesuaianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->hidden(fn () => $this->record->trashed() || now()->diffInDays($this->record->tanggal_penyesuaian) > 7),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Components\Section::make('Informasi Produk')
                    ->schema([
                        Components\Grid::make(2)
                            ->schema([
                                Components\TextEntry::make('produk.nama_produk')
                                    ->label('Nama Produk'),
                                Components\TextEntry::make('produk.kode_produk')
                                    ->label('Kode Produk'),
                                Components\TextEntry::make('produk.kategoriProduk.nama_kategori')
                                    ->label('Kategori'),
                                Components\TextEntry::make('produk.satuan.nama_satuan')
                                    ->label('Satuan'),
                            ]),
                    ]),

                Components\Section::make('Detail Penyesuaian')
                    ->schema([
                        Components\Grid::make(3)
                            ->schema([
                                Components\TextEntry::make('stok_sistem')
                                    ->label('Stok Sistem')
                                    ->badge()
                                    ->color('info'),
                                Components\TextEntry::make('stok_fisik')
                                    ->label('Stok Fisik (Hasil Opname)')
                                    ->badge()
                                    ->color('success'),
                                Components\TextEntry::make('selisih')
                                    ->label('Selisih')
                                    ->formatStateUsing(fn ($state) => ($state > 0 ? '+' : '') . $state)
                                    ->badge()
                                    ->color(fn ($state) =>
                                        $state > 0 ? 'success' :
                                        ($state < 0 ? 'danger' : 'gray')
                                    ),
                            ]),

                        Components\TextEntry::make('tanggal_penyesuaian')
                            ->label('Tanggal Penyesuaian')
                            ->date('d F Y'),

                        Components\TextEntry::make('keterangan')
                            ->label('Keterangan')
                            ->placeholder('Tidak ada keterangan'),
                    ]),

                // Info Stok Keluar jika ada
                Components\Section::make('Detail Stok Keluar')
                    ->schema([
                        Components\TextEntry::make('stokKeluar.id')
                            ->label('ID Stok Keluar')
                            ->badge()
                            ->color('warning'),

                        Components\TextEntry::make('stokKeluar.jumlah')
                            ->label('Jumlah Keluar')
                            ->formatStateUsing(fn ($state) => number_format($state) . ' unit'),

                        Components\TextEntry::make('stokKeluar.harga_beli')
                            ->label('Total Kerugian (HPP)')
                            ->money('IDR'),

                        Components\TextEntry::make('stokKeluar.pengeluaran.jumlah_pengeluaran')
                            ->label('Tercatat di Pengeluaran')
                            ->money('IDR')
                            ->placeholder('Belum tercatat'),
                    ])
                    ->visible(fn ($record) => $record->stok_keluar_id !== null && $record->stokKeluar !== null)
                    ->collapsible(),

                Components\Section::make('Informasi Pencatatan')
                    ->schema([
                        Components\Grid::make(2)
                            ->schema([
                                Components\TextEntry::make('user.name')
                                    ->label('Dicatat Oleh'),
                                Components\TextEntry::make('created_at')
                                    ->label('Waktu Pencatatan')
                                    ->dateTime('d F Y H:i'),
                            ]),
                    ]),

                Components\Section::make('Status')
                    ->schema([
                        Components\TextEntry::make('deleted_at')
                            ->label('Status')
                            ->formatStateUsing(fn ($state) => $state ? 'Dihapus (Soft Delete)' : 'Aktif')
                            ->badge()
                            ->color(fn ($state) => $state ? 'danger' : 'success'),
                    ])
                    ->visible(fn ($record) => $record->trashed()),
            ]);
    }
}
