<?php

namespace App\Filament\Resources\AppHealthAlerts\Pages;

use App\Filament\Resources\AppHealthAlerts\AppHealthAlertResource;
use App\Models\AppHealthAlert;
use App\Models\User;
use Filament\Actions\Action;
use Filament\Resources\Pages\ViewRecord;

class ViewAppHealthAlert extends ViewRecord
{
    protected static string $resource = AppHealthAlertResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('acknowledge')
                ->label('Acknowledge')
                ->icon('heroicon-o-check-circle')
                ->color('warning')
                ->requiresConfirmation()
                ->visible(fn (): bool => $this->getRecord()->isOpen())
                ->authorize(fn (): bool => auth()->user()?->can('update:app_health_alert') ?? false)
                ->action(function (): void {
                    /** @var AppHealthAlert $alert */
                    $alert = $this->getRecord();
                    /** @var User $user */
                    $user = auth()->user();
                    $alert->acknowledge($user);
                    $this->refreshFormData(['status', 'acknowledged_at', 'acknowledged_by_user_id']);
                }),

            Action::make('resolve')
                ->label('Resolve')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => ! $this->getRecord()->isResolved())
                ->authorize(fn (): bool => auth()->user()?->can('update:app_health_alert') ?? false)
                ->action(function (): void {
                    /** @var AppHealthAlert $alert */
                    $alert = $this->getRecord();
                    /** @var User $user */
                    $user = auth()->user();
                    $alert->resolve($user);
                    $this->refreshFormData(['status', 'resolved_at', 'resolved_by_user_id']);
                }),
        ];
    }
}
