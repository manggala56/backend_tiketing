<?php

namespace App\Filament\Mitra\Resources;

use App\Filament\Mitra\Resources\BusClassResource\Pages;
use App\Models\BusClass;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class BusClassResource extends Resource
{
    protected static ?string $model = BusClass::class;

    protected static ?string $navigationIcon = 'heroicon-o-sparkles';

    protected static ?string $navigationGroup = 'Armada & Jadwal';

    protected static ?string $navigationLabel = 'Kelas Armada';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('bus_operator_id', auth()->user()?->bus_operator_id ?? 0);
    }

    public static function form(Form $form): Form
    {
        return $form->schema([
            Forms\Components\TextInput::make('name')
                ->label('Nama Kelas')
                ->placeholder('Eksekutif / Royal Class / Shuttle')
                ->required()
                ->maxLength(255),
            Forms\Components\Select::make('seat_layout')
                ->label('Tata Letak Kursi')
                ->options([
                    '2-1' => '2-1 (Royal / VIP)',
                    '2-2' => '2-2 (Eksekutif / Reguler)',
                    '1-1' => '1-1 (Shuttle / Van)',
                ])
                ->default('2-2')
                ->required(),
            Forms\Components\TextInput::make('standard_capacity')
                ->label('Kapasitas Standar')
                ->numeric()
                ->minValue(1)
                ->default(40)
                ->required(),
            Forms\Components\TextInput::make('extra_baggage_fee')
                ->label('Tarif Bagasi Ekstra (>20kg)')
                ->numeric()
                ->minValue(0)
                ->prefix('Rp')
                ->default(0)
                ->required(),
            Forms\Components\Toggle::make('is_active')
                ->label('Aktif')
                ->default(true),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('name')->label('Nama Kelas')->searchable()->sortable(),
                Tables\Columns\TextColumn::make('seat_layout')->label('Layout')->badge(),
                Tables\Columns\TextColumn::make('standard_capacity')->label('Kapasitas')->suffix(' kursi'),
                Tables\Columns\TextColumn::make('extra_baggage_fee')->label('Bagasi Ekstra')->money('IDR'),
                Tables\Columns\IconColumn::make('is_active')->label('Aktif')->boolean(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBusClasses::route('/'),
            'create' => Pages\CreateBusClass::route('/create'),
            'edit' => Pages\EditBusClass::route('/{record}/edit'),
        ];
    }
}
