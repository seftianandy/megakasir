<?php

namespace App\Filament\Resources\PenitipanResource\Pages;

use App\Filament\Resources\PenitipanResource;
use App\Models\Penitipan;
use Filament\Actions;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewPenitipan extends ViewRecord
{
    protected static string $resource = PenitipanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make()
                ->visible(fn () => $this->getRecord()->status !== 'selesai'),

            Actions\Action::make('mulai')
                ->label('Mulai Berjalan')
                ->icon('heroicon-o-play-circle')
                ->color('warning')
                ->visible(fn () => $this->getRecord()->status === 'draft')
                ->requiresConfirmation()
                ->modalHeading('Mulai Penjualan Barang Titipan')
                ->modalDescription('Setelah dimulai, produk titipan akan muncul di kasir. Lanjutkan?')
                ->action(function () {
                    $record = $this->getRecord();

                    if ($record->items()->count() === 0) {
                        Notification::make()
                            ->title('Tidak dapat dimulai!')
                            ->body('Tambahkan minimal satu barang sebelum memulai.')
                            ->danger()
                            ->send();
                        return;
                    }

                    $record->update(['status' => 'berjalan']);

                    $record->items()->each(function ($item) {
                        if ($item->produk) {
                            $item->produk->update(['is_active' => true]);
                        }
                    });

                    $this->refreshFormData(['status']);

                    Notification::make()
                        ->title('Penitipan dimulai!')
                        ->body("Produk titipan dari {$record->penjual->nama} sudah aktif di kasir.")
                        ->success()
                        ->send();
                }),

            Actions\Action::make('selesaikan')
                ->label('Selesaikan Penjualan')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn () => $this->getRecord()->status === 'berjalan')
                ->requiresConfirmation()
                ->modalHeading('Selesaikan Penitipan')
                ->modalDescription(fn () => PenitipanResource::buildModalDescriptionSelesai($this->getRecord()))
                ->action(function () {
                    $record = $this->getRecord();
                    $record->load('items');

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

                    $record->items()->each(function ($item) {
                        if ($item->produk) {
                            $item->produk->update(['is_active' => false]);
                        }
                    });

                    $this->refreshFormData(['status', 'tanggal_selesai']);

                    Notification::make()
                        ->title('Penitipan selesai!')
                        ->body("Periode {$record->kode} telah ditutup.")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function infolist(Infolist $infolist): Infolist
    {
        return $infolist
            ->schema([
                // ── Header info penitipan ──────────────────────────────────────
                Infolists\Components\Section::make('Detail Penitipan')
                    ->schema([
                        Infolists\Components\TextEntry::make('kode')
                            ->label('Kode')
                            ->weight('bold')
                            ->copyable()
                            ->fontFamily('mono'),

                        Infolists\Components\TextEntry::make('penjual.nama')
                            ->label('Penjual'),

                        Infolists\Components\TextEntry::make('tanggal_titip')
                            ->label('Tanggal Titip')
                            ->date('d MMMM Y'),

                        Infolists\Components\TextEntry::make('status')
                            ->label('Status')
                            ->badge()
                            ->formatStateUsing(fn ($state) => match ($state) {
                                'draft'    => 'Draft',
                                'berjalan' => 'Berjalan',
                                'selesai'  => 'Selesai',
                                default    => $state,
                            })
                            ->color(fn ($state) => match ($state) {
                                'draft'    => 'gray',
                                'berjalan' => 'warning',
                                'selesai'  => 'success',
                                default    => 'gray',
                            }),

                        Infolists\Components\TextEntry::make('tanggal_selesai')
                            ->label('Tanggal Selesai')
                            ->formatStateUsing(fn ($state) => $state
                                ? \Carbon\Carbon::parse($state)->translatedFormat('d MMMM Y')
                                : '-'),

                        Infolists\Components\TextEntry::make('keterangan')
                            ->label('Keterangan')
                            ->formatStateUsing(fn ($state) => $state ?: '-')
                            ->columnSpanFull(),
                    ])
                    ->columns(3),

                // ── Ringkasan keuangan ─────────────────────────────────────────
                Infolists\Components\Section::make('Ringkasan')
                    ->schema([
                        Infolists\Components\TextEntry::make('total_omzet')
                            ->label('Total Omzet')
                            ->getStateUsing(fn ($record) => 'Rp ' . number_format($record->total_omzet, 0, ',', '.'))
                            ->weight('bold')
                            ->color('primary'),

                        Infolists\Components\TextEntry::make('total_keuntungan_toko')
                            ->label('Keuntungan Toko')
                            ->getStateUsing(fn ($record) => 'Rp ' . number_format($record->total_keuntungan_toko, 0, ',', '.'))
                            ->weight('bold')
                            ->color('success'),

                        Infolists\Components\TextEntry::make('total_hak_penjual')
                            ->label('Hak Penjual')
                            ->getStateUsing(fn ($record) => 'Rp ' . number_format($record->total_hak_penjual, 0, ',', '.'))
                            ->weight('bold')
                            ->color('warning'),

                        Infolists\Components\TextEntry::make('total_titip_qty')
                            ->label('Total Dititip')
                            ->getStateUsing(fn ($record) => $record->items->sum('jumlah_titip') . ' pcs'),

                        Infolists\Components\TextEntry::make('total_terjual_qty')
                            ->label('Total Terjual')
                            ->getStateUsing(fn ($record) => $record->items->sum('jumlah_terjual') . ' pcs')
                            ->color('success'),

                        Infolists\Components\TextEntry::make('total_sisa_qty')
                            ->label('Sisa / Dikembalikan')
                            ->getStateUsing(function ($record) {
                                $sisa      = $record->items->sum(fn ($i) => $i->sisa);
                                $kembali   = $record->items->sum('jumlah_dikembalikan');
                                return "{$sisa} pcs sisa / {$kembali} pcs kembali";
                            }),
                    ])
                    ->columns(3),

                // ── Tabel barang titipan ───────────────────────────────────────
                Infolists\Components\Section::make('Daftar Barang Titipan')
                    ->schema([
                        Infolists\Components\RepeatableEntry::make('items')
                            ->label('')
                            ->schema([
                                Infolists\Components\TextEntry::make('nama_produk')
                                    ->label('Produk')
                                    ->weight('bold'),

                                Infolists\Components\TextEntry::make('harga_jual')
                                    ->label('Harga Jual')
                                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state, 0, ',', '.')),

                                Infolists\Components\TextEntry::make('keuntungan_toko')
                                    ->label('Keuntungan Toko')
                                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                                    ->color('success'),

                                Infolists\Components\TextEntry::make('hak_penjual')
                                    ->label('Hak Penjual')
                                    ->formatStateUsing(fn ($state) => 'Rp ' . number_format($state, 0, ',', '.'))
                                    ->color('warning'),

                                Infolists\Components\TextEntry::make('jumlah_titip')
                                    ->label('Dititip'),

                                Infolists\Components\TextEntry::make('jumlah_terjual')
                                    ->label('Terjual')
                                    ->color('success'),

                                Infolists\Components\TextEntry::make('sisa')
                                    ->label('Sisa')
                                    ->getStateUsing(fn ($record) => $record->sisa),

                                Infolists\Components\TextEntry::make('jumlah_dikembalikan')
                                    ->label('Dikembalikan')
                                    ->default('0'),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
