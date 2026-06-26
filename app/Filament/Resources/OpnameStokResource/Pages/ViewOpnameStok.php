<?php

namespace App\Filament\Resources\OpnameStokResource\Pages;

use App\Filament\Resources\OpnameStokResource;
use App\Models\StokPenyesuaian;
use Filament\Actions;
use Filament\Infolists\Components;
use Filament\Infolists\Infolist;
use Filament\Resources\Pages\ViewRecord;

class ViewOpnameStok extends ViewRecord
{
    protected static string $resource = OpnameStokResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->hidden(fn () => $this->record->trashed() || now()->diffInDays($this->record->tanggal_opname, true) > 7),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                Components\Section::make('Informasi Opname')
                    ->schema([
                        Components\Grid::make(2)
                            ->schema([
                                Components\TextEntry::make('nomor_opname')
                                    ->label('Nomor Opname'),
                                Components\TextEntry::make('tanggal_opname')
                                    ->label('Tanggal Opname')
                                    ->date('d F Y'),
                                Components\TextEntry::make('user.name')
                                    ->label('Dibuat Oleh'),
                                Components\TextEntry::make('created_at')
                                    ->label('Waktu Pencatatan')
                                    ->dateTime('d F Y H:i'),
                            ]),
                        Components\TextEntry::make('deskripsi')
                            ->label('Deskripsi')
                            ->placeholder('Tidak ada deskripsi')
                            ->columnSpanFull(),
                    ]),

                Components\Section::make('Detail Produk')
                    ->schema([
                        Components\RepeatableEntry::make('stokPenyesuaians')
                            ->label('')
                            ->schema([
                                Components\Grid::make(5)
                                    ->schema([
                                        Components\TextEntry::make('produk.nama_produk')
                                            ->label('Produk')
                                            ->columnSpan(2),
                                        Components\TextEntry::make('stok_sistem')
                                            ->label('Stok Sistem')
                                            ->formatStateUsing(fn ($state, $record) => $record->produk?->formatJumlahTerkecil((int) $state) ?? $state),
                                        Components\TextEntry::make('stok_fisik')
                                            ->label('Stok Fisik')
                                            ->formatStateUsing(fn ($state, $record) => $record->produk?->formatJumlahTerkecil((int) $state) ?? $state),
                                        Components\TextEntry::make('selisih')
                                            ->label('Selisih')
                                            ->badge()
                                            ->color(fn ($state) => $state > 0 ? 'success' : ($state < 0 ? 'danger' : 'gray'))
                                            ->formatStateUsing(function ($state, $record) {
                                                $prefix = $state > 0 ? '+' : ($state < 0 ? '-' : '');
                                                return $prefix . ($record->produk?->formatJumlahTerkecil(abs((int) $state)) ?? abs((int) $state));
                                            }),
                                    ]),
                                Components\TextEntry::make('keterangan')
                                    ->label('Keterangan')
                                    ->placeholder('—')
                                    ->columnSpanFull(),
                            ])
                            ->contained(true),
                    ])
                    ->visible(fn () => StokPenyesuaian::where('opname_stok_id', $this->record->id)->exists()),
            ]);
    }
}
