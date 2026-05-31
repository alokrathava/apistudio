<?php

namespace App\Filament\Resources\AppKeys\Pages;

use App\Filament\Resources\AppKeys\AppKeyResource;
use App\Models\AppKey;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateAppKey extends CreateRecord
{
    protected static string $resource = AppKeyResource::class;

    private string $generatedRawKey = '';

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $keyData = AppKey::generateKey();
        $this->generatedRawKey = $keyData['rawKey'];
        $data['key_prefix'] = $keyData['prefix'];
        $data['key_hash'] = $keyData['hash'];

        return $data;
    }

    protected function afterCreate(): void
    {
        if ($this->generatedRawKey !== '') {
            Notification::make()
                ->title('App Key Generated — Copy Now')
                ->body("This key will **not** be shown again:\n\n`{$this->generatedRawKey}`")
                ->success()
                ->persistent()
                ->send();
        }
    }
}
