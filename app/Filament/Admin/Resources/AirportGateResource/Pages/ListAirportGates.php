<?php

namespace App\Filament\Admin\Resources\AirportGateResource\Pages;

use App\Filament\Admin\Resources\AirportGateResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListAirportGates extends ListRecords
{
    protected static string $resource = AirportGateResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
