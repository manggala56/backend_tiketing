<?php

namespace App\Filament\Admin\Resources\KioskResource\Pages;

use App\Filament\Admin\Resources\KioskResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditKiosk extends EditRecord
{
    protected static string $resource = KioskResource::class;

    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data['config_updated_at'] = now();

        return $data;
    }

    protected function getHeaderActions(): array
    {
        return [Actions\DeleteAction::make()];
    }
}
