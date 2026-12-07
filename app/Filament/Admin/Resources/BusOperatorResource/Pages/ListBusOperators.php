<?php

namespace App\Filament\Admin\Resources\BusOperatorResource\Pages;

use App\Filament\Admin\Resources\BusOperatorResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListBusOperators extends ListRecords
{
    protected static string $resource = BusOperatorResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
