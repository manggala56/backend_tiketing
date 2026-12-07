<?php

namespace App\Filament\Mitra\Resources\BusClassResource\Pages;

use App\Filament\Mitra\Resources\BusClassResource;
use Filament\Resources\Pages\CreateRecord;

class CreateBusClass extends CreateRecord
{
    protected static string $resource = BusClassResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['bus_operator_id'] = auth()->user()?->bus_operator_id;

        return $data;
    }
}
