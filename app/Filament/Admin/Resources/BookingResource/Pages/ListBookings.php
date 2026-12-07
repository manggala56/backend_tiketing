<?php

namespace App\Filament\Admin\Resources\BookingResource\Pages;

use App\Filament\Admin\Resources\BookingResource;
use App\Models\Booking;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListBookings extends ListRecords
{
    protected static string $resource = BookingResource::class;

    public function getTabs(): array
    {
        return [
            'all' => Tab::make('Semua'),
            'paid' => Tab::make('Paid')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Booking::STATUS_PAID)),
            'printed' => Tab::make('Printed')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Booking::STATUS_PRINTED)),
            'locked' => Tab::make('Locked')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', Booking::STATUS_LOCKED)),
            'closed' => Tab::make('Cancelled / Expired')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('status', [
                    Booking::STATUS_CANCELLED,
                    Booking::STATUS_EXPIRED,
                ])),
        ];
    }
}
