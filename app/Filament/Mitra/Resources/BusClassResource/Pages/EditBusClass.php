<?php

namespace App\Filament\Mitra\Resources\BusClassResource\Pages;

use App\Filament\Mitra\Resources\BusClassResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBusClass extends EditRecord
{
    protected static string $resource = BusClassResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
