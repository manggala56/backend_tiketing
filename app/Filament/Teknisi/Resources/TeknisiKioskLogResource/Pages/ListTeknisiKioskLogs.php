<?php

namespace App\Filament\Teknisi\Resources\TeknisiKioskLogResource\Pages;

use App\Filament\Teknisi\Resources\TeknisiKioskLogResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListTeknisiKioskLogs extends ListRecords
{
    protected static string $resource = TeknisiKioskLogResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()];
    }
}
