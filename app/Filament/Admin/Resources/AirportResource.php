<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AirportResource\Pages;
use App\Models\Airport;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;

class AirportResource extends Resource
{
    protected static ?string $model = Airport::class;

    protected static ?string $navigationIcon = 'heroicon-o-building-office-2';

    protected static ?string $navigationGroup = 'Infrastruktur';

    protected static ?string $navigationLabel = 'Bandara';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperAdmin();
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('code')
                ->label('Kode IATA')
                ->required()
                ->maxLength(16)
                ->unique(ignoreRecord: true),
            Forms\Components\TextInput::make('name')
                ->label('Nama Bandara')
                ->required()
                ->maxLength(255),
            Forms\Components\TextInput::make('city')
                ->label('Kota')
                ->maxLength(255),
            Forms\Components\Select::make('timezone')
                ->label('Zona Waktu')
                ->options([
                    'Asia/Jakarta' => 'Asia/Jakarta (WIB)',
                    'Asia/Makassar' => 'Asia/Makassar (WITA)',
                    'Asia/Jayapura' => 'Asia/Jayapura (WIT)',
                ])
                ->default('Asia/Jakarta')
                ->required(),
            Forms\Components\TextInput::make('latitude')
                ->label('Latitude')
                ->numeric()
                ->step('any')
                ->placeholder('-6.125556'),
            Forms\Components\TextInput::make('longitude')
                ->label('Longitude')
                ->numeric()
                ->step('any')
                ->placeholder('106.655833'),
            Forms\Components\Toggle::make('is_active')
                ->label('Aktif')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('code')->label('Kode')->badge()->searchable()->sortable(),
                Tables\Columns\TextColumn::make('name')->label('Nama Bandara')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('city')->label('Kota')->searchable(),
                Tables\Columns\TextColumn::make('timezone')->label('Timezone'),
                Tables\Columns\IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAirports::route('/'),
            'create' => Pages\CreateAirport::route('/create'),
            'edit' => Pages\EditAirport::route('/{record}/edit'),
        ];
    }
}
