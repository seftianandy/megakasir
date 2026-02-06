<?php

namespace App\Filament\Resources;

use App\Filament\Resources\KodeDiskonResource\Pages;
use App\Filament\Clusters\Master;
use App\Models\KodeDiskon;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Get;

class KodeDiskonResource extends Resource
{
    protected static ?string $model = KodeDiskon::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationLabel = 'Kode Diskon';

    protected static ?string $pluralModelLabel = 'Kode Diskon';

    protected static ?string $label = 'Kode Diskon';

    protected static ?string $navigationGroup = 'Diskon Promosi & Pajak';

    protected static ?string $slug = 'kode-diskon';

    protected static ?string $cluster = Master::class;

    protected static ?int $navigationSort = 3;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Diskon')
                    ->schema([
                        Forms\Components\TextInput::make('kode')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255)
                            ->columnSpanFull()
                            ->label('Kode Diskon')
                            ->placeholder('Contoh: DISKON50, NEWYEAR2024')
                            ->helperText('Kode unik untuk diskon ini'),

                        Forms\Components\TextInput::make('nama_diskon')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull()
                            ->label('Nama Diskon')
                            ->placeholder('Contoh: Diskon Tahun Baru'),

                        Forms\Components\Select::make('tipe_diskon')
                            ->required()
                            ->options([
                                'persen' => 'Persentase (%)',
                                'nominal' => 'Nominal (Rp)',
                            ])
                            ->default('persen')
                            ->reactive()
                            ->label('Tipe Diskon'),

                        Forms\Components\TextInput::make('nilai_diskon')
                            ->required()
                            ->numeric()
                            ->label('Nilai Diskon')
                            ->prefix(fn (Get $get) => $get('tipe_diskon') === 'nominal' ? 'Rp' : '')
                            ->suffix(fn (Get $get) => $get('tipe_diskon') === 'persen' ? '%' : '')
                            ->placeholder(fn (Get $get) => $get('tipe_diskon') === 'persen' ? '10' : '50000')
                            ->helperText(fn (Get $get) => $get('tipe_diskon') === 'persen'
                                ? 'Masukkan nilai persentase (contoh: 10 untuk 10%)'
                                : 'Masukkan nilai nominal (contoh: 50000 untuk Rp 50.000)'),

                        Forms\Components\TextInput::make('minimal_pembelian')
                            ->numeric()
                            ->prefix('Rp')
                            ->label('Minimal Pembelian')
                            ->placeholder('0')
                            ->helperText('Kosongkan jika tidak ada minimal pembelian'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Periode & Penggunaan')
                    ->schema([
                        Forms\Components\DatePicker::make('tanggal_mulai')
                            ->label('Tanggal Mulai')
                            ->helperText('Kosongkan jika langsung aktif'),

                        Forms\Components\DatePicker::make('tanggal_berakhir')
                            ->label('Tanggal Berakhir')
                            ->helperText('Kosongkan jika tidak ada batas waktu'),

                        Forms\Components\TextInput::make('maksimal_penggunaan')
                            ->numeric()
                            ->label('Maksimal Penggunaan')
                            ->placeholder('Unlimited')
                            ->helperText('Berapa kali kode ini bisa digunakan (kosongkan untuk unlimited)'),

                        Forms\Components\TextInput::make('jumlah_terpakai')
                            ->numeric()
                            ->default(0)
                            ->disabled()
                            ->label('Sudah Digunakan')
                            ->helperText('Jumlah kode yang sudah digunakan'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Lainnya')
                    ->schema([
                        Forms\Components\Toggle::make('is_active')
                            ->default(true)
                            ->label('Status Aktif')
                            ->helperText('Nonaktifkan jika kode tidak bisa digunakan'),

                        Forms\Components\Textarea::make('keterangan')
                            ->maxLength(65535)
                            ->columnSpanFull()
                            ->rows(3)
                            ->label('Keterangan'),
                    ])
                    ->columns(1),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('kode')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->label('Kode Diskon')
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('nama_diskon')
                    ->searchable()
                    ->sortable()
                    ->label('Nama Diskon'),

                Tables\Columns\TextColumn::make('tipe_diskon')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'persen' => 'info',
                        'nominal' => 'warning',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'persen' => 'Persentase',
                        'nominal' => 'Nominal',
                    })
                    ->label('Tipe'),

                Tables\Columns\TextColumn::make('nilai_diskon')
                    ->formatStateUsing(fn (KodeDiskon $record): string =>
                        $record->tipe_diskon === 'persen'
                            ? $record->nilai_diskon . '%'
                            : 'Rp ' . number_format($record->nilai_diskon, 0, ',', '.')
                    )
                    ->label('Nilai Diskon'),

                Tables\Columns\TextColumn::make('minimal_pembelian')
                    ->formatStateUsing(fn ($state): string =>
                        $state ? 'Rp ' . number_format($state, 0, ',', '.') : '-'
                    )
                    ->label('Min. Belanja'),

                Tables\Columns\TextColumn::make('tanggal_mulai')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->label('Mulai'),

                Tables\Columns\TextColumn::make('tanggal_berakhir')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->label('Berakhir'),

                Tables\Columns\TextColumn::make('penggunaan')
                    ->label('Penggunaan')
                    ->formatStateUsing(fn (KodeDiskon $record): string =>
                        $record->jumlah_terpakai . ' / ' . ($record->maksimal_penggunaan ?? '∞')
                    ),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Aktif'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\SelectFilter::make('tipe_diskon')
                    ->options([
                        'persen' => 'Persentase',
                        'nominal' => 'Nominal',
                    ])
                    ->label('Tipe Diskon'),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status Aktif')
                    ->placeholder('Semua')
                    ->trueLabel('Aktif')
                    ->falseLabel('Tidak Aktif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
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

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKodeDiskons::route('/'),
            'create' => Pages\CreateKodeDiskon::route('/create'),
            'edit' => Pages\EditKodeDiskon::route('/{record}/edit'),
        ];
    }
}
