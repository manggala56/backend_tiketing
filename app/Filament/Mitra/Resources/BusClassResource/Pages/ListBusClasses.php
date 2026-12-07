<?php

namespace App\Filament\Mitra\Resources\BusClassResource\Pages;

use App\Filament\Mitra\Resources\BusClassResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListBusClasses extends ListRecords
{
    protected static string $resource = BusClassResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
