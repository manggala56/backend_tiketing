<?php

namespace App\Filament\Admin\Resources\UserResource\Pages;

use App\Filament\Admin\Resources\UserResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Facades\Hash;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $rawPin = $this->data['pin'] ?? null;
        if (filled($rawPin)) {
            $data['pin_hash'] = Hash::make($rawPin);
        }

        return $data;
    }
}
