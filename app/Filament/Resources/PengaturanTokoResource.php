<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PengaturanTokoResource\Pages;
use App\Filament\Resources\PengaturanTokoResource\RelationManagers;
use App\Filament\Clusters\Pengaturan;
use App\Models\PengaturanToko;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Components\FileUpload;

class PengaturanTokoResource extends Resource
{
    protected static ?string $model = PengaturanToko::class;

    protected static ?string $navigationIcon = 'carbon-store';

    protected static ?string $navigationLabel = 'Pengaturan Toko';

    protected static ?string $pluralModelLabel = 'Pengaturan Toko';

    protected static ?string $label = 'Pengaturan Toko';

    protected static ?string $slug = 'pengaturan-toko';

    protected static ?string $cluster = Pengaturan::class;

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\TextInput::make('nama_toko')
                    ->required()
                    ->maxLength(255),
                Forms\Components\TextInput::make('alamat')
                    ->maxLength(255),
                Forms\Components\TextInput::make('telepon')
                    ->tel()
                    ->maxLength(255),
                Forms\Components\TextInput::make('email')
                    ->email()
                    ->maxLength(255),
                FileUpload::make('logo')
                    ->image()
                    ->disk('public')
                    ->directory('logos')
                    ->visibility('public')
                    ->maxSize(1024) // 1 MB
                    ->acceptedFileTypes(['image/*'])
                    ->optimize('png')
                    ->helperText('Logo asli disimpan apa adanya untuk tampilan UI. Sistem akan otomatis membuat versi siap-cetak yang sudah diresize dan dibinary-kan untuk struk.'),
                Forms\Components\Toggle::make('gunakan_opsi_pilihan_produk')
                    ->label('Gunakan opsi pilihan produk')
                    ->helperText('Aktif: pilih produk memakai select option. Nonaktif: gunakan input barcode only untuk scanner barcode.')
                    ->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\ImageColumn::make('logo')
                    ->disk('public')
                    ->size(50)
                    ->square(),
                Tables\Columns\TextColumn::make('nama_toko')
                    ->searchable(),
                Tables\Columns\TextColumn::make('alamat')
                    ->searchable(),
                Tables\Columns\TextColumn::make('telepon')
                    ->searchable(),
                Tables\Columns\TextColumn::make('email')
                    ->searchable(),
                Tables\Columns\IconColumn::make('gunakan_opsi_pilihan_produk')
                    ->label('Mode Produk')
                    ->boolean()
                    ->trueIcon('heroicon-o-list-bullet')
                    ->falseIcon('heroicon-o-qr-code')
                    ->tooltip(fn ($record) => $record->gunakan_opsi_pilihan_produk
                        ? 'Opsi pilihan'
                        : 'Barcode only'),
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

    // public static function canAccess(): bool
    // {
    //     return auth()->user()?->hasRole('admin') ?? false;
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
            'index' => Pages\ListPengaturanTokos::route('/'),
            // 'create' => Pages\CreatePengaturanToko::route('/create'),
            // 'edit' => Pages\EditPengaturanToko::route('/{record}/edit'),
        ];
    }
}
