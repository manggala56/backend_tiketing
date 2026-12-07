<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\RouteResource\Pages;
use App\Models\BusRoute;
use App\Models\User;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class RouteResource extends Resource
{
    protected static ?string $model = BusRoute::class;

    protected static ?string $navigationIcon = 'heroicon-o-map';

    protected static ?string $navigationGroup = 'Infrastruktur';

    protected static ?string $navigationLabel = 'Rute Destinasi';

    protected static ?int $navigationSort = 3;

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
                ->label('Bandara Asal')
                ->relationship('airport', 'name')
                ->default(fn () => $isLocalAdmin ? $user->airport_id : null)
                ->disabled($isLocalAdmin)
                ->dehydrated()
                ->required(),
            Forms\Components\TextInput::make('destination_name')
                ->label('Nama Tujuan')
                ->required()
                ->maxLength(255),
            Forms\Components\TextInput::make('destination_area')
                ->label('Area / Kota')
                ->required()
                ->maxLength(255),
            Forms\Components\TextInput::make('estimated_minutes')
                ->label('Estimasi Waktu (Menit)')
                ->numeric()
                ->minValue(1)
                ->required(),
            Forms\Components\TextInput::make('latitude')
                ->label('Latitude Tujuan')
                ->numeric()
                ->step('any')
                ->placeholder('-6.912556'),
            Forms\Components\TextInput::make('longitude')
                ->label('Longitude Tujuan')
                ->numeric()
                ->step('any')
                ->placeholder('107.602389'),
            Forms\Components\Toggle::make('is_popular')
                ->label('Destinasi Populer')
                ->default(false),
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
                Tables\Columns\TextColumn::make('destination_name')->label('Tujuan')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('destination_area')->label('Area')->searchable(),
                Tables\Columns\TextColumn::make('estimated_minutes')->label('Estimasi')->suffix(' mnt')->sortable(),
                Tables\Columns\IconColumn::make('is_popular')->label('Populer')->boolean(),
                Tables\Columns\IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListRoutes::route('/'),
            'create' => Pages\CreateRoute::route('/create'),
            'edit' => Pages\EditRoute::route('/{record}/edit'),
        ];
    }
}
