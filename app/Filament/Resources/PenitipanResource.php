<?php

namespace App\Filament\Resources;

use App\Filament\Clusters\BarangTitipan;
use App\Filament\Resources\PenitipanResource\Pages;
use App\Filament\Resources\PenitipanResource\RelationManagers;
use App\Models\Penitipan;
use App\Models\Penjual;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Auth;
use Filament\Notifications\Notification;

class PenitipanResource extends Resource
{
    protected static ?string $model = Penitipan::class;

    protected static ?string $navigationIcon = 'heroicon-o-archive-box-arrow-down';

    protected static ?string $cluster = BarangTitipan::class;

    protected static ?string $navigationLabel = 'Penitipan Barang';

    protected static ?string $modelLabel = 'Penitipan';

    protected static ?string $pluralModelLabel = 'Penitipan Barang';

    protected static ?string $slug = 'penitipan';

    protected static ?int $navigationSort = 2;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Penitipan')
                    ->schema([
                        Forms\Components\Select::make('penjual_id')
                            ->label('Penjual')
                            ->relationship('penjual', 'nama')
                            ->searchable()
                            ->preload()
                            ->required()
                            ->createOptionForm([
                                Forms\Components\TextInput::make('nama')
                                    ->label('Nama Penjual')
                                    ->required()
                                    ->maxLength(255),
                                Forms\Components\TextInput::make('no_hp')
                                    ->label('No. HP')
                                    ->tel()
                                    ->maxLength(20),
                                Forms\Components\Textarea::make('alamat')
                                    ->label('Alamat')
                                    ->rows(2),
                            ])
                            ->createOptionModalHeading('Tambah Penjual Baru'),

                        Forms\Components\DatePicker::make('tanggal_titip')
                            ->label('Tanggal Penitipan')
                            ->required()
                            ->native(false)
                            ->default(now())
                            ->maxDate(now()),

                        Forms\Components\Select::make('status')
                            ->label('Status')
                            ->options([
                                'draft'    => 'Draft',
                                'berjalan' => 'Berjalan',
                                'selesai'  => 'Selesai',
                            ])
                            ->default('draft')
                            ->required()
                            ->native(false)
                            ->disabled(fn ($record) => $record?->status === 'selesai'),

                        Forms\Components\Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->rows(2)
                            ->maxLength(500)
                            ->placeholder('Catatan tambahan...')
                            ->columnSpanFull(),
                    ])
                    ->columns(3),

