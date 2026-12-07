<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\AirportGateResource\Pages;
use App\Models\AirportGate;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AirportGateResource extends Resource
{
    protected static ?string $model = AirportGate::class;

    protected static ?string $navigationIcon = 'heroicon-o-map-pin';

    protected static ?string $navigationGroup = 'Infrastruktur';

    protected static ?string $navigationLabel = 'Terminal & Gate';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();
        $user = auth()->user();

        if ($user instanceof User && $user->isLocalAdmin()) {
            $query->where('airport_id', $user->airport_id);
        }

        return $query;
    }

    public static function form(Form $form): Form
    {
        $user = auth()->user();
        $isLocalAdmin = $user instanceof User && $user->isLocalAdmin();

        return $form->schema([
            Forms\Components\Select::make('airport_id')
                ->label('Bandara')
                ->relationship('airport', 'name')
                ->default(fn () => $isLocalAdmin ? $user->airport_id : null)
                ->disabled($isLocalAdmin)
                ->dehydrated()
                ->required(),
            Forms\Components\TextInput::make('terminal_name')
                ->label('Terminal')
                ->required()
                ->maxLength(255),
            Forms\Components\TextInput::make('gate_code')
                ->label('Kode Gate / Shelter')
                ->required()
                ->maxLength(255),
            Forms\Components\TextInput::make('zone_description')
                ->label('Deskripsi Zona')
                ->maxLength(255),
            Forms\Components\Toggle::make('is_active')
                ->label('Aktif')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('airport.code')->label('Bandara')->badge()->sortable(),
                Tables\Columns\TextColumn::make('terminal_name')->label('Terminal')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('gate_code')->label('Gate / Shelter')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('zone_description')->label('Zona'),
                Tables\Columns\IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListAirportGates::route('/'),
            'create' => Pages\CreateAirportGate::route('/create'),
            'edit' => Pages\EditAirportGate::route('/{record}/edit'),
        ];
    }
}
