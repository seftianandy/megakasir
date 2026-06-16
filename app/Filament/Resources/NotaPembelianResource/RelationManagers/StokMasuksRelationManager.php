<?php

namespace App\Filament\Resources\NotaPembelianResource\RelationManagers;

use App\Models\Produk;
use App\Models\StokMasuk;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;

class StokMasuksRelationManager extends RelationManager
{
    protected static string $relationship = 'stokMasuks';

    protected static ?string $title = 'Detail Item Stok Masuk';

    public function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\Select::make('produk_id')
                ->label('Produk')
                ->required()
                ->searchable()
                ->preload()
                ->options(fn () => Produk::query()
                    ->where('is_active', true)
                    ->get()
                    ->mapWithKeys(fn ($p) => [
                        $p->id => implode(' - ', array_filter([
                            $p->kode_produk,
                            $p->nama_produk,
                        ])),
                    ]))
                ->live()
                ->afterStateUpdated(function ($state, Set $set) {
                    if (!$state) return;
                    $produk = Produk::find($state);
                    if ($produk) {
                        $set('harga_beli', $produk->harga_beli ?? 0);
                        $set('satuan_id', $produk->satuan_produk_id);
                    }
                })
                ->columnSpan(2),

            Forms\Components\Select::make('satuan_id')
                ->label('Satuan')
                ->relationship('satuan', 'nama_satuan')
                ->searchable()
                ->preload(),

            Forms\Components\TextInput::make('jumlah')
                ->label('Jumlah')
                ->required()
                ->numeric()
                ->minValue(1)
                ->default(1),

            Forms\Components\TextInput::make('harga_beli')
                ->label('Harga Beli / Item')
                ->required()
                ->numeric()
                ->minValue(0)
                ->prefix('Rp')
                ->default(0),

            Forms\Components\DatePicker::make('tanggal_masuk')
                ->label('Tanggal Masuk Stok')
                ->required()
                ->default(now()->format('Y-m-d')),

            Forms\Components\Textarea::make('keterangan')
                ->label('Keterangan')
                ->maxLength(255)
                ->columnSpanFull(),
        ])->columns(3);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('keterangan')
            ->columns([
                Tables\Columns\TextColumn::make('produk.nama_produk')
                    ->label('Produk')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('jumlah')
                    ->label('Jumlah')
                    ->numeric()
                    ->alignCenter(),

                Tables\Columns\TextColumn::make('satuan.nama_satuan')
                    ->label('Satuan')
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('harga_beli')
                    ->label('Harga / Item')
                    ->money('IDR'),

                Tables\Columns\TextColumn::make('subtotal')
                    ->label('Subtotal')
                    ->state(fn (StokMasuk $record): float => ($record->harga_beli ?? 0) * ($record->jumlah ?? 0))
                    ->money('IDR'),

                Tables\Columns\TextColumn::make('tanggal_masuk')
                    ->label('Tanggal Masuk')
                    ->date('d M Y')
                    ->sortable(),

                Tables\Columns\TextColumn::make('keterangan')
                    ->label('Keterangan')
                    ->limit(30)
                    ->placeholder('-'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Tambah Item')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['nota_pembelian_id'] = $this->ownerRecord->id;
                        $data['user_id'] = auth()->id();
                        return $data;
                    })
                    ->after(function () {
                        // Hitung ulang total nota setelah item ditambah
                        $this->ownerRecord->recalculateTotal();
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->after(function () {
                        $this->ownerRecord->recalculateTotal();
                    }),
                Tables\Actions\DeleteAction::make()
                    ->label('Hapus')
                    ->requiresConfirmation()
                    ->modalDescription('Item stok masuk ini akan dihapus. Stok produk akan berkurang sesuai jumlah yang dihapus.')
                    ->after(function () {
                        $this->ownerRecord->recalculateTotal();
                    }),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make()
                    ->after(function () {
                        $this->ownerRecord->recalculateTotal();
                    }),
            ]);
    }
}
