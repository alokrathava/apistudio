<?php

namespace App\Filament\Resources\StudioApps\Pages;

use App\Filament\Resources\StudioApps\StudioAppResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewStudioApp extends ViewRecord
{
    protected static string $resource = StudioAppResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('workspace')
                ->label('Open Workspace')
                ->icon('heroicon-o-squares-2x2')
                ->color('primary')
                ->url(fn () => StudioAppResource::getUrl('workspace', ['record' => $this->record])),
            EditAction::make(),
        ];
    }
}
