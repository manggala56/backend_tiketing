<?php

namespace App\Filament\Admin\Resources\AirportGateResource\Pages;

use App\Filament\Admin\Resources\AirportGateResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditAirportGate extends EditRecord
{
    protected static string $resource = AirportGateResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
