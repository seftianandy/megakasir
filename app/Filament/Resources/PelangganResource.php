<?php

namespace App\Filament\Resources;

use App\Filament\Clusters\Master;
use App\Filament\Resources\PelangganResource\Pages;
use App\Filament\Resources\PelangganResource\RelationManagers;
use App\Models\Pelanggan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PelangganResource extends Resource
{
    protected static ?string $model = Pelanggan::class;

    protected static ?string $navigationIcon = 'heroicon-o-users';

    protected static ?string $cluster = Master::class;

    protected static ?string $navigationLabel = 'Pelanggan';

    protected static ?string $modelLabel = 'Pelanggan';

    protected static ?string $pluralModelLabel = 'Pelanggan';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Data Pelanggan')
                    ->schema([
                        Forms\Components\TextInput::make('nama')
                            ->label('Nama Pelanggan')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Nama lengkap pelanggan'),

                        Forms\Components\TextInput::make('telepon')
                            ->label('Nomor Telepon / WhatsApp')
                            ->tel()
                            ->maxLength(20)
                            ->placeholder('08xxxxxxxxxx'),

                        Forms\Components\Textarea::make('alamat')
                            ->label('Alamat')
                            ->rows(3)
                            ->maxLength(500)
                            ->placeholder('Alamat lengkap pelanggan')
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Informasi Kasbon')
                    ->schema([
                        Forms\Components\Placeholder::make('saldo_kasbon')
                            ->label('Saldo Kasbon (Piutang)')
                            ->content(fn ($record) => $record
                                ? 'Rp ' . number_format($record->saldo_kasbon, 0, ',', '.')
                                : 'Rp 0')
                            ->helperText('Saldo diperbarui otomatis oleh sistem'),
                    ])
                    ->visible(fn ($record) => $record !== null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama')
                    ->label('Nama Pelanggan')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('telepon')
                    ->label('Telepon')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Nomor disalin')
                    ->icon('heroicon-o-phone'),

                Tables\Columns\TextColumn::make('alamat')
                    ->label('Alamat')
                    ->limit(40)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('saldo_kasbon')
                    ->label('Saldo Kasbon')
                    ->money('IDR')
                    ->sortable()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'success')
                    ->weight(fn ($state) => $state > 0 ? 'bold' : 'normal')
                    ->summarize([
                        Tables\Columns\Summarizers\Sum::make()
                            ->money('IDR')
                            ->label('Total Piutang'),
                    ]),

                Tables\Columns\TextColumn::make('transaksis_count')
                    ->label('Total Transaksi')
                    ->counts('transaksis')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->toggleable(),

                Tables\Columns\TextColumn::make('transaksis_kasbon_count')
                    ->label('Kasbon Belum Lunas')
                    ->counts([
                        'transaksis as transaksis_kasbon_count' => fn (Builder $q) => $q
                            ->kasbon()
                            ->where(fn ($q) => $q
                                ->whereNull('status_transaksi')
                                ->orWhere('status_transaksi', '!=', 'batal')
                            ),
                    ])
                    ->badge()
                    ->color(fn ($state) => $state > 0 ? 'danger' : 'gray')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Terdaftar')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),
            ])
            ->defaultSort('saldo_kasbon', 'desc')
            ->filters([
                Tables\Filters\Filter::make('ada_kasbon')
                    ->label('Ada Kasbon / Piutang')
                    ->query(fn (Builder $query) => $query->where('saldo_kasbon', '>', 0))
                    ->toggle(),

                Tables\Filters\Filter::make('lunas')
                    ->label('Sudah Lunas (Saldo 0)')
                    ->query(fn (Builder $query) => $query->where('saldo_kasbon', '<=', 0))
                    ->toggle(),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make()
                    ->label('Detail'),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-users')
            ->emptyStateHeading('Belum ada data pelanggan')
            ->emptyStateDescription('Tambahkan pelanggan untuk mencatat transaksi kasbon.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()->icon('heroicon-o-plus'),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\TransaksiKasbonRelationManager::class,
            RelationManagers\RiwayatPembayaranRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPelanggans::route('/'),
            'create' => Pages\CreatePelanggan::route('/create'),
            'view'   => Pages\ViewPelanggan::route('/{record}'),
            'edit'   => Pages\EditPelanggan::route('/{record}/edit'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getModel()::where('saldo_kasbon', '>', 0)->count();
        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'danger';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pelanggan dengan kasbon belum lunas';
    }
}
