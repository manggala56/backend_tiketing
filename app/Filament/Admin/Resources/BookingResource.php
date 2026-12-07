<?php

namespace App\Filament\Admin\Resources;

use App\Filament\Admin\Resources\BookingResource\Pages;
use App\Models\Booking;
use App\Models\User;
use Filament\Forms;
use Filament\Infolists;
use Filament\Infolists\Infolist;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class BookingResource extends Resource
{
    protected static ?string $model = Booking::class;

    protected static ?string $navigationIcon = 'heroicon-o-ticket';

    protected static ?string $navigationGroup = 'Operasional Kiosk';

    protected static ?string $navigationLabel = 'Transaksi Tiket';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()
            ->whereIn('status', [Booking::STATUS_PAID, Booking::STATUS_PRINTED])
            ->whereDate('created_at', today())
            ->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'primary';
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
        $query = parent::getEloquentQuery()->with(['airport', 'busOperator', 'schedule.route', 'kiosk']);
        $user = auth()->user();

        if ($user instanceof User && $user->isLocalAdmin()) {
            $query->where('airport_id', $user->airport_id);
        }

        return $query;
    }

    public static function infolist(Infolist $infolist): Infolist
    {
        return $infolist->schema([
            Infolists\Components\Section::make('Detail Booking')->columns(3)->schema([
                Infolists\Components\TextEntry::make('booking_code')->label('Kode Booking'),
                Infolists\Components\TextEntry::make('status')->label('Status')->badge(),
                Infolists\Components\TextEntry::make('kiosk.device_code')->label('Kiosk'),
                Infolists\Components\TextEntry::make('customer_name')->label('Penumpang'),
                Infolists\Components\TextEntry::make('customer_phone')->label('WhatsApp'),
                Infolists\Components\TextEntry::make('pax_count')->label('Jumlah Pax'),
                Infolists\Components\TextEntry::make('busOperator.name')->label('PO Bus'),
                Infolists\Components\TextEntry::make('schedule.route.destination_name')->label('Tujuan'),
                Infolists\Components\TextEntry::make('schedule.departure_time')->label('Keberangkatan')->dateTime('d M Y H:i'),
            ]),
            Infolists\Components\Section::make('Pembayaran')->columns(3)->schema([
                Infolists\Components\TextEntry::make('payment_method')->label('Metode')->badge(),
                Infolists\Components\TextEntry::make('payment_ref')->label('Ref Pembayaran')->placeholder('-'),
                Infolists\Components\TextEntry::make('total_amount')->label('Total')->money('IDR'),
                Infolists\Components\TextEntry::make('platform_fee')->label('Platform Fee')->money('IDR'),
                Infolists\Components\TextEntry::make('net_po_amount')->label('Net PO')->money('IDR'),
                Infolists\Components\TextEntry::make('paid_at')->label('Dibayar')->dateTime('d M Y H:i:s')->placeholder('-'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        $user = auth()->user();
        $isSuperAdmin = $user instanceof User && $user->isSuperAdmin();

        return $table
            ->poll('30s')
            ->defaultSort('created_at', 'desc')
            ->columns([
                Tables\Columns\TextColumn::make('booking_code')->label('Kode')->searchable()->sortable()->weight('bold'),
                Tables\Columns\TextColumn::make('airport.code')->label('Bandara')->badge()->sortable(),
                Tables\Columns\TextColumn::make('busOperator.code')->label('PO')->badge()->color('info')->sortable(),
                Tables\Columns\TextColumn::make('customer_name')->label('Penumpang')->searchable(),
                Tables\Columns\TextColumn::make('pax_count')->label('Pax')->alignCenter()->visibleFrom('md'),
                Tables\Columns\TextColumn::make('total_amount')->label('Total')->money('IDR')->sortable(),
                Tables\Columns\TextColumn::make('payment_method')->label('Metode')->badge()->visibleFrom('md'),
                Tables\Columns\TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        Booking::STATUS_PAID, Booking::STATUS_PRINTED => 'success',
                        Booking::STATUS_LOCKED => 'warning',
                        Booking::STATUS_CANCELLED, Booking::STATUS_EXPIRED => 'danger',
                        default => 'gray',
                    }),
                Tables\Columns\TextColumn::make('created_at')->label('Waktu')->dateTime('d M H:i')->sortable()->visibleFrom('md'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('airport_id')
                    ->label('Bandara')
                    ->relationship('airport', 'name')
                    ->visible($isSuperAdmin),
                Tables\Filters\SelectFilter::make('bus_operator_id')
                    ->label('Mitra PO')
                    ->relationship('busOperator', 'name'),
                Tables\Filters\SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        Booking::STATUS_LOCKED => 'Locked',
                        Booking::STATUS_PAID => 'Paid',
                        Booking::STATUS_PRINTED => 'Printed',
                        Booking::STATUS_CANCELLED => 'Cancelled',
                        Booking::STATUS_EXPIRED => 'Expired',
                    ]),
                Tables\Filters\Filter::make('created_at')
                    ->form([
                        Forms\Components\DatePicker::make('from')->label('Dari Tanggal'),
                        Forms\Components\DatePicker::make('until')->label('Sampai Tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->actions([
                Tables\Actions\ViewAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListBookings::route('/'),
            'view' => Pages\ViewBooking::route('/{record}'),
        ];
    }
}
