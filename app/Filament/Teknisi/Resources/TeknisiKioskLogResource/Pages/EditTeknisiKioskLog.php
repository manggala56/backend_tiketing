<?php

namespace App\Filament\Teknisi\Resources\TeknisiKioskLogResource\Pages;

use App\Filament\Teknisi\Resources\TeknisiKioskLogResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditTeknisiKioskLog extends EditRecord
{
    protected static string $resource = TeknisiKioskLogResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
