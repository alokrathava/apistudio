<?php

namespace App\Filament\Resources\AppKeys\Pages;

use App\Filament\Resources\AppKeys\AppKeyResource;
use App\Models\AppKey;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewAppKey extends ViewRecord
{
    protected static string $resource = AppKeyResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('revoke')
                ->label('Revoke Key')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Revoke App Key')
                ->modalDescription('This will permanently revoke the key. This action cannot be undone.')
                ->visible(fn (): bool => ! $this->getRecord()->isRevoked())
                ->action(function (): void {
                    /** @var AppKey $record */
                    $record = $this->getRecord();
                    $record->revoke();
                    Notification::make()
                        ->title('App key revoked successfully')
                        ->success()
                        ->send();
                    $this->refreshFormData(['revoked_at']);
                }),

            DeleteAction::make(),
        ];
    }
}
