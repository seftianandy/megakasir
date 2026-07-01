<?php

namespace App\Filament\Resources;

use App\Filament\Clusters\Pengaturan;
use App\Filament\Resources\IklanResource\Pages;
use App\Models\Iklan;
use App\Services\IklanService;
use Filament\Forms;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Forms\Set;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class IklanResource extends Resource
{
    protected static ?string $model = Iklan::class;

    protected static ?string $navigationIcon = 'heroicon-o-megaphone';

    protected static ?string $navigationLabel = 'Pengaturan Iklan';

    protected static ?string $pluralModelLabel = 'Pengaturan Iklan';

    protected static ?string $label = 'Iklan';

    protected static ?string $slug = 'pengaturan-iklan';

    protected static ?string $cluster = Pengaturan::class;

    protected static ?int $navigationSort = 7;

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Radio::make('tipe')
                    ->label('Tipe Iklan')
                    ->options([
                        'gambar' => 'Gambar',
                        'video' => 'Video',
                    ])
                    ->inline()
                    ->required()
                    ->default('gambar')
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('file', null))
                    ->disabledOn('edit')
                    ->helperText('Gambar bisa diunggah lebih dari satu dan akan ditampilkan bergantian sebagai carousel. Video hanya boleh 1 yang aktif ditampilkan.'),

                FileUpload::make('file')
                    ->label('File Gambar')
                    ->disk('public')
                    ->directory('iklan/gambar')
                    ->visibility('public')
                    ->image()
                    ->acceptedFileTypes(['image/png', 'image/jpeg', 'image/webp'])
                    ->maxSize(5120)
                    ->required()
                    ->helperText('Format PNG, JPG, atau WEBP. Maksimal 5MB.')
                    ->visible(fn (Get $get) => $get('tipe') !== 'video'),

                // Field video — hanya tampil jika tipe = video
                FileUpload::make('file')
                    ->label('File Video')
                    ->disk('public')
                    ->directory('iklan/video')
                    ->visibility('public')
                    ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/ogg'])
                    ->maxSize(51200)
                    ->required()
                    ->helperText('Format MP4, WebM, atau OGG. Maksimal 50MB.')
                    ->visible(fn (Get $get) => $get('tipe') === 'video'),

                Forms\Components\TextInput::make('urutan')
                    ->label('Urutan Tampil')
                    ->numeric()
                    ->minValue(0)
                    ->default(0)
                    ->visible(fn (Get $get) => $get('tipe') === 'gambar')
                    ->helperText('Menentukan urutan gambar pada carousel. Angka lebih kecil tampil lebih dulu.'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('urutan')
            ->columns([
                Tables\Columns\ViewColumn::make('file')
                    ->label('Preview')
                    ->view('filament.resources.iklan.preview-column'),
                Tables\Columns\TextColumn::make('tipe')
                    ->label('Tipe')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => $state === 'video' ? 'Video' : 'Gambar')
                    ->color(fn (string $state) => $state === 'video' ? 'info' : 'success'),
                Tables\Columns\TextColumn::make('urutan')
                    ->label('Urutan')
                    ->sortable(),
                Tables\Columns\ToggleColumn::make('aktif')
                    ->label('Tampilkan')
                    ->onColor('primary')
                    ->offColor('gray')
                    ->afterStateUpdated(function (Iklan $record, bool $state) {
                        app(IklanService::class)->setActive($record, $state);

                        if ($record->tipe === 'video' && $state) {
                            \Filament\Notifications\Notification::make()
                                ->title('Video diaktifkan')
                                ->body('Semua iklan gambar dan video lain telah dinonaktifkan secara otomatis.')
                                ->warning()
                                ->send();
                        }
                    }),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('tipe')
                    ->options([
                        'gambar' => 'Gambar',
                        'video' => 'Video',
                    ]),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
                ]),
            ]);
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
            'index' => Pages\ListIklans::route('/'),
            // 'create' => Pages\CreateIklan::route('/create'),
            // 'edit' => Pages\EditIklan::route('/{record}/edit'),
        ];
    }
}
