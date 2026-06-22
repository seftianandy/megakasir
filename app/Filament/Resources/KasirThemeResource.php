<?php

namespace App\Filament\Resources;

use App\Filament\Clusters\Pengaturan;
use App\Filament\Resources\KasirThemeResource\Pages;
use App\Models\KasirTheme;
use App\Services\KasirThemeService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\HtmlString;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables;
use Filament\Tables\Table;

class KasirThemeResource extends Resource
{
    protected static ?string $model = KasirTheme::class;

    protected static ?string $navigationIcon = 'heroicon-o-swatch';

    protected static ?string $navigationLabel = 'Tema Kasir';

    protected static ?string $pluralModelLabel = 'Tema Kasir';

    protected static ?string $label = 'Tema Kasir';

    protected static ?string $slug = 'tema-kasir';

    protected static ?string $cluster = Pengaturan::class;

    protected static ?int $navigationSort = 3;

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Section::make('Informasi Tema')
                    ->description('Tema kasir didefinisikan oleh sistem. Tema baru akan otomatis tersedia saat aplikasi diperbarui.')
                    ->schema([
                        Forms\Components\Grid::make(3)
                            ->schema([

                                Forms\Components\Group::make([
                                    Forms\Components\Placeholder::make('nama_tema')
                                        ->label('Nama Tema')
                                        ->content(fn (?KasirTheme $record) => $record?->nama_tema ?? '-'),

                                    Forms\Components\Placeholder::make('slug_placeholder')
                                        ->label('Slug')
                                        ->content(fn (?KasirTheme $record) => $record?->slug ?? '-'),

                                    Forms\Components\Placeholder::make('deskripsi_placeholder')
                                        ->label('Deskripsi')
                                        ->content(fn (?KasirTheme $record) => $record?->deskripsi ?? '-'),
                                ])
                                ->columnSpan(2),

                                Forms\Components\Placeholder::make('preview_image_placeholder')
                                    ->label('Gambar Preview')
                                    ->content(fn (?KasirTheme $record): HtmlString => new HtmlString(
                                        $record?->preview_url
                                            ? '<div style="display: flex; flex-direction: column; gap: 8px; align-items: flex-start;">'
                                                . '<img src="' . e($record->preview_url) . '" style="width: 100%; max-width: 260px; height: auto; border-radius: 8px; border: 1px solid #e5e7eb;">'
                                                . '<a href="' . e($record->preview_url) . '" target="_blank" rel="noopener" style="display: inline-flex; align-items: center; padding: 6px 14px; border-radius: 6px; font-size: 13px; font-weight: 500; color: #fff; background: #2E7683; border: 1px solid #2E7683; text-decoration: none; transition: all 0.15s ease;" onmouseover="this.style.background=\'#2E7683\';" onmouseout="this.style.background=\'#2E7683\';">Lihat Gambar</a>'
                                                . '</div>'
                                            : 'Tidak ada preview'
                                    ))
                                    ->columnSpan(1),
                            ])
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        $themeService = app(KasirThemeService::class);

        return $table
            ->defaultSort('sort_order')
            ->columns([
                Tables\Columns\ImageColumn::make('preview_url')
                    ->label('Preview')
                    ->size(96)
                    ->square(),
                Tables\Columns\TextColumn::make('nama_tema')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                Tables\Columns\TextColumn::make('slug')
                    ->badge()
                    ->searchable(),
                Tables\Columns\TextColumn::make('deskripsi')
                    ->limit(40)
                    ->words(8)
                    ->toggleable(),
                Tables\Columns\TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->onColor('primary')
                    ->offColor('gray')
                    ->afterStateUpdated(function (KasirTheme $record, bool $state) use ($themeService): void {
                        if ($state) {
                            $themeService->activateTheme($record);

                            return;
                        }

                        $themeService->deactivateTheme($record);
                    }),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\TernaryFilter::make('is_active')
                    ->label('Status'),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ])
            ->bulkActions([]);
    }

    public static function getRelations(): array
    {
        return [];
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListKasirThemes::route('/'),
        ];
    }
}
