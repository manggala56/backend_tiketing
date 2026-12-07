<?php

namespace App\Filament\Mitra\Widgets;

use App\Models\Schedule;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class UpcomingDeparturesWidget extends BaseWidget
{
    protected static ?string $heading = 'Keberangkatan Terdekat Hari Ini';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $operatorId = auth()->user()?->bus_operator_id ?? 0;

        return $table
            ->query(
                Schedule::query()
                    ->with(['airport', 'route', 'busClass', 'airportGate'])
                    ->where('bus_operator_id', $operatorId)
                    ->where('status', 'scheduled')
                    ->where('departure_time', '>=', now())
                    ->whereDate('departure_time', today())
                    ->orderBy('departure_time')
                    ->limit(6)
            )
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('airport.code')->label('Bandara')->badge(),
                Tables\Columns\TextColumn::make('route.destination_name')->label('Tujuan')->weight('bold'),
                Tables\Columns\TextColumn::make('busClass.name')->label('Kelas')->badge()->color('info'),
                Tables\Columns\TextColumn::make('airportGate.gate_code')->label('Gate')->visibleFrom('md'),
                Tables\Columns\TextColumn::make('departure_time')->label('Jam Berangkat')->dateTime('H:i'),
                Tables\Columns\TextColumn::make('occupancy')
                    ->label('Okupansi Kiosk')
                    ->state(function (Schedule $record): string {
                        $sold = max(0, $record->total_quota - $record->available_quota);

                        return "{$sold} / {$record->total_quota} terisi";
                    })
                    ->badge()
                    ->color(fn (Schedule $record): string => $record->available_quota <= 2 ? 'warning' : 'success'),
            ]);
    }
}
