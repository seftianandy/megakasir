<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PemasukanResource\Pages;
use App\Models\Pemasukan;
use App\Filament\Clusters\Keuangan;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;

class PemasukanResource extends Resource
{
    protected static ?string $model = Pemasukan::class;

    protected static ?string $navigationIcon = 'heroicon-o-arrow-down-circle';

    protected static ?string $cluster = Keuangan::class;

    protected static ?string $navigationLabel = 'Pemasukan';

    protected static ?string $modelLabel = 'Pemasukan';

    protected static ?string $pluralModelLabel = 'Pemasukan';

    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Pemasukan')
                    ->schema([
                        Forms\Components\Select::make('tipe_pemasukan')
                            ->label('Tipe Pemasukan')
                            ->options([
                                'saldo_awal' => '💰 Saldo Awal',
                                'modal_tambahan' => '💵 Modal Tambahan',
                                'bagi_hasil' => '📊 Bagi Hasil',
                                'pinjaman' => '🤝 Pinjaman',
                                'investasi' => '📈 Investasi',
                                'pendapatan_lain' => '🎁 Pendapatan Lain-lain',
                                'lainnya' => '📥 Lainnya',
                            ])
                            ->required()
                            ->native(false)
                            ->reactive()
                            ->afterStateUpdated(function ($state, Forms\Set $set) {
                                // Auto set is_saldo_awal jika tipe = saldo_awal
                                $set('is_saldo_awal', $state === 'saldo_awal');
                            }),

                        Forms\Components\DatePicker::make('tanggal')
                            ->label('Tanggal')
                            ->required()
                            ->native(false)
                            ->maxDate(now())
                            ->default(now()),

                        Forms\Components\TextInput::make('jumlah')
                            ->label('Jumlah')
                            ->prefix('Rp ')
                            ->currencyMask(thousandSeparator: ',',decimalSeparator: '.',precision: 0)
                            ->maxLength(15)
                            ->required()
                            ->step(1000)
                            ->helperText('Masukkan nominal pemasukan'),
                    ])->columns(3),

                Forms\Components\Section::make('Detail & Dokumentasi')
                    ->schema([
                        Forms\Components\Textarea::make('keterangan')
                            ->label('Keterangan')
                            ->rows(3)
                            ->placeholder('Masukkan keterangan pemasukan...'),

                        Forms\Components\FileUpload::make('bukti_pemasukan')
                            ->label('Bukti/Dokumentasi')
                            ->image()
                            ->directory('pemasukan-bukti')
                            ->maxSize(2048)
                            ->helperText('Upload foto/scan bukti pemasukan (max 2MB)'),

                        Forms\Components\Toggle::make('is_saldo_awal')
                            ->label('Tandai sebagai Saldo Awal')
                            ->helperText('Aktifkan jika ini adalah saldo awal kas')
                            ->disabled(fn (Forms\Get $get) => $get('tipe_pemasukan') === 'saldo_awal')
                            ->dehydrated(),
                    ]),

                Forms\Components\Section::make('Informasi Sistem')
                    ->schema([
                        Forms\Components\Placeholder::make('created_info')
                            ->label('Dibuat')
                            ->content(fn ($record) => $record ?
                                $record->created_at->format('d/m/Y H:i') . ' oleh ' . ($record->user->name ?? '-')
                                : '-')
                            ->visible(fn ($record) => $record !== null),

                        Forms\Components\Placeholder::make('updated_info')
                            ->label('Terakhir Diupdate')
                            ->content(fn ($record) => $record ?
                                $record->updated_at->format('d/m/Y H:i')
                                : '-')
                            ->visible(fn ($record) => $record !== null),
                    ])
                    ->columns(2)
                    ->hidden(fn ($record) => $record === null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('tanggal')
                    ->label('Tanggal')
                    ->date('d/m/Y')
                    ->sortable()
                    ->searchable(),

                Tables\Columns\BadgeColumn::make('tipe_pemasukan')
                    ->label('Tipe')
                    ->formatStateUsing(fn ($record) => $record->tipe_label)
                    ->colors([
                        'success' => 'saldo_awal',
                        'info' => 'modal_tambahan',
                        'warning' => 'bagi_hasil',
                        'danger' => 'pinjaman',
                        'primary' => 'investasi',
                        'gray' => 'pendapatan_lain',
                        'secondary' => 'lainnya',
                    ])
                    ->icon(fn ($record) => $record->tipe_icon)
                    ->sortable(),

                Tables\Columns\TextColumn::make('jumlah')
                    ->label('Jumlah')
                    ->money('IDR')
                    ->sortable()
                    ->summarize([
                        Tables\Columns\Summarizers\Sum::make()
                            ->money('IDR')
                            ->label('Total'),
                    ]),

                Tables\Columns\TextColumn::make('keterangan')
                    ->label('Keterangan')
                    ->limit(50)
                    ->searchable()
                    ->toggleable(),

                Tables\Columns\IconColumn::make('is_saldo_awal')
                    ->label('Saldo Awal')
                    ->boolean()
                    ->toggleable()
                    ->toggledHiddenByDefault(),

                Tables\Columns\ImageColumn::make('bukti_pemasukan')
                    ->label('Bukti')
                    ->circular()
                    ->toggleable()
                    ->toggledHiddenByDefault(),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Dibuat Oleh')
                    ->toggleable()
                    ->toggledHiddenByDefault(),

                Tables\Columns\TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable()
                    ->toggledHiddenByDefault(),
            ])
            ->defaultSort('tanggal', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('tipe_pemasukan')
                    ->label('Tipe')
                    ->options([
                        'saldo_awal' => 'Saldo Awal',
                        'modal_tambahan' => 'Modal Tambahan',
                        'bagi_hasil' => 'Bagi Hasil',
                        'pinjaman' => 'Pinjaman',
                        'investasi' => 'Investasi',
                        'pendapatan_lain' => 'Pendapatan Lain-lain',
                        'lainnya' => 'Lainnya',
                    ])
                    ->multiple(),

                Tables\Filters\Filter::make('is_saldo_awal')
                    ->label('Hanya Saldo Awal')
                    ->query(fn (Builder $query) => $query->saldoAwal()),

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
                            ->when($data['dari'], fn (Builder $query, $date) => $query->whereDate('tanggal', '>=', $date))
                            ->when($data['sampai'], fn (Builder $query, $date) => $query->whereDate('tanggal', '<=', $date));
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ])
            ->emptyStateActions([
                Tables\Actions\CreateAction::make()
                    ->icon('heroicon-o-plus'),
            ])
            ->emptyStateHeading('Belum ada data pemasukan')
            ->emptyStateDescription('Mulai tambahkan pemasukan pertama Anda')
            ->emptyStateIcon('heroicon-o-arrow-down-circle');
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
            'index' => Pages\ListPemasukans::route('/'),
            'create' => Pages\CreatePemasukan::route('/create'),
            'edit' => Pages\EditPemasukan::route('/{record}/edit'),
        ];
    }

    public static function getNavigationBadge(): ?string
    {
        return static::getModel()::count();
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }
}
