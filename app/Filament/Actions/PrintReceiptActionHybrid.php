<?php

namespace App\Filament\Actions;

use App\Services\PrintServiceHybrid;
use Filament\Actions\Action;
use Filament\Notifications\Notification;

/**
 * PrintReceiptAction (Hybrid Version)
 * 
 * Ini versi yang BENAR untuk setup multi-kasir:
 * PHP dispatch Livewire event → JS di browser kasir → Print Agent localhost
 * 
 * Pasang di ViewOrder page:
 *   protected function getHeaderActions(): array {
 *       return [PrintReceiptActionHybrid::make($this->record)];
 *   }
 */
class PrintReceiptActionHybrid
{
    public static function make($order = null): Action
    {
        return Action::make('print_receipt')
            ->label('Print Struk')
            ->icon('heroicon-o-printer')
            ->color('success')
            ->action(function ($record, \Livewire\Component $livewire, array $data) use ($order) {
                $targetOrder = $order ?? $record;

                if (!$targetOrder) {
                    Notification::make()
                        ->title('Error')
                        ->body('Data order tidak ditemukan.')
                        ->danger()
                        ->send();
                    return;
                }

                // Dispatch event ke browser — JS yang akan print
                (new PrintServiceHybrid)->dispatchPrint(
                    $livewire,
                    $targetOrder,
                    $data['printer_name'] ?? null
                );

                // Notifikasi sementara — konfirmasi sukses datang dari JS event
                Notification::make()
                    ->title('Permintaan Print Dikirim')
                    ->body('Menunggu konfirmasi dari Print Agent...')
                    ->info()
                    ->duration(3000)
                    ->send();
            });
    }

    public static function tableAction(): \Filament\Tables\Actions\Action
    {
        return \Filament\Tables\Actions\Action::make('print_receipt')
            ->label('Print')
            ->icon('heroicon-o-printer')
            ->color('success')
            ->action(function ($record, \Livewire\Component $livewire) {
                (new PrintServiceHybrid)->dispatchPrint($livewire, $record);

                Notification::make()
                    ->title('Permintaan Print Dikirim')
                    ->info()
                    ->duration(3000)
                    ->send();
            });
    }
}
