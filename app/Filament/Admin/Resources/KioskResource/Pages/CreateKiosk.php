<?php

namespace App\Filament\Admin\Resources\KioskResource\Pages;

use App\Filament\Admin\Resources\KioskResource;
use App\Models\Kiosk;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateKiosk extends CreateRecord
{
    protected static string $resource = KioskResource::class;

    private string $plainToken = '';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $generated = Kiosk::generateToken();
        $this->plainToken = $generated['plain'];

        $data['api_token_hash'] = $generated['hash'];
        $data['display_config'] = array_merge(Kiosk::defaultDisplayConfig(), $data['display_config'] ?? []);
        $data['config_updated_at'] = now();

        return $data;
    }

    protected function afterCreate(): void
    {
        Notification::make()
            ->title("API Token Kiosk ({$this->record->device_code})")
            ->body("Simpan token ini sekarang (hanya tampil sekali): {$this->plainToken}")
            ->success()
            ->persistent()
            ->send();
    }
}
