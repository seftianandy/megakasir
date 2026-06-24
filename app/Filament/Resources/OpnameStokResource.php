<?php

namespace App\Filament\Resources;

use App\Filament\Resources\OpnameStokResource\Pages;
use App\Models\OpnameStok;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class OpnameStokResource extends Resource
{
    protected static ?string $model = OpnameStok::class;

    protected static ?string $navigationIcon = null;

    protected static ?string $navigationLabel = 'Penyesuaian Stok / Opname';

    protected static ?string $pluralModelLabel = 'Penyesuaian Stok / Opname';

    protected static ?string $label = 'Penyesuaian Stok / Opname';

    protected static ?string $slug = 'opname-stok';

    protected static ?string $navigationGroup = 'Mutasi Stok';

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nomor_opname')
                    ->label('Nomor Opname')
                    ->required()
                    ->disabled(),

                Forms\Components\DatePicker::make('tanggal_opname')
                    ->label('Tanggal Opname')
                    ->required()
                    ->native(false)
                    ->disabled(),

                Forms\Components\Textarea::make('deskripsi')
                    ->label('Deskripsi')
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nomor_opname')
                    ->label('Nomor Opname')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('tanggal_opname')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('deskripsi')
                    ->label('Deskripsi')
                    ->limit(50)
                    ->searchable(),

                Tables\Columns\TextColumn::make('jumlah_produk')
                    ->label('Jml Produk')
                    ->alignCenter()
                    ->badge(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Dibuat Oleh')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('tanggal_opname', 'desc')
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ]);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ])
            ->latest('tanggal_opname');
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
            'index'  => Pages\ListOpnameStoks::route('/'),
            'create' => Pages\CreateOpnameStok::route('/create'),
            'view'   => Pages\ViewOpnameStok::route('/{record}'),
            'edit'   => Pages\EditOpnameStok::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) OpnameStok::bulanIni()->count();
    }
}