                Forms\Components\Section::make('Informasi Sistem')
                    ->schema([
                        Forms\Components\Placeholder::make('kode')
                            ->label('Kode Penitipan')
                            ->content(fn ($record) => $record?->kode ?? 'Otomatis setelah disimpan'),

                        Forms\Components\Placeholder::make('tanggal_selesai')
                            ->label('Tanggal Selesai')
                            ->content(fn ($record) => $record?->tanggal_selesai
                                ? $record->tanggal_selesai->format('d/m/Y')
                                : '-'),

                        Forms\Components\Placeholder::make('created_by')
                            ->label('Dibuat Oleh')
                            ->content(fn ($record) => $record?->user?->name ?? '-'),
                    ])
                    ->columns(3)
                    ->hidden(fn ($record) => $record === null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('kode')
                    ->label('Kode')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->weight('bold')
                    ->fontFamily('mono'),

                Tables\Columns\TextColumn::make('penjual.nama')
                    ->label('Penjual')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('tanggal_titip')
                    ->label('Tanggal Titip')
                    ->date('d/m/Y')
                    ->sortable(),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'draft'    => 'Draft',
                        'berjalan' => 'Berjalan',
                        'selesai'  => 'Selesai',
                        default    => $state,
                    })
                    ->colors([
                        'gray'    => 'draft',
                        'warning' => 'berjalan',
                        'success' => 'selesai',
                    ])
                    ->icons([
                        'heroicon-o-pencil'       => 'draft',
                        'heroicon-o-play-circle'   => 'berjalan',
                        'heroicon-o-check-circle'  => 'selesai',
                    ])
                    ->sortable(),

                Tables\Columns\TextColumn::make('items_count')
                    ->label('Jenis Produk')
                    ->counts('items')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                Tables\Columns\TextColumn::make('total_titip')
                    ->label('Total Dititip')
                    ->getStateUsing(fn ($record) => $record->items->sum('jumlah_titip') . ' pcs')
                    ->alignRight(),

                Tables\Columns\TextColumn::make('total_terjual')
                    ->label('Terjual')
                    ->getStateUsing(fn ($record) => $record->items->sum('jumlah_terjual') . ' pcs')
                    ->alignRight()
                    ->color('success'),

                Tables\Columns\TextColumn::make('total_omzet')
                    ->label('Omzet')
                    ->getStateUsing(fn ($record) => 'Rp ' . number_format($record->total_omzet, 0, ',', '.'))
                    ->alignRight()
                    ->sortable(false)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('total_keuntungan_toko')
                    ->label('Keuntungan Toko')
                    ->getStateUsing(fn ($record) => 'Rp ' . number_format($record->total_keuntungan_toko, 0, ',', '.'))
                    ->alignRight()
                    ->color('success')
                    ->sortable(false)
                    ->toggleable(),

                Tables\Columns\TextColumn::make('tanggal_selesai')
                    ->label('Selesai')
                    ->date('d/m/Y')
                    ->sortable()
                    ->default('-')
                    ->toggleable()
                    ->toggledHiddenByDefault(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),
            ])
            ->defaultSort('tanggal_titip', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft'    => 'Draft',
                        'berjalan' => 'Berjalan',
                        'selesai'  => 'Selesai',
                    ])
                    ->multiple(),

                Tables\Filters\SelectFilter::make('penjual')
                    ->label('Penjual')
                    ->relationship('penjual', 'nama')
                    ->searchable()
                    ->preload(),

                Tables\Filters\Filter::make('tanggal')
                    ->form([
                        Forms\Components\DatePicker::make('dari')
                            ->label('Dari Tanggal')
                            ->native(false),
                        Forms\Components\DatePicker::make('sampai')
                            ->label('Sampai Tanggal')
                            ->native(false),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['dari'],   fn ($q, $d) => $q->whereDate('tanggal_titip', '>=', $d))
                            ->when($data['sampai'], fn ($q, $d) => $q->whereDate('tanggal_titip', '<=', $d));
                    }),

                Tables\Filters\TrashedFilter::make(),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),

                Tables\Actions\EditAction::make()
                    ->visible(fn (Penitipan $record) => $record->status !== 'selesai'),

                // Aksi: Mulai Berjalan (dari Draft)
                Tables\Actions\Action::make('mulai')
                    ->label('Mulai Berjalan')
                    ->icon('heroicon-o-play-circle')
                    ->color('warning')
                    ->visible(fn (Penitipan $record) => $record->status === 'draft')
                    ->requiresConfirmation()
                    ->modalHeading('Mulai Penjualan Barang Titipan')
                    ->modalDescription('Setelah dimulai, produk titipan akan muncul di kasir dan dapat dijual. Lanjutkan?')
                    ->action(function (Penitipan $record) {
                        if ($record->items()->count() === 0) {
                            Notification::make()
                                ->title('Tidak dapat dimulai!')
                                ->body('Tambahkan minimal satu barang titipan sebelum memulai.')
                                ->danger()
                                ->send();
                            return;
                        }

                        $record->update(['status' => 'berjalan']);

                        // Aktifkan semua produk titipan terkait
                        $record->items()->each(function ($item) {
                            if ($item->produk) {
                                $item->produk->update(['is_active' => true]);
                            }
                        });

                        Notification::make()
                            ->title('Penitipan dimulai!')
                            ->body("Produk barang titipan dari {$record->penjual->nama} sudah aktif di kasir.")
                            ->success()
                            ->send();
                    }),

                // Aksi: Selesaikan Penitipan
                Tables\Actions\Action::make('selesaikan')
                    ->label('Selesaikan')
                    ->icon('heroicon-o-check-circle')
                    ->color('success')
                    ->visible(fn (Penitipan $record) => $record->status === 'berjalan')
                    ->requiresConfirmation()
                    ->modalHeading('Selesaikan Penitipan')
                    ->modalDescription(fn (Penitipan $record) => self::buildModalDescriptionSelesai($record))
                    ->action(function (Penitipan $record) {
                        $record->load('items');

                        // Catat sisa barang sebagai dikembalikan
                        foreach ($record->items as $item) {
                            $sisa = $item->sisa;
                            if ($sisa > 0) {
                                $item->increment('jumlah_dikembalikan', $sisa);
                            }
                        }

                        $record->update([
                            'status'          => 'selesai',
                            'tanggal_selesai' => now(),
                        ]);

                        // Nonaktifkan produk titipan dari kasir
                        $record->items()->each(function ($item) {
                            if ($item->produk) {
                                $item->produk->update(['is_active' => false]);
                            }
                        });

                        Notification::make()
                            ->title('Penitipan selesai!')
                            ->body("Periode penitipan {$record->kode} telah ditutup. Barang sisa sudah dicatat sebagai dikembalikan.")
                            ->success()
                            ->send();
                    }),

                Tables\Actions\DeleteAction::make()
                    ->visible(fn (Penitipan $record) => $record->status === 'draft'),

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
            ->emptyStateIcon('heroicon-o-archive-box-arrow-down')
            ->emptyStateHeading('Belum ada data penitipan')
            ->emptyStateDescription('Tambahkan penitipan baru untuk mulai mencatat barang titipan.')
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Penitipan')
                    ->icon('heroicon-o-plus'),
            ]);
    }

    protected static function buildModalDescriptionSelesai(Penitipan $record): string
    {
        $record->load('items');
        $terjual  = $record->items->sum('jumlah_terjual');
        $sisa     = $record->items->sum(fn ($item) => $item->sisa);
        $hakPenjual = 'Rp ' . number_format($record->total_hak_penjual, 0, ',', '.');

        $lines = ["Ringkasan penitipan {$record->kode}:"];
        $lines[] = "• Terjual: {$terjual} pcs";
        if ($sisa > 0) {
            $lines[] = "• Dikembalikan: {$sisa} pcs";
        }
        $lines[] = "• Hak penjual: {$hakPenjual}";
        $lines[] = '';
        $lines[] = 'Setelah diselesaikan, produk akan dinonaktifkan dari kasir dan periode ini ditutup.';

        return implode("\n", $lines);
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['penjual', 'items'])
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }

    public static function getRelations(): array
    {
        return [
            RelationManagers\ItemsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index'  => Pages\ListPenitipans::route('/'),
            'create' => Pages\CreatePenitipan::route('/create'),
            'edit'   => Pages\EditPenitipan::route('/{record}/edit'),
            'view'   => Pages\ViewPenitipan::route('/{record}'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        $berjalan = static::getModel()::where('status', 'berjalan')->count();
        return $berjalan > 0 ? (string) $berjalan : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }
}
