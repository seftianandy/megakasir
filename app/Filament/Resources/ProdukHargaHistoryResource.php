<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ProdukHargaHistoryResource\Pages;
use App\Filament\Resources\ProdukHargaHistoryResource\RelationManagers;
use App\Filament\Clusters\DataProduk;
use App\Models\ProdukHargaHistory;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class ProdukHargaHistoryResource extends Resource
{
    protected static ?string $model = ProdukHargaHistory::class;

    protected static ?string $navigationIcon = 'fluentui-history-28-o';

    protected static ?string $navigationLabel = 'Log Perubahan Harga';

    protected static ?string $pluralModelLabel = 'Log Perubahan Harga';

    protected static ?string $label = 'Log Perubahan Harga';

    protected static ?string $cluster = DataProduk::class;

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('produk_id')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('tipe')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('harga')
                    ->required()
                    ->numeric(),
                Forms\Components\DateTimePicker::make('mulai_berlaku'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('mulai_berlaku', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('produk.nama_produk')
                    ->label('Produk')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('tipe')
                    ->label('Tipe Harga')
                    ->badge(function ($record) {
                        return match ($record) {
                            'beli' => 'Beli',
                            'jual' => 'Jual',
                            default => 'Lainnya',
                        };
                    })
                    ->colors([
                        'info' => 'beli',
                        'success' => 'jual',
                    ])
                    ->icon(function ($record) {
                        return match ($record->tipe) {
                            'beli' => 'fluentui-arrow-circle-down-28-o',
                            'jual' => 'fluentui-arrow-circle-up-28-o',
                            default => 'fluentui-arrow-circle-down-up-20',
                        };
                    })
                    ->searchable(),
                Tables\Columns\TextColumn::make('harga')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('mulai_berlaku')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
            ])
            ->actions([
                // Tables\Actions\EditAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    // Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('admin');
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListProdukHargaHistories::route('/'),
        ];
    }
}
