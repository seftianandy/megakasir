<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ShiftKerjaResource\Pages;
use App\Filament\Clusters\Master;
use App\Models\ShiftKerja;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\HtmlString;

class ShiftKerjaResource extends Resource
{
    protected static ?string $model = ShiftKerja::class;

    protected static ?string $navigationIcon = 'heroicon-o-clock';

    protected static ?string $navigationLabel = 'Shift Kerja';

    protected static ?string $pluralModelLabel = 'Shift Kerja';

    protected static ?string $label = 'Shift Kerja';

    protected static ?string $slug = 'shift-kerja';

    protected static ?string $cluster = Master::class;

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Shift')
                    ->schema([
                        Forms\Components\TextInput::make('nama_shift')
                            ->required()
                            ->maxLength(100)
                            ->label('Nama Shift')
                            ->placeholder('Contoh: Pagi, Siang, Malam')
                            ->columnSpanFull(),

                        Forms\Components\TimePicker::make('jam_mulai')
                            ->label('Jam Mulai')
                            ->seconds(false)
                            ->helperText('Waktu mulai shift'),

                        Forms\Components\TimePicker::make('jam_selesai')
                            ->label('Jam Selesai')
                            ->seconds(false)
                            ->helperText('Waktu selesai shift'),

                        Forms\Components\Toggle::make('is_active')
                            ->label('Status Aktif')
                            ->default(true)
                            ->helperText('Shift yang aktif akan muncul di pilihan kasir'),

                        Forms\Components\Textarea::make('keterangan')
                            ->maxLength(65535)
                            ->columnSpanFull()
                            ->rows(3)
                            ->label('Keterangan'),

                        Forms\Components\Placeholder::make('info')
                            ->label('Informasi')
                            ->content(new HtmlString('
                                <div class="text-sm space-y-2">
                                    <p><strong>Tips:</strong></p>
                                    <ul class="list-disc list-inside space-y-1">
                                        <li>Untuk toko tanpa shift, gunakan shift "Full Day" saja</li>
                                        <li>Shift bisa melewati tengah malam (contoh: 20:00 - 02:00)</li>
                                        <li>Jam mulai dan jam selesai bersifat opsional</li>
                                    </ul>
                                </div>
                            '))
                            ->columnSpanFull(),
                    ])
                    ->columns(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama_shift')
                    ->searchable()
                    ->sortable()
                    ->label('Nama Shift')
                    ->weight('bold'),

                Tables\Columns\TextColumn::make('jam_mulai')
                    ->formatStateUsing(fn ($state) => $state ? \Carbon\Carbon::parse($state)->format('H:i') : '-')
                    ->label('Jam Mulai')
                    ->sortable(),

                Tables\Columns\TextColumn::make('jam_selesai')
                    ->formatStateUsing(fn ($state) => $state ? \Carbon\Carbon::parse($state)->format('H:i') : '-')
                    ->label('Jam Selesai')
                    ->sortable(),

                Tables\Columns\TextColumn::make('durasi')
                    ->label('Durasi')
                    ->getStateUsing(function (ShiftKerja $record) {
                        if (!$record->jam_mulai || !$record->jam_selesai) {
                            return '-';
                        }

                        $mulai = \Carbon\Carbon::parse($record->jam_mulai);
                        $selesai = \Carbon\Carbon::parse($record->jam_selesai);

                        // Handle shift melewati tengah malam
                        if ($selesai->lt($mulai)) {
                            $selesai->addDay();
                        }

                        $diff = $mulai->diff($selesai);
                        return $diff->h . ' jam ' . $diff->i . ' menit';
                    })
                    ->badge()
                    ->color('info'),

                Tables\Columns\IconColumn::make('is_active')
                    ->boolean()
                    ->label('Status')
                    ->sortable(),

                Tables\Columns\TextColumn::make('transaksi_count')
                    ->counts('transaksi')
                    ->label('Transaksi')
                    ->badge()
                    ->color('success'),

                Tables\Columns\TextColumn::make('created_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('nama_shift')
            ->filters([
                Tables\Filters\TrashedFilter::make(),
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status')
                    ->placeholder('Semua')
                    ->trueLabel('Aktif')
                    ->falseLabel('Tidak Aktif'),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make()
                    ->before(function (ShiftKerja $record) {
                        if ($record->transaksi()->count() > 0) {
                            throw new \Exception('Tidak dapat menghapus shift yang sudah digunakan di transaksi!');
                        }
                    }),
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

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListShiftKerjas::route('/'),
            'create' => Pages\CreateShiftKerja::route('/create'),
            'edit' => Pages\EditShiftKerja::route('/{record}/edit'),
        ];
    }
}
