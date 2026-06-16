<?php

namespace App\Filament\Resources\PelangganResource\RelationManagers;

use App\Filament\Clusters\Pelaporan\Pages\DetailTransaksiPage;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class TransaksiKasbonRelationManager extends RelationManager
{
    protected static string $relationship = 'transaksis';

    protected static ?string $title = 'Riwayat Transaksi';

    protected static ?string $label = 'Transaksi';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('nota_transaksi')
            ->modifyQueryUsing(fn (Builder $query) => $query
                ->with(['user', 'metodePembayaran'])
                ->orderBy('tanggal_transaksi', 'desc')
            )
            ->columns([
                // No. Nota — dicoret jika batal
                Tables\Columns\TextColumn::make('nota_transaksi')
                    ->label('No. Nota')
                    ->searchable()
                    ->copyable()
                    ->copyMessage('Nomor disalin')
                    ->weight('bold')
                    ->extraAttributes(fn ($record) => ($record?->status_transaksi === 'batal')
                        ? ['style' => 'text-decoration: line-through; color: #ef4444;']
                        : []
                    )
                    ->description(fn ($record): ?string => ($record?->status_transaksi === 'batal')
                        ? 'BATAL' . ($record->alasan_pembatalan ? ': ' . $record->alasan_pembatalan : '')
                        : null
                    ),

                Tables\Columns\TextColumn::make('tanggal_transaksi')
                    ->label('Tanggal')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->extraAttributes(fn ($record) => ($record?->status_transaksi === 'batal')
                        ? ['style' => 'text-decoration: line-through; opacity: 0.6;']
                        : []
                    ),

                Tables\Columns\TextColumn::make('grand_total')
                    ->label('Total Tagihan')
                    ->money('IDR')
                    ->sortable()
                    ->extraAttributes(fn ($record) => ($record?->status_transaksi === 'batal')
                        ? ['style' => 'text-decoration: line-through; opacity: 0.6;']
                        : []
                    ),

                Tables\Columns\TextColumn::make('sisa_pembayaran')
                    ->label('Sisa Belum Dibayar')
                    ->money('IDR')
                    ->sortable()
                    ->color(fn ($record) => match (true) {
                        $record?->status_transaksi === 'batal' => 'gray',
                        ($record?->sisa_pembayaran ?? 0) > 0   => 'danger',
                        default                                 => 'success',
                    })
                    ->weight(fn ($record) => ($record?->sisa_pembayaran ?? 0) > 0 ? 'bold' : 'normal')
                    ->extraAttributes(fn ($record) => ($record?->status_transaksi === 'batal')
                        ? ['style' => 'text-decoration: line-through; opacity: 0.6;']
                        : []
                    ),

                // Status pembayaran (lunas/kasbon/cicilan)
                Tables\Columns\BadgeColumn::make('status_pembayaran')
                    ->label('Pembayaran')
                    ->colors([
                        'success' => 'lunas',
                        'danger'  => 'kasbon',
                        'warning' => 'cicilan',
                    ])
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'lunas'   => 'Lunas',
                        'kasbon'  => 'Kasbon',
                        'cicilan' => 'Cicilan',
                        default   => $state,
                    })
                    ->extraAttributes(fn ($record) => ($record?->status_transaksi === 'batal')
                        ? ['style' => 'opacity: 0.45;']
                        : []
                    ),

                // Status transaksi — hanya tampil jika batal/refund
                Tables\Columns\BadgeColumn::make('status_transaksi')
                    ->label('Status')
                    ->colors([
                        'danger'  => 'batal',
                        'warning' => 'refund',
                    ])
                    ->formatStateUsing(fn ($state) => match ($state) {
                        'batal'  => 'Batal',
                        'refund' => 'Refund',
                        default  => ucfirst($state ?? 'Normal'),
                    })
                    ->visible(fn ($record): bool =>
                        $record !== null && in_array($record->status_transaksi, ['batal', 'refund'])
                    ),

                Tables\Columns\TextColumn::make('user.name')
                    ->label('Kasir')
                    ->toggleable()
                    ->toggledHiddenByDefault(),
            ])
            ->recordClasses(fn ($record) => match ($record?->status_transaksi) {
                'batal'  => 'bg-red-50 dark:bg-red-950/20',
                'refund' => 'bg-orange-50 dark:bg-orange-950/20',
                default  => '',
            })
            ->defaultSort('tanggal_transaksi', 'desc')
            ->filters([
                Tables\Filters\SelectFilter::make('status_pembayaran')
                    ->label('Status Pembayaran')
                    ->options([
                        'lunas'   => 'Lunas',
                        'kasbon'  => 'Kasbon',
                        'cicilan' => 'Cicilan',
                    ]),

                Tables\Filters\SelectFilter::make('status_transaksi')
                    ->label('Status Transaksi')
                    ->options([
                        'batal'  => 'Batal',
                        'refund' => 'Refund',
                    ]),

                Tables\Filters\Filter::make('belum_lunas')
                    ->label('Kasbon / Belum Lunas')
                    ->query(fn (Builder $query) => $query
                        ->where(function ($q) {
                            $q->whereIn('status_pembayaran', ['kasbon', 'cicilan'])
                              ->where('sisa_pembayaran', '>', 0);
                        })
                        ->where(fn ($q) => $q
                            ->whereNull('status_transaksi')
                            ->orWhere('status_transaksi', '!=', 'batal')
                        )
                    )
                    ->toggle(),
            ])
            ->headerActions([])
            ->actions([
                Tables\Actions\Action::make('lihat_detail')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->color('info')
                    ->tooltip('Lihat detail transaksi & proses pembayaran')
                    ->url(fn ($record) => DetailTransaksiPage::getUrl(['id' => $record->id])),

                Tables\Actions\Action::make('bayar')
                    ->label('Bayar')
                    ->icon('heroicon-o-banknotes')
                    ->color('success')
                    ->tooltip('Proses pembayaran kasbon — klik untuk buka halaman detail')
                    ->url(fn ($record) => DetailTransaksiPage::getUrl(['id' => $record->id]))
                    ->visible(fn ($record): bool =>
                        $record !== null
                        && in_array($record->status_pembayaran, ['kasbon', 'cicilan'])
                        && ($record->sisa_pembayaran ?? 0) > 0
                        && $record->status_transaksi !== 'batal'
                    ),
            ])
            ->bulkActions([]);
    }
}
