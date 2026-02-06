<?php

namespace App\Filament\Resources\ProdukResource\RelationManagers;

use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Filament\Forms\Get;

class DiskonKuantitasRelationManager extends RelationManager
{
    protected static string $relationship = 'diskonKuantitas';

    protected static ?string $title = 'Diskon Kuantitas';

    protected static ?string $label = 'Diskon Kuantitas';

    protected static ?string $pluralLabel = 'Diskon Kuantitas';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Pengaturan Diskon Kuantitas')
                    ->description('Atur diskon berdasarkan jumlah pembelian dan satuan')
                    ->schema([
                        Forms\Components\Select::make('satuan_id')
                            ->label('Satuan')
                            ->relationship('satuan', 'nama_satuan')
                            ->required()
                            ->searchable()
                            ->preload()
                            ->helperText('Diskon ini berlaku untuk satuan apa? (contoh: Pack, Pcs, Box)')
                            ->placeholder('Pilih Satuan'),

                        Forms\Components\Grid::make(2)
                            ->schema([
                                Forms\Components\TextInput::make('minimal_qty')
                                    ->required()
                                    ->numeric()
                                    ->minValue(1)
                                    ->label('Minimal Qty')
                                    ->helperText('Jumlah minimal pembelian'),

                                Forms\Components\TextInput::make('maksimal_qty')
                                    ->numeric()
                                    ->minValue(1)
                                    ->label('Maksimal Qty')
                                    ->helperText('Kosongkan untuk unlimited')
                                    ->placeholder('Unlimited'),
                            ]),

                        Forms\Components\Grid::make(2)
                            ->schema([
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
                                    ->currencyMask(thousandSeparator: ',',decimalSeparator: '.',precision: 0)
                                    ->prefix(fn (Get $get) => $get('tipe_diskon') === 'nominal' ? 'Rp' : '')
                                    ->suffix(fn (Get $get) => $get('tipe_diskon') === 'persen' ? '%' : '')
                                    ->helperText(fn (Get $get) => $get('tipe_diskon') === 'persen'
                                        ? 'Contoh: 10 untuk diskon 10%'
                                        : 'Contoh: 5000 untuk diskon Rp 5.000 per item'),
                            ]),

                        Forms\Components\Toggle::make('is_active')
                            ->default(true)
                            ->label('Status Aktif'),

                        Forms\Components\Placeholder::make('contoh_info')
                            ->label('Contoh Penggunaan')
                            ->content(new \Illuminate\Support\HtmlString('
                                <div class="text-sm space-y-2">
                                    <p><strong>Contoh Setup Yakult:</strong></p>
                                    <ul class="list-disc list-inside space-y-1">
                                        <li>Satuan: <strong>Pack</strong>, Min: 2, Max: 4, Diskon: 5%</li>
                                        <li>Satuan: <strong>Pack</strong>, Min: 5, Max: -, Diskon: 10%</li>
                                        <li>Satuan: <strong>Pcs</strong>, Min: 10, Max: 19, Diskon: 3%</li>
                                        <li>Satuan: <strong>Pcs</strong>, Min: 20, Max: -, Diskon: 5%</li>
                                    </ul>
                                </div>
                            ')),
                    ])
                    ->columns(1),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->deferLoading()
            ->recordTitleAttribute('minimal_qty')
            ->columns([
                Tables\Columns\TextColumn::make('satuan.nama_satuan')
                    ->label('Satuan')
                    ->badge()
                    ->color('info')
                    ->sortable(),

                Tables\Columns\TextColumn::make('minimal_qty')
                    ->label('Min Qty')
                    ->sortable(),

                Tables\Columns\TextColumn::make('maksimal_qty')
                    ->label('Max Qty')
                    ->placeholder('Unlimited')
                    ->sortable(),

                Tables\Columns\TextColumn::make('range')
                    ->label('Range')
                    ->getStateUsing(fn ($record) =>
                        $record->minimal_qty . ($record->maksimal_qty ? ' - ' . $record->maksimal_qty : '+')
                    )
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('tipe_diskon')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'persen' => 'warning',
                        'nominal' => 'danger',
                    })
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'persen' => '%',
                        'nominal' => 'Rp',
                    })
                    ->label('Tipe'),

                Tables\Columns\TextColumn::make('nilai_diskon')
                    ->formatStateUsing(fn ($record): string =>
                        $record->tipe_diskon === 'persen'
                            ? $record->nilai_diskon . '%'
                            : 'Rp ' . number_format($record->nilai_diskon, 0, ',', '.')
                    )
                    ->label('Nilai')
                    ->sortable(),

                Tables\Columns\TextColumn::make('deskripsi')
                    ->label('Deskripsi')
                    ->getStateUsing(fn ($record) => $record->nama_lengkap)
                    ->wrap()
                    ->tooltip(fn ($record) => $record->nama_lengkap),

                Tables\Columns\TextColumn::make('contoh')
                    ->label('Contoh Hitung')
                    ->getStateUsing(function ($record) {
                        $hargaSatuan = $record->produk->harga_jual ?? 0;

                        // Jika ada harga eceran dan satuan sesuai
                        if ($record->produk->has_harga_eceran && $record->produk->hargaEceranAktif) {
                            $hargaEceran = $record->produk->hargaEceranAktif;

                            if ($record->satuan_id == $hargaEceran->satuan_paket_id) {
                                $hargaSatuan = $hargaEceran->harga_paket;
                            } elseif ($record->satuan_id == $hargaEceran->satuan_eceran_id) {
                                $hargaSatuan = $hargaEceran->harga_per_eceran;
                            }
                        }

                        $qty = $record->minimal_qty;
                        $subtotal = $hargaSatuan * $qty;
                        $diskon = $record->hitungDiskon($hargaSatuan, $qty);
                        $total = $subtotal - $diskon;

                        return "Qty {$qty}: Rp " . number_format($subtotal, 0, ',', '.') .
                            " - Rp " . number_format($diskon, 0, ',', '.') .
                            " = Rp " . number_format($total, 0, ',', '.');
                    })
                    ->wrap(),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Aktif'),
            ])
            ->defaultSort('satuan.nama_satuan')
            ->filters([
                Tables\Filters\SelectFilter::make('satuan_id')
                    ->relationship('satuan', 'nama_satuan')
                    ->label('Filter Satuan'),
            ])
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->mutateFormDataUsing(function (array $data): array {
                        // Update flag has_diskon_kuantitas di produk
                        $this->getOwnerRecord()->update([
                            'has_diskon_kuantitas' => true,
                        ]);
                        return $data;
                    }),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->after(function () {
                        // Cek apakah masih ada diskon kuantitas lain
                        $count = $this->getOwnerRecord()->diskonKuantitas()->count();
                        if ($count === 0) {
                            $this->getOwnerRecord()->update([
                                'has_diskon_kuantitas' => false,
                            ]);
                        }
                    }),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make()
                        ->after(function () {
                            // Cek apakah masih ada diskon kuantitas
                            $count = $this->getOwnerRecord()->diskonKuantitas()->count();
                            if ($count === 0) {
                                $this->getOwnerRecord()->update([
                                    'has_diskon_kuantitas' => false,
                                ]);
                            }
                        }),
                ]),
            ]);
    }
}
