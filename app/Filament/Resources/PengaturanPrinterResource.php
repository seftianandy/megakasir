<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PengaturanPrinterResource\Pages;
use App\Filament\Resources\PengaturanPrinterResource\RelationManagers;
use App\Filament\Clusters\Pengaturan;
use App\Models\PengaturanPrinter;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PengaturanPrinterResource extends Resource
{
    protected static ?string $model = PengaturanPrinter::class;

    protected static ?string $navigationIcon = 'fluentui-print-48-o';

    protected static ?string $navigationLabel = 'Pengaturan Printer';

    protected static ?string $pluralModelLabel = 'Pengaturan Printer';

    protected static ?string $label = 'Pengaturan Printer';

    protected static ?string $cluster = Pengaturan::class;

    protected static ?int $navigationSort = 2;


    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nama_printer')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('windows_print_connector')
                    ->maxLength(255),
                Forms\Components\TextInput::make('linux_print_connector')
                    ->maxLength(255),
                Forms\Components\TextInput::make('macos_print_connector')
                    ->maxLength(255),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama_printer')
                    ->searchable(),
                Tables\Columns\TextColumn::make('windows_print_connector')
                    ->searchable(),
                Tables\Columns\TextColumn::make('linux_print_connector')
                    ->searchable(),
                Tables\Columns\TextColumn::make('macos_print_connector')
                    ->searchable(),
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
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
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
            'index' => Pages\ListPengaturanPrinters::route('/'),
            // 'create' => Pages\CreatePengaturanPrinter::route('/create'),
            'edit' => Pages\EditPengaturanPrinter::route('/{record}/edit'),
        ];
    }
}
