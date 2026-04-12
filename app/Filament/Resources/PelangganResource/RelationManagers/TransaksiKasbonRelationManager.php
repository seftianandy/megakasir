<?php

namespace App\Filament\Resources\PelangganResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TransaksiKasbonRelationManager extends RelationManager
{
    protected static string $relationship = 'transaksis';

    protected static ?string $title = 'Riwayat Transaksi';

    protected static ?string $label = 'Transaksi';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nota_transaksi')
            ->columns([
                Tables\Columns\TextColumn::make('nota_transaksi')
                    ->label('No. Nota')
                    ->searchable()
                    ->copyable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('tanggal_transaksi')
                    ->label('Tanggal')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('grand_total')
                    ->label('Total Tagihan')
                    ->money('IDR')
                    ->sortable(),

                Tables\Columns\TextColumn::make('sisa_pembayaran')
                    ->label('Sisa Belum Dibayar')
                    ->money('IDR')
                    ->sortable()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success')
                    ->weight(fn ($state) => $state > 0 ? 'bold' : 'normal'),

                Tables\Columns\BadgeColumn::make('status_pembayaran')
                    ->label('Status')
                    ->colors([
                        'success' => 'lunas',
                        'danger'  => 'kasbon',
                        'warning' => 'cicilan',
                    ])
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'lunas'   => 'Lunas',
                        'kasbon'  => 'Kasbon',
                        'cicilan' => 'Cicilan',
                        default   => $state,
                    }),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Kasir')
                    ->toggleable()
                    ->toggledHiddenByDefault(),
            ])
            ->defaultSort('tanggal_transaksi', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status_pembayaran')
                    ->label('Status')
                    ->options([
                        'lunas'   => 'Lunas',
                        'kasbon'  => 'Kasbon',
                        'cicilan' => 'Cicilan',
                    ]),
            ])
            ->headerActions([])
            ->actions([])
            ->bulkActions([]);
    }
}
