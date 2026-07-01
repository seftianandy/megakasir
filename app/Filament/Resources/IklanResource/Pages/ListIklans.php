<?php

namespace App\Filament\Resources\IklanResource\Pages;

use App\Filament\Resources\IklanResource;
use Filament\Actions;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListIklans extends ListRecords
{
    protected static string $resource = IklanResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\Action::make('terapkanIklan')
                ->label('Terapkan Iklan')
                ->icon('heroicon-o-arrow-path')
                ->color('gray')
                ->action(function () {
                    $this->dispatch('iklan-diterapkan');

                    Notification::make()
                        ->title('Iklan diterapkan')
                        ->body('Halaman display pelanggan yang sedang terbuka akan diperbarui otomatis tanpa perlu di-refresh.')
                        ->success()
                        ->send();
                }),
            Actions\CreateAction::make(),
        ];
    }

    public function getFooter(): ?\Illuminate\Contracts\View\View
    {
        return view('filament.resources.iklan.broadcast-script');
    }
}
