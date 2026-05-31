<?php

namespace App\Filament\Resources\StudioApps\RelationManagers;

use App\Models\AppKey;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AppKeysRelationManager extends RelationManager
{
    protected static string $relationship = 'appKeys';

    public function form(Schema $schema): Schema
    {
        return $schema->components([]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('key_prefix')
                    ->label('Key Prefix')
                    ->copyable()
                    ->fontFamily('mono'),

                TextColumn::make('abilities')
                    ->badge()
                    ->separator(','),

                TextColumn::make('expires_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Never'),

                TextColumn::make('revoked_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Active')
                    ->color(fn (AppKey $record): string => $record->isRevoked() ? 'danger' : 'success'),

                TextColumn::make('last_used_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Never used'),
            ])
            ->filters([
                //
            ])
            ->headerActions([])
            ->recordActions([
                Action::make('revoke')
                    ->label('Revoke')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Revoke App Key')
                    ->modalDescription('This will permanently revoke the key. This action cannot be undone.')
                    ->visible(fn (AppKey $record): bool => ! $record->isRevoked())
                    ->action(function (AppKey $record): void {
                        $record->revoke();
                        Notification::make()
                            ->title('App key revoked')
                            ->success()
                            ->send();
                    }),

                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
