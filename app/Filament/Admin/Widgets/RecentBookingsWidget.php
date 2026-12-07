<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Admin\Resources\BookingResource;
use App\Models\Booking;
use App\Models\User;
use Filament\Tables;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class RecentBookingsWidget extends BaseWidget
{
    protected static ?string $heading = 'Transaksi Kiosk Terbaru';

    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $user = auth()->user();
        $airportId = ($user instanceof User && $user->isLocalAdmin()) ? $user->airport_id : null;

        return $table
            ->query(
                Booking::query()
                    ->with(['airport', 'busOperator', 'schedule.route'])
                    ->when($airportId !== null, fn ($q) => $q->where('airport_id', $airportId))
                    ->latest()
                    ->limit(6)
            )
            ->paginated(false)
            ->columns([
                Tables\Columns\TextColumn::make('booking_code')->label('Kode')->weight('bold'),
                Tables\Columns\TextColumn::make('airport.code')->label('Bandara')->badge(),
                Tables\Columns\TextColumn::make('busOperator.code')->label('PO')->badge()->color('info'),
                Tables\Columns\TextColumn::make('customer_name')->label('Penumpang'),
                Tables\Columns\TextColumn::make('schedule.route.destination_name')->label('Tujuan')->visibleFrom('md'),
                Tables\Columns\TextColumn::make('total_amount')->label('Total')->money('IDR'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Booking::STATUS_PAID, Booking::STATUS_PRINTED => 'success',
                        Booking::STATUS_LOCKED => 'warning',
                        Booking::STATUS_CANCELLED, Booking::STATUS_EXPIRED => 'danger',
                        default => 'gray',
                    }),
            ])
            ->actions([
                Tables\Actions\Action::make('view')
                    ->label('Detail')
                    ->icon('heroicon-o-eye')
                    ->url(fn (Booking $record): string => BookingResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
