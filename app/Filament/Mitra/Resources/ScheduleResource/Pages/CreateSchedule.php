<?php

namespace App\Filament\Mitra\Resources\ScheduleResource\Pages;

use App\Filament\Mitra\Resources\ScheduleResource;
use App\Models\BusRoute;
use Filament\Resources\Pages\CreateRecord;

class CreateSchedule extends CreateRecord
{
    protected static string $resource = ScheduleResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['bus_operator_id'] = auth()->user()?->bus_operator_id;
        $data['airport_id'] = BusRoute::query()->where('id', $data['route_id'])->value('airport_id');
        $data['available_quota'] = $data['total_quota'];

        return $data;
    }
}
