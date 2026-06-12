<?php

namespace App\Filament\Resources\ProdukResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;

class HargaEceranRelationManager extends RelationManager
{
    protected static string $relationship = 'hargaEceran';

    protected static ?string $title = 'Harga Eceran';

    protected static ?string $label = 'Harga Eceran';

    protected static ?string $pluralLabel = 'Harga Eceran';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Pengaturan Harga Eceran')
                    ->description('Atur harga untuk pembelian paket dan eceran')
                    ->schema([
                        Forms\Components\Select::make('satuan_paket_id')
                            ->relationship('satuanPaket', 'nama_satuan')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->label('Satuan Paket')
                            ->helperText('Contoh: Pack, Box, Lusin'),

                        Forms\Components\Select::make('satuan_eceran_id')
                            ->relationship('satuanEceran', 'nama_satuan')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->label('Satuan Eceran')
                            ->helperText('Contoh: Pcs, Unit, Botol'),

                        Forms\Components\TextInput::make('jumlah_per_paket')
                            ->required()
                            ->numeric()
                            ->minValue(1)
                            ->label('Jumlah per Paket')
                            ->helperText('Berapa eceran dalam 1 paket')
                            ->placeholder('Contoh: 5'),

                        Forms\Components\TextInput::make('harga_paket')
                            ->required()
                            ->numeric()
                            ->currencyMask(thousandSeparator: ',',decimalSeparator: '.',precision: 0)
                            ->prefix('Rp')
                            ->label('Harga Paket')
                            ->helperText('Harga untuk 1 paket')
                            ->placeholder('Contoh: 13500'),

                        Forms\Components\TextInput::make('harga_per_eceran')
                            ->required()
                            ->numeric()
                            ->currencyMask(thousandSeparator: ',',decimalSeparator: '.',precision: 0)
                            ->prefix('Rp')
                            ->label('Harga per Eceran')
                            ->helperText('Harga jika beli eceran (satuan)')
                            ->placeholder('Contoh: 3000'),

                        Forms\Components\Toggle::make('is_active')
                            ->default(true)
                            ->label('Status Aktif')
                            ->helperText('Hanya boleh ada 1 pengaturan aktif'),
                    ])
                    ->columns(2),

                Forms\Components\Section::make('Informasi Perhitungan')
                    ->schema([
                        Forms\Components\Placeholder::make('info')
                            ->content(new HtmlString('
                                <div class="text-sm space-y-2">
                                    <p><strong>Contoh Kasus:</strong></p>
                                    <ul class="list-disc list-inside space-y-1">
                                        <li>1 Pack Yakult = 5 Pcs, Harga Rp 13.500</li>
                                        <li>Beli 1 Pcs (eceran) = Rp 3.000</li>
                                        <li>Beli 2 Pack = 2 × Rp 13.500 = Rp 27.000</li>
                                        <li>Beli 3 Pcs (eceran) = 3 × Rp 3.000 = Rp 9.000</li>
                                    </ul>
                                </div>
                            ')),
                    ]),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->recordTitleAttribute('satuan_paket_id')
            ->columns([
                Tables\Columns\TextColumn::make('satuanPaket.nama_satuan')
                    ->label('Satuan Paket')
                    ->badge()
                    ->color('info'),

                Tables\Columns\TextColumn::make('satuanEceran.nama_satuan')
                    ->label('Satuan Eceran')
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('jumlah_per_paket')
                    ->label('Isi per Paket')
                    ->formatStateUsing(fn ($record) =>
                        $record->jumlah_per_paket . ' ' . $record->satuanEceran->nama_satuan
                    ),

                Tables\Columns\TextColumn::make('harga_paket')
                    ->label('Harga Paket')
                    ->formatStateUsing(fn ($state) =>
                        'Rp ' . number_format($state, 0, ',', '.')
                    )
                    ->sortable(),

                Tables\Columns\TextColumn::make('harga_per_eceran')
                    ->label('Harga Eceran')
                    ->formatStateUsing(fn ($state) =>
                        'Rp ' . number_format($state, 0, ',', '.')
                    )
                    ->sortable(),

                Tables\Columns\TextColumn::make('selisih')
                    ->label('Selisih Harga')
                    ->getStateUsing(function ($record) {
                        $hargaPaket = $record->harga_paket;
                        $hargaEceranTotal = $record->harga_per_eceran * $record->jumlah_per_paket;
                        $selisih = $hargaEceranTotal - $hargaPaket;
                        $persen = ($selisih / $hargaPaket) * 100;

                        return 'Rp ' . number_format($selisih, 0, ',', '.') .
                               ' (' . number_format($persen, 1) . '%)';
                    })
                    ->badge()
                    ->color('warning')
                    ->tooltip('Keuntungan beli paket vs eceran'),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Aktif'),
            ])
            ->filters([
                //
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        // Jika set aktif, nonaktifkan yang lain
                        if ($data['is_active']) {
                            $this->getOwnerRecord()->hargaEceran()->update([
                                'is_active' => false,
                            ]);
                        }

                        // Update flag has_harga_eceran di produk
                        $this->getOwnerRecord()->update([
                            'has_harga_eceran' => true,
                        ]);

                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make()
                    ->mutateFormDataUsing(function (array $data, $record): array {
                        if ($data['is_active']) {
                            $this->getOwnerRecord()
                                ->hargaEceran()
                                ->where('id', '!=', $record->id) // ✅ pakai $record
                                ->update(['is_active' => false]);
                        }

                        return $data;
                    }),
                Tables\Actions\DeleteAction::make()
                    ->after(function () {
                        // Cek apakah masih ada harga eceran lain
                        $count = $this->getOwnerRecord()->hargaEceran()->count();
                        if ($count === 0) {
                            $this->getOwnerRecord()->update([
                                'has_harga_eceran' => false,
                            ]);
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->after(function () {
                            // Cek apakah masih ada harga eceran
                            $count = $this->getOwnerRecord()->hargaEceran()->count();
                            if ($count === 0) {
                                $this->getOwnerRecord()->update([
                                    'has_harga_eceran' => false,
                                ]);
                            }
                        }),
                ]),
            ]);
    }
}
