<?php

namespace App\Filament\Resources\NotaPembelianResource\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class LogsRelationManager extends RelationManager
{
    protected static string $relationship = 'logs';
    protected static ?string $title       = 'Riwayat Status';

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i:s')
                    ->sortable(),

                Tables\Columns\TextColumn::make('status_dari')
                    ->label('Dari')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'order'   => 'warning',
                        'proses'  => 'info',
                        'selesai' => 'success',
                        default   => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => $state
                        ? \App\Models\NotaPembelian::labelStatus($state)
                        : '— (Baru)'
                    ),

                Tables\Columns\TextColumn::make('status_ke')
                    ->label('Ke')
                    ->badge()
                    ->color(fn ($state) => match ($state) {
                        'order'   => 'warning',
                        'proses'  => 'info',
                        'selesai' => 'success',
                        default   => 'gray',
                    })
                    ->formatStateUsing(fn ($state) => $state
                        ? \App\Models\NotaPembelian::labelStatus($state)
                        : '—'
                    ),

                Tables\Columns\TextColumn::make('catatan')
                    ->label('Catatan')
                    ->wrap()
                    ->placeholder('—'),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Oleh')
                    ->placeholder('Sistem'),
            ])
            ->defaultSort('created_at', 'asc')
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
