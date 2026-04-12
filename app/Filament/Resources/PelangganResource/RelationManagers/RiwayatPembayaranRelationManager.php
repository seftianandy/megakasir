<?php

namespace App\Filament\Resources\PelangganResource\RelationManagers;

use App\Models\MetodePembayaran;
use App\Models\Transaksi;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RiwayatPembayaranRelationManager extends RelationManager
{
    protected static string $relationship = 'pembayaranKasbons';

    protected static ?string $title = 'Riwayat Pembayaran Kasbon';

    protected static ?string $label = 'Pembayaran';

    public function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('transaksi_id')
                    ->label('Transaksi Kasbon')
                    ->options(function () {
                        return Transaksi::where('pelanggan_id', $this->ownerRecord->id)
                            ->kasbon()
                            ->get()
                            ->mapWithKeys(fn ($t) => [
                                $t->id => $t->nota_transaksi . ' — Sisa: Rp ' . number_format($t->sisa_pembayaran, 0, ',', '.'),
                            ]);
                    })
                    ->searchable()
                    ->preload()
                    ->required()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(function ($state, Forms\Set $set) {
                        if ($state) {
                            $transaksi = Transaksi::find($state);
                            if ($transaksi) {
                                $set('jumlah_bayar', (int) $transaksi->sisa_pembayaran);
                            }
                        }
                    }),

                Forms\Components\TextInput::make('jumlah_bayar')
                    ->label('Jumlah Dibayar')
                    ->prefix('Rp')
                    ->currencyMask(thousandSeparator: ',', decimalSeparator: '.', precision: 0)
                    ->required()
                    ->minValue(1),

                Forms\Components\Select::make('metode_pembayaran_id')
                    ->label('Metode Pembayaran')
                    ->options(MetodePembayaran::where('aktif', true)->pluck('nama_metode', 'id'))
                    ->required()
                    ->native(false),

                Forms\Components\DatePicker::make('tanggal_bayar')
                    ->label('Tanggal Bayar')
                    ->required()
                    ->default(now())
                    ->native(false)
                    ->maxDate(now()),

                Forms\Components\Textarea::make('catatan')
                    ->label('Catatan')
                    ->rows(2)
                    ->placeholder('Catatan pembayaran (opsional)'),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('id')
            ->columns([
                Tables\Columns\TextColumn::make('transaksi.nota_transaksi')
                    ->label('No. Nota Transaksi')
                    ->searchable()
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('tanggal_bayar')
                    ->label('Tanggal Bayar')
                    ->dateTime('d/m/Y H:i')
                    ->sortable(),

                Tables\Columns\TextColumn::make('jumlah_bayar')
                    ->label('Jumlah Dibayar')
                    ->money('IDR')
                    ->sortable()
                    ->weight('bold')
                    ->color('success')
                    ->summarize([
                        Tables\Columns\Summarizers\Sum::make()
                            ->money('IDR')
                            ->label('Total Dibayar'),
                    ]),

                Tables\Columns\TextColumn::make('metodePembayaran.nama_metode')
                    ->label('Metode')
                    ->badge()
                    ->color('info'),

                Tables\Columns\BadgeColumn::make('status')
                    ->label('Status')
                    ->colors([
                        'success' => 'lunas',
                        'warning' => 'sebagian',
                    ])
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'lunas'   => 'Lunas',
                        'sebagian' => 'Sebagian',
                        default   => $state,
                    }),

                Tables\Columns\TextColumn::make('catatan')
                    ->label('Catatan')
                    ->limit(30)
                    ->toggleable()
                    ->placeholder('-'),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Dicatat Oleh')
                    ->toggleable()
                    ->toggledHiddenByDefault(),
            ])
            ->defaultSort('tanggal_bayar', 'desc')
            ->headerActions([
                Tables\Actions\CreateAction::make()
                    ->label('Catat Pembayaran')
                    ->icon('heroicon-o-plus')
                    ->mutateFormDataUsing(function (array $data): array {
                        $data['pelanggan_id'] = $this->ownerRecord->id;
                        $data['user_id'] = auth()->id();
                        return $data;
                    })
                    ->visible(fn () => $this->ownerRecord->saldo_kasbon > 0),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }
}
