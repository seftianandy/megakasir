<?php

namespace App\Filament\Resources\NotaPembelianResource\Pages;

use App\Filament\Resources\NotaPembelianResource;
use App\Models\NotaPembelian;
use Filament\Actions;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Repeater;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewNotaPembelian extends ViewRecord
{
    protected static string $resource = NotaPembelianResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\EditAction::make(),

            // ── Transisi: Order → Proses ──────────────────────────────────
            Actions\Action::make('mulai_proses')
                ->label('Tandai Proses')
                ->color('warning')
                ->icon('heroicon-o-truck')
                ->visible(fn () => $this->record->status === NotaPembelian::STATUS_ORDER)
                ->form([
                    Textarea::make('catatan')
                        ->label('Catatan')
                        ->rows(2)
                        ->placeholder('Mis: Barang sedang dalam perjalanan, estimasi tiba 2 hari lagi.')
                        ->maxLength(500),
                ])
                ->action(function (array $data) {
                    try {
                        $this->record->mulaiProses($data['catatan'] ?? null);
                        $this->refreshFormData(['status', 'tanggal_proses']);
                        Notification::make()->title('Status diperbarui ke Proses')->success()->send();
                    } catch (\Exception $e) {
                        Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                    }
                }),

            // ── Transisi: Proses/Order → Selesai ─────────────────────────
            Actions\Action::make('selesaikan')
                ->label('Konfirmasi Selesai')
                ->color('success')
                ->icon('heroicon-o-check-badge')
                ->visible(fn () => in_array($this->record->status, [
                    NotaPembelian::STATUS_ORDER,
                    NotaPembelian::STATUS_PROSES,
                ]))
                ->form(function () {
                    // Buat field per item untuk isi jumlah_diterima + catatan selisih
                    $items = $this->record->stokMasuks()->with('produk.satuanProduk')->get();

                    $schema = [];
                    foreach ($items as $stokMasuk) {
                        $namaProduk = $stokMasuk->produk?->nama_produk ?? 'Produk #' . $stokMasuk->id;
                        $satuan     = $stokMasuk->produk?->satuanProduk?->nama_satuan ?? 'unit';
                        $jumlahOrder = $stokMasuk->jumlah_order ?? $stokMasuk->jumlah;

                        $schema[] = \Filament\Forms\Components\Section::make($namaProduk)
                            ->columns(2)
                            ->compact()
                            ->schema([
                                TextInput::make("items.{$stokMasuk->id}.jumlah_diterima")
                                    ->label("Jumlah Diterima ({$satuan})")
                                    ->numeric()
                                    ->minValue(0)
                                    ->default($jumlahOrder)
                                    ->required()
                                    ->helperText("Order: {$jumlahOrder} {$satuan}. Isi sesuai yang benar-benar diterima."),

                                Textarea::make("items.{$stokMasuk->id}.catatan_selisih")
                                    ->label('Catatan Selisih')
                                    ->rows(1)
                                    ->placeholder('Mis: 2 unit rusak, dikembalikan ke supplier.')
                                    ->helperText('Isi jika jumlah diterima berbeda dari order.'),
                            ]);
                    }

                    $schema[] = Textarea::make('catatan_nota')
                        ->label('Catatan Konfirmasi')
                        ->rows(2)
                        ->placeholder('Catatan untuk konfirmasi penerimaan barang (opsional).')
                        ->columnSpanFull();

                    return $schema;
                })
                ->modalWidth('2xl')
                ->modalHeading('Konfirmasi Penerimaan Barang')
                ->modalDescription('Isi jumlah aktual yang diterima untuk setiap produk. Jika ada selisih, tambahkan catatan penjelasan.')
                ->modalSubmitActionLabel('Konfirmasi Selesai')
                ->action(function (array $data) {
                    try {
                        $itemUpdates = $data['items'] ?? [];
                        $catatan     = $data['catatan_nota'] ?? null;

                        $this->record->selesaikan($itemUpdates, $catatan);
                        $this->refreshFormData(['status', 'tanggal_selesai', 'total_nilai']);

                        Notification::make()
                            ->title('Barang berhasil dikonfirmasi')
                            ->body('Status nota diperbarui ke Selesai. Stok produk telah diperbarui.')
                            ->success()->send();

                    } catch (\Exception $e) {
                        Notification::make()->title('Gagal')->body($e->getMessage())->danger()->send();
                    }
                }),
        ];
    }
}
