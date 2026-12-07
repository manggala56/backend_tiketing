<?php

namespace App\Filament\Teknisi\Resources\TeknisiKioskLogResource\Pages;

use App\Filament\Teknisi\Resources\TeknisiKioskLogResource;
use App\Models\Kiosk;
use Filament\Resources\Pages\CreateRecord;

class CreateTeknisiKioskLog extends CreateRecord
{
    protected static string $resource = TeknisiKioskLogResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['user_id'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->record->action_type === 'refill_paper') {
            Kiosk::query()
                ->where('id', $this->record->kiosk_id)
                ->update([
                    'paper_remaining_pct' => 100.00,
                    'printer_status' => 'ok',
                ]);
        }
    }
}
