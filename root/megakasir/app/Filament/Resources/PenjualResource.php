<?php

namespace App\Filament\Resources;

use App\Filament\Clusters\BarangTitipan;
use App\Filament\Resources\PenjualResource\Pages;
use App\Models\Penjual;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class PenjualResource extends Resource
{
    protected static ?string $model = Penjual::class;

    protected static ?string $navigationIcon = 'heroicon-o-user-group';

    protected static ?string $cluster = BarangTitipan::class;

    protected static ?string $navigationLabel = 'Penjual';

    protected static ?string $modelLabel = 'Penjual';

    protected static ?string $pluralModelLabel = 'Penjual';

    protected static ?string $slug = 'penjual';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Penjual')
                    ->schema([
                        Forms\Components\TextInput::make('nama')
                            ->label('Nama Penjual')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: Ani, Bu Sari, dll'),

                        Forms\Components\TextInput::make('no_hp')
                            ->label('Nomor HP')
                            ->tel()
                            ->maxLength(20)
                            ->placeholder('08xxxxxxxxxx'),

                        Forms\Components\Textarea::make('alamat')
                            ->label('Alamat')
                            ->rows(3)
                            ->maxLength(500)
                            ->placeholder('Masukkan alamat penjual...')
                            ->columnSpanFull(),

                        Forms\Components\Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->rows(2)
                            ->maxLength(500)
                            ->placeholder('Catatan tambahan tentang penjual...')
                            ->columnSpanFull(),
                    ])->columns(2),

                Forms\Components\Section::make('Ringkasan Penitipan')
                    ->schema([
                        Forms\Components\Placeholder::make('total_penitipan')
                            ->label('Total Penitipan')
                            ->content(fn ($record) => $record
                                ? $record->penitipans()->count() . ' periode'
                                : '-'),

                        Forms\Components\Placeholder::make('penitipan_berjalan')
                            ->label('Sedang Berjalan')
                            ->content(fn ($record) => $record
                                ? $record->penitipans()->where('status', 'berjalan')->count() . ' periode'
                                : '-'),

                        Forms\Components\Placeholder::make('penitipan_selesai')
                            ->label('Sudah Selesai')
                            ->content(fn ($record) => $record
                                ? $record->penitipans()->where('status', 'selesai')->count() . ' periode'
                                : '-'),
                    ])
                    ->columns(3)
                    ->hidden(fn ($record) => $record === null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama')
                    ->label('Nama Penjual')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('no_hp')
                    ->label('No. HP')
                    ->searchable()
                    ->copyable()
                    ->icon('heroicon-o-phone')
                    ->default('-'),

                Tables\Columns\TextColumn::make('alamat')
                    ->label('Alamat')
                    ->limit(40)
                    ->searchable()
                    ->default('-')
                    ->toggleable(),

                Tables\Columns\TextColumn::make('keterangan')
                    ->label('Keterangan')
                    ->limit(40)
                    ->searchable()
                    ->default('-')
                    ->toggleable()
                    ->toggledHiddenByDefault(),

                Tables\Columns\TextColumn::make('penitipans_count')
                    ->label('Total Penitipan')
                    ->counts('penitipans')
                    ->badge()
                    ->color('gray')
                    ->sortable(),

                Tables\Columns\TextColumn::make('penitipans_berjalan_count')
                    ->label('Berjalan')
                    ->counts([
                        'penitipans' => fn ($query) => $query->where('status', 'berjalan'),
                    ])
                    ->badge()
                    ->color('warning')
                    ->sortable(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Terdaftar')
                    ->date('d/m/Y')
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),
            ])
            ->defaultSort('nama', 'asc')
            ->filters([
                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\Action::make('lihat_penitipan')
                    ->label('Penitipan')
                    ->icon('heroicon-o-archive-box')
                    ->color('info')
                    ->url(fn (Penjual $record) => PenitipanResource::getUrl('index', ['tableFilters[penjual][value]' => $record->id]))
                    ->tooltip('Lihat daftar penitipan penjual ini'),

                Tables\Actions\EditAction::make(),

                Tables\Actions\DeleteAction::make()
                    ->before(function (Penjual $record, Tables\Actions\DeleteAction $action) {
                        $berjalan = $record->penitipans()->where('status', 'berjalan')->count();
                        if ($berjalan > 0) {
                            \Filament\Notifications\Notification::make()
                                ->title('Tidak dapat dihapus!')
                                ->body("Penjual ini masih memiliki {$berjalan} penitipan yang berjalan.")
                                ->danger()
                                ->send();
                            $action->cancel();
                        }
                    }),

                Tables\Actions\ForceDeleteAction::make(),
                Tables\Actions\RestoreAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                    Tables\Actions\ForceDeleteBulkAction::make(),
                    Tables\Actions\RestoreBulkAction::make(),
                ]),
            ])
            ->emptyStateIcon('heroicon-o-user-group')
            ->emptyStateHeading('Belum ada data penjual')
            ->emptyStateDescription('Tambahkan penjual/penitip pertama untuk mulai mengelola barang titipan.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Penjual')
                    ->icon('heroicon-o-plus'),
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
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPenjuals::route('/'),
            'create' => Pages\CreatePenjual::route('/create'),
            'edit'   => Pages\EditPenjual::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return (string) static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'gray';
    }
}
