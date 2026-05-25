<?php

namespace App\Filament\Resources;

use App\Filament\Clusters\Pengaturan;
use App\Filament\Resources\PrintTerminalResource\Pages;
use App\Models\PrintTerminal;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class PrintTerminalResource extends Resource
{
    protected static ?string $model = PrintTerminal::class;

    protected static ?string $navigationIcon = 'heroicon-o-computer-desktop';

    protected static ?string $navigationLabel = 'Terminal Print';

    protected static ?string $pluralModelLabel = 'Terminal Print';

    protected static ?string $label = 'Terminal Print';

    protected static ?string $slug = 'terminal-print';

    protected static ?string $cluster = Pengaturan::class;

    protected static ?int $navigationSort = 4;

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('terminal_id')
                ->label('Terminal ID')
                ->required()
                ->maxLength(64)
                ->disabled(fn (?PrintTerminal $record) => filled($record))
                ->dehydrated(),
            Forms\Components\TextInput::make('nama_terminal')
                ->label('Nama Terminal')
                ->required()
                ->maxLength(255),
            Forms\Components\TextInput::make('agent_url')
                ->label('URL Print Agent')
                ->live(debounce: 500)
                ->required()
                ->maxLength(255)
                ->helperText('Isi IP atau hostname komputer yang menjalankan service Print Agent untuk terminal ini.'),
            Forms\Components\TextInput::make('agent_key')
                ->label('API Key')
                ->password()
                ->revealable()
                ->live(debounce: 500)
                ->required()
                ->helperText('Harus sama dengan PRINT_AGENT_KEY pada service Print Agent di komputer tersebut.'),
            Forms\Components\TextInput::make('printer_name')
                ->label('Printer Default')
                ->maxLength(255)
                ->placeholder('Kosongkan untuk memakai default printer dari Print Agent')
                ->helperText('Isi nama printer thermal jika ingin memaksa printer tertentu. Jika dikosongkan, Print Agent akan memakai printer default yang sudah diatur di komputernya.')
                ->dehydrateStateUsing(fn ($state) => filled($state) ? trim((string) $state) : null),
            Forms\Components\DateTimePicker::make('last_seen_at')
                ->label('Terakhir Terlihat')
                ->disabled()
                ->dehydrated(false),
            Forms\Components\Toggle::make('is_active')
                ->label('Aktif')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('nama_terminal')
                    ->searchable()
                    ->sortable(),
                Tables\Columns\TextColumn::make('terminal_id')
                    ->label('Terminal ID')
                    ->searchable()
                    ->copyable()
                    ->toggleable(),
                Tables\Columns\TextColumn::make('agent_url')
                    ->label('URL Agent')
                    ->searchable()
                    ->wrap(),
                Tables\Columns\TextColumn::make('printer_name')
                    ->label('Printer Default')
                    ->searchable()
                    ->placeholder('-'),
                Tables\Columns\IconColumn::make('is_active')
                    ->boolean(),
                Tables\Columns\TextColumn::make('last_seen_at')
                    ->label('Terakhir Terlihat')
                    ->dateTime()
                    ->sortable(),
                Tables\Columns\TextColumn::make('updated_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\DeleteBulkAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListPrintTerminals::route('/'),
            // 'create' => Pages\CreatePrintTerminal::route('/create'),
            // 'edit' => Pages\EditPrintTerminal::route('/{record}/edit'),
        ];
    }
}
