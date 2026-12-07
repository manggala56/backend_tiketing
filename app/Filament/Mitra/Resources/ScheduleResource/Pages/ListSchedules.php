<?php

namespace App\Filament\Mitra\Resources\ScheduleResource\Pages;

use App\Filament\Mitra\Resources\ScheduleResource;
use Filament\Actions;
use Filament\Resources\Components\Tab;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Builder;

class ListSchedules extends ListRecords
{
    protected static string $resource = ScheduleResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }

    public function getTabs(): array
    {
        return [
            'today' => Tab::make('Hari Ini')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereDate('departure_time', today())),
            'upcoming' => Tab::make('Mendatang')
                ->modifyQueryUsing(fn (Builder $query) => $query
                    ->where('status', 'scheduled')
                    ->where('departure_time', '>=', now())),
            'all' => Tab::make('Semua'),
        ];
    }
}
