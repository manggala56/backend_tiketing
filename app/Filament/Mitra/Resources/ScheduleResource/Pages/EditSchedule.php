<?php

namespace App\Filament\Mitra\Resources\ScheduleResource\Pages;

use App\Filament\Mitra\Resources\ScheduleResource;
use App\Models\BusRoute;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditSchedule extends EditRecord
{
    protected static string $resource = ScheduleResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['airport_id'] = BusRoute::query()->where('id', $data['route_id'])->value('airport_id');

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
