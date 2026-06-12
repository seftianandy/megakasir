<?php

namespace App\Filament\Resources;

use App\Filament\Resources\SatuanProdukResource\Pages;
use App\Filament\Resources\SatuanProdukResource\RelationManagers;
use App\Filament\Clusters\DataProduk;
use App\Models\SatuanProduk;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class SatuanProdukResource extends Resource
{
    protected static ?string $model = SatuanProduk::class;

    protected static ?string $navigationIcon = 'carbon-product';

    protected static ?string $navigationLabel = 'Satuan Produk';

    protected static ?string $pluralModelLabel = 'Satuan Produk';

    protected static ?string $label = 'Satuan Produk';

    protected static ?string $slug = 'satuan-produk';

    protected static ?string $cluster = DataProduk::class;

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nama_satuan')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('singkatan')
                    ->maxLength(255),
                Forms\Components\TextInput::make('keterangan')
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama_satuan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('singkatan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('keterangan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                Tables\Columns\TextColumn::make('deleted_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\ForceDeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    // public static function canAccess(): bool
    // {
    //     return auth()->user()?->hasRole('admin');
    // }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSatuanProduks::route('/'),
            // 'create' => Pages\CreateSatuanProduk::route('/create'),
            // 'edit' => Pages\EditSatuanProduk::route('/{record}/edit'),
        ];
    }
}
