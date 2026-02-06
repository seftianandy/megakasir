<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PajakPpnResource\Pages;
use App\Filament\Clusters\Master;
use App\Models\PajakPpn;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PajakPpnResource extends Resource
{
    protected static ?string $model = PajakPpn::class;

    protected static ?string $navigationIcon = 'heroicon-o-calculator';

    protected static ?string $navigationLabel = 'Pajak PPN';

    protected static ?string $pluralModelLabel = 'Pajak PPN';

    protected static ?string $label = 'Pajak PPN';

    protected static ?string $navigationGroup = 'Diskon Promosi & Pajak';

    protected static ?string $slug = 'pajak-ppn';

    protected static ?string $cluster = Master::class;

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Pajak')
                    ->schema([
                        Forms\Components\TextInput::make('nama')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->label('Nama Pajak')
                            ->placeholder('Contoh: PPN 11%')
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('persen')
                            ->required()
                            ->numeric()
                            ->suffix('%')
                            ->minValue(0)
                            ->maxValue(100)
                            ->step(0.01)
                            ->label('Persentase Pajak')
                            ->placeholder('11.00')
                            ->helperText('Masukkan persentase pajak (contoh: 11 untuk PPN 11%)'),

                        Forms\Components\DatePicker::make('tanggal_berlaku')
                            ->label('Tanggal Berlaku')
                            ->default(now())
                            ->helperText('Tanggal mulai berlaku pajak ini'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Status Aktif')
                            ->default(true)
                            ->helperText('Hanya satu pajak yang bisa aktif pada satu waktu')
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set, $record) {
                                if ($state && $record) {
                                    // Nonaktifkan pajak lain jika ini diaktifkan
                                    PajakPpn::where('id', '!=', $record->id)
                                        ->update(['is_active' => false]);
                                }
                            }),

                        Forms\Components\Textarea::make('keterangan')
                            ->maxLength(65535)
                            ->columnSpanFull()
                            ->rows(3)
                            ->label('Keterangan'),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama')
                    ->searchable()
                    ->sortable()
                    ->label('Nama Pajak')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('persen')
                    ->formatStateUsing(fn ($state) => $state . '%')
                    ->label('Persentase')
                    ->sortable()
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('tanggal_berlaku')
                    ->date('d M Y')
                    ->sortable()
                    ->label('Berlaku Sejak'),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Status')
                    ->sortable(),

                Tables\Columns\TextColumn::make('transaksi_count')
                    ->counts('transaksi')
                    ->label('Jumlah Transaksi')
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('tanggal_berlaku', 'desc')
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('Semua')
                    ->trueLabel('Aktif')
                    ->falseLabel('Tidak Aktif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->before(function (PajakPpn $record) {
                        if ($record->transaksi()->count() > 0) {
                            throw new \Exception('Tidak dapat menghapus pajak yang sudah digunakan di transaksi!');
                        }
                    }),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPajakPpns::route('/'),
            'create' => Pages\CreatePajakPpn::route('/create'),
            'edit' => Pages\EditPajakPpn::route('/{record}/edit'),
        ];
    }
}
