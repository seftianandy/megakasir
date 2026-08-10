<?php

namespace App\Filament\Resources\PenitipanResource\RelationManagers;

use App\Models\PenitipanItem;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Notifications\Notification;

class ItemsRelationManager extends RelationManager
{
    protected static string $relationship = 'items';

    protected static ?string $title = 'Daftar Barang Titipan';

    protected static ?string $label = 'Barang';

    protected static ?string $pluralLabel = 'Barang';

    public function isReadOnly(): bool
    {
        // Tidak dapat edit jika penitipan sudah selesai
        return $this->getOwnerRecord()->status === 'selesai';
    }

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Barang')
                    ->schema([
                        Forms\Components\TextInput::make('nama_produk')
                            ->label('Nama Produk')
                            ->required()
                            ->maxLength(255)
                            ->placeholder('Contoh: Risol, Pastel, Lumpia, dll')
                            ->columnSpanFull(),

                        Forms\Components\TextInput::make('harga_jual')
                            ->label('Harga Jual (per item)')
                            ->required()
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(1)
                            ->step(100)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (Get $get, Set $set) {
                                $hargaJual    = (float) ($get('harga_jual') ?? 0);
                                $keuntungan   = (float) ($get('keuntungan_toko') ?? 0);
                                $hakPenjual   = max(0, $hargaJual - $keuntungan);
                                $set('hak_penjual', $hakPenjual);
                            }),

                        Forms\Components\TextInput::make('keuntungan_toko')
                            ->label('Keuntungan Toko (per item)')
                            ->required()
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0)
                            ->step(100)
                            ->live(onBlur: true)
                            ->helperText('Nominal keuntungan toko untuk setiap item terjual')
                            ->afterStateUpdated(function (Get $get, Set $set) {
                                $hargaJual  = (float) ($get('harga_jual') ?? 0);
                                $keuntungan = (float) ($get('keuntungan_toko') ?? 0);
                                $hakPenjual = max(0, $hargaJual - $keuntungan);
                                $set('hak_penjual', $hakPenjual);
                            }),

                        Forms\Components\TextInput::make('hak_penjual')
                            ->label('Hak Penjual (per item)')
                            ->prefix('Rp')
                            ->disabled()
                            ->dehydrated(false)
                            ->helperText('Otomatis: Harga Jual - Keuntungan Toko'),

                        Forms\Components\TextInput::make('jumlah_titip')
                            ->label('Jumlah Dititipkan')
                            ->required()
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->suffix('pcs')
                            ->helperText('Jumlah barang yang dititipkan pada periode ini'),
                    ])
                    ->columns(2),
            ]);
    }

    public function table(Table $table): Table
    {
        $isSelesai = $this->getOwnerRecord()->status === 'selesai';
        $isDraft   = $this->getOwnerRecord()->status === 'draft';

        return $table
            ->recordTitleAttribute('nama_produk')
            ->columns([
                Tables\Columns\TextColumn::make('nama_produk')
                    ->label('Produk')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('harga_jual')
                    ->label('Harga Jual')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->alignRight(),

                Tables\Columns\TextColumn::make('keuntungan_toko')
                    ->label('Untung Toko')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->alignRight()
                    ->color('success'),

                Tables\Columns\TextColumn::make('hak_penjual')
                    ->label('Hak Penjual')
                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                    ->alignRight()
                    ->color('warning'),

                Tables\Columns\TextColumn::make('jumlah_titip')
                    ->label('Dititip')
                    ->alignRight()
                    ->suffix(' pcs'),

                Tables\Columns\TextColumn::make('jumlah_terjual')
                    ->label('Terjual')
                    ->alignRight()
                    ->suffix(' pcs')
                    ->color('success'),

                Tables\Columns\TextColumn::make('sisa')
                    ->label('Sisa')
                    ->getStateUsing(fn ($record) => $record->sisa)
                    ->alignRight()
                    ->suffix(' pcs')
                    ->color(fn ($record) => $record->sisa > 0 ? 'info' : 'gray'),

                Tables\Columns\TextColumn::make('jumlah_dikembalikan')
                    ->label('Dikembalikan')
                    ->alignRight()
                    ->suffix(' pcs')
                    ->color('danger')
                    ->default('0')
                    ->toggleable()
                    ->toggledHiddenByDefault(!$isSelesai),

                Tables\Columns\TextColumn::make('omzet')
                    ->label('Omzet')
                    ->getStateUsing(fn ($record) => 'Rp ' . number_format(
                        (float) $record->harga_jual * $record->jumlah_terjual, 0, ',', '.'
                    ))
                    ->alignRight()
                    ->toggleable()
                    ->toggledHiddenByDefault(),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Barang')
                    ->icon('heroicon-o-plus')
                    ->visible(fn () => ! $isSelesai)
                    ->mutateFormDataBeforeCreate(function (array $data): array {
                        // Hak penjual dihitung di model observer, tapi set di sini juga
                        $data['hak_penjual'] = (float) $data['harga_jual'] - (float) $data['keuntungan_toko'];
                        $data['jumlah_terjual']    = 0;
                        $data['jumlah_dikembalikan'] = 0;
                        return $data;
                    })
                    ->after(function () {
                        // Jika penitipan masih draft, tawarkan untuk langsung mulai
                        $penitipan = $this->getOwnerRecord();
                        if ($penitipan->status === 'draft') {
                            Notification::make()
                                ->title('Barang ditambahkan!')
                                ->body('Jika sudah selesai menambahkan barang, klik "Mulai Berjalan" untuk mengaktifkan di kasir.')
                                ->info()
                                ->send();
                        }
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->visible(fn (PenitipanItem $record) => ! $isSelesai)
                    ->mutateFormDataBeforeSave(function (array $data): array {
                        $data['hak_penjual'] = (float) $data['harga_jual'] - (float) $data['keuntungan_toko'];
                        return $data;
                    }),

                Tables\Actions\DeleteAction::make()
                    ->visible(fn (PenitipanItem $record) => $isDraft)
                    ->before(function (PenitipanItem $record, Tables\Actions\DeleteAction $action) {
                        if ($record->jumlah_terjual > 0) {
                            Notification::make()
                                ->title('Tidak dapat dihapus!')
                                ->body("Barang ini sudah terjual {$record->jumlah_terjual} pcs.")
                                ->danger()
                                ->send();
                            $action->cancel();
                        }
                    }),
            ])
            ->bulkActions([])
            ->emptyStateIcon('heroicon-o-shopping-bag')
            ->emptyStateHeading('Belum ada barang')
            ->emptyStateDescription('Tambahkan barang yang dititipkan pada periode ini.');
    }
}
