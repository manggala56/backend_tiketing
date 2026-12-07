<?php

namespace App\Filament\Mitra\Resources;

use App\Filament\Mitra\Resources\ScheduleResource\Pages;
use App\Models\AirportGate;
use App\Models\BusClass;
use App\Models\BusRoute;
use App\Models\Schedule;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Forms\Get;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ScheduleResource extends Resource
{
    protected static ?string $model = Schedule::class;

    protected static ?string $navigationIcon = 'heroicon-o-calendar-days';

    protected static ?string $navigationGroup = 'Armada & Jadwal';

    protected static ?string $navigationLabel = 'Jadwal & Kuota Kiosk';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['airport', 'route', 'busClass', 'airportGate'])
            ->where('bus_operator_id', auth()->user()?->bus_operator_id ?? 0);
    }

    public static function form(Form $form): Form
    {
        $operatorId = auth()->user()?->bus_operator_id ?? 0;

        return $form->schema([
            Forms\Components\Select::make('route_id')
                ->label('Rute Destinasi')
                ->options(fn () => BusRoute::with('airport')
                    ->where('is_active', true)
                    ->get()
                    ->mapWithKeys(fn (BusRoute $r): array => [
                        $r->id => "[{$r->airport->code}] {$r->destination_name}",
                    ]))
                ->live()
                ->required(),
            Forms\Components\Select::make('airport_gate_id')
                ->label('Gate / Shelter Keberangkatan')
                ->options(function (Get $get): array {
                    $routeId = $get('route_id');
                    $airportId = $routeId ? BusRoute::query()->where('id', $routeId)->value('airport_id') : null;

                    return AirportGate::query()
                        ->when($airportId, fn ($q) => $q->where('airport_id', $airportId))
                        ->where('is_active', true)
                        ->get()
                        ->mapWithKeys(fn (AirportGate $g): array => [
                            $g->id => "{$g->terminal_name} — {$g->gate_code}",
                        ])
                        ->all();
                })
                ->required(),
            Forms\Components\Select::make('bus_class_id')
                ->label('Kelas Armada')
                ->options(fn () => BusClass::query()
                    ->where('bus_operator_id', $operatorId)
                    ->where('is_active', true)
                    ->pluck('name', 'id'))
                ->required(),
            Forms\Components\DateTimePicker::make('departure_time')
                ->label('Waktu Keberangkatan')
                ->seconds(false)
                ->required(),
            Forms\Components\TextInput::make('price')
                ->label('Harga Tiket (IDR)')
                ->numeric()
                ->minValue(1000)
                ->prefix('Rp')
                ->required(),
            Forms\Components\TextInput::make('total_quota')
                ->label('Alokasi Kuota Kiosk')
                ->numeric()
                ->minValue(1)
                ->required(),
            Forms\Components\TextInput::make('available_quota')
                ->label('Sisa Kuota Saat Ini')
                ->numeric()
                ->minValue(0)
                ->visibleOn('edit')
                ->required(),
            Forms\Components\Select::make('status')
                ->label('Status Jadwal')
                ->options([
                    'scheduled' => 'Scheduled',
                    'departed' => 'Departed',
                    'cancelled' => 'Cancelled',
                ])
                ->default('scheduled')
                ->required(),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('departure_time', 'asc')
            ->columns([
                Tables\Columns\TextColumn::make('airport.code')->label('Bandara')->badge(),
                Tables\Columns\TextColumn::make('route.destination_name')->label('Tujuan')->searchable(),
                Tables\Columns\TextColumn::make('busClass.name')->label('Kelas')->badge(),
                Tables\Columns\TextColumn::make('airportGate.gate_code')->label('Gate'),
                Tables\Columns\TextColumn::make('departure_time')->label('Berangkat')->dateTime('d M H:i')->sortable(),
                Tables\Columns\TextColumn::make('price')->label('Harga')->money('IDR')->sortable(),
                Tables\Columns\TextColumn::make('available_quota')
                    ->label('Sisa / Total')
                    ->formatStateUsing(fn (Schedule $record): string => "{$record->available_quota} / {$record->total_quota}"),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge(),
            ])
            ->actions([
                Tables\Actions\EditAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSchedules::route('/'),
            'create' => Pages\CreateSchedule::route('/create'),
            'edit' => Pages\EditSchedule::route('/{record}/edit'),
        ];
    }
}
