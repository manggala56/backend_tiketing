<?php

namespace App\Filament\Mitra\Resources;

use App\Filament\Mitra\Resources\ManifestBookingResource\Pages;
use App\Models\Booking;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ManifestBookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static ?string $navigationIcon = 'heroicon-o-clipboard-document-list';

    protected static ?string $navigationGroup = 'Operasional Gate';

    protected static ?string $navigationLabel = 'Live Manifest Penumpang';

    protected static ?int $navigationSort = 1;

    public static function getNavigationBadge(): ?string
    {
        $pax = (int) static::getEloquentQuery()
            ->whereDate('created_at', today())
            ->sum('pax_count');

        return $pax > 0 ? $pax.' pax' : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'success';
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canEdit(Model $record): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->with(['schedule.route', 'schedule.busClass', 'schedule.airportGate', 'airport'])
            ->where('bus_operator_id', auth()->user()?->bus_operator_id ?? 0)
            ->whereIn('status', [Booking::STATUS_PAID, Booking::STATUS_PRINTED]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->poll('15s')
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('booking_code')->label('Kode Booking')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('customer_name')->label('Nama Penumpang')->searchable(),
                Tables\Columns\TextColumn::make('customer_phone')->label('Telepon / WA')->visibleFrom('md'),
                Tables\Columns\TextColumn::make('schedule.route.destination_name')->label('Tujuan'),
                Tables\Columns\TextColumn::make('schedule.departure_time')->label('Keberangkatan')->dateTime('d M H:i')->sortable(),
                Tables\Columns\TextColumn::make('schedule.airportGate.gate_code')->label('Gate')->visibleFrom('md'),
                Tables\Columns\TextColumn::make('pax_count')->label('Pax')->alignCenter(),
                Tables\Columns\TextColumn::make('extra_baggage_count')->label('Bagasi Ekstra')->alignCenter()->visibleFrom('md'),
                Tables\Columns\TextColumn::make('seat_preference')->label('Preferensi Kursi')->placeholder('-')->visibleFrom('md'),
                Tables\Columns\TextColumn::make('status')->label('Status')->badge()->color('success'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('schedule_id')
                    ->label('Jadwal Keberangkatan')
                    ->relationship(
                        'schedule',
                        'departure_time',
                        fn (Builder $query) => $query->where('bus_operator_id', auth()->user()?->bus_operator_id ?? 0)
                    ),
            ])
            ->headerActions([
                Tables\Actions\Action::make('export_csv')
                    ->label('Ekspor CSV Manifest')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->action(function () {
                        $rows = static::getEloquentQuery()->orderByDesc('created_at')->get();

                        return response()->streamDownload(function () use ($rows): void {
                            $handle = fopen('php://output', 'w');
                            fputcsv($handle, [
                                'Kode Booking',
                                'Nama Penumpang',
                                'No HP',
                                'Bandara',
                                'Tujuan',
                                'Keberangkatan',
                                'Gate',
                                'Pax',
                                'Bagasi Ekstra',
                                'Preferensi Kursi',
                                'Status',
                                'Total Bayar',
                            ]);

                            foreach ($rows as $booking) {
                                fputcsv($handle, [
                                    $booking->booking_code,
                                    $booking->customer_name,
                                    $booking->customer_phone,
                                    $booking->airport?->code ?? '',
                                    $booking->schedule?->route?->destination_name ?? '',
                                    $booking->schedule?->departure_time?->format('Y-m-d H:i') ?? '',
                                    $booking->schedule?->airportGate?->gate_code ?? '',
                                    $booking->pax_count,
                                    $booking->extra_baggage_count,
                                    $booking->seat_preference ?? '',
                                    $booking->status,
                                    $booking->total_amount,
                                ]);
                            }

                            fclose($handle);
                        }, 'manifest-kilatz-'.now()->format('Ymd-His').'.csv');
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListManifestBookings::route('/'),
        ];
    }
}
