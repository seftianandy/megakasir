<?php

namespace App\Filament\Resources;

use App\Filament\Resources\StokPenyesuaianResource\Pages;
use App\Filament\Resources\StokPenyesuaianResource\RelationManagers;
use App\Filament\Clusters\Stok;
use App\Models\StokPenyesuaian;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class StokPenyesuaianResource extends Resource
{
    protected static ?string $model = StokPenyesuaian::class;

    protected static ?string $navigationIcon = 'fluentui-box-edit-24-o';

    protected static ?string $navigationLabel = 'Penyesuaian Stok / Opname';

    protected static ?string $pluralModelLabel = 'Penyesuaian Stok / Opname';

    protected static ?string $label = 'Penyesuaian Stok / Opname';

    protected static ?string $cluster = Stok::class;

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('produk_id')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('stok_sistem')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('stok_fisik')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('selisih')
                    ->required()
                    ->numeric(),
                Forms\Components\TextInput::make('keterangan')
                    ->maxLength(255),
                Forms\Components\DatePicker::make('tanggal_penyesuaian')
                    ->required(),
                Forms\Components\TextInput::make('user_id')
                    ->numeric(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('produk_id')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('stok_sistem')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('stok_fisik')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('selisih')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('keterangan')
                    ->searchable(),
                Tables\Columns\TextColumn::make('tanggal_penyesuaian')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('user_id')
                    ->numeric()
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
            ])
            ->latest();
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasRole('admin');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListStokPenyesuaians::route('/'),
            // 'create' => Pages\CreateStokPenyesuaian::route('/create'),
            // 'edit' => Pages\EditStokPenyesuaian::route('/{record}/edit'),
        ];
    }
}
