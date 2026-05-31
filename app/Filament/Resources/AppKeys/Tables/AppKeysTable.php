<?php

namespace App\Filament\Resources\AppKeys\Tables;

use App\Models\AppKey;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AppKeysTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('studioApp.name')
                    ->label('Studio App')
                    ->searchable()
                    ->sortable(),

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
                    ->label('Expires')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Never'),

                TextColumn::make('revoked_at')
                    ->label('Revoked')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Active')
                    ->color(fn (AppKey $record): string => $record->isRevoked() ? 'danger' : 'success'),

                TextColumn::make('last_used_at')
                    ->label('Last Used')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('Never'),
            ])
            ->filters([
                SelectFilter::make('studio_app_id')
                    ->label('Studio App')
                    ->relationship('studioApp', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                ViewAction::make(),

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
                            ->title('App key revoked successfully')
                            ->success()
                            ->send();
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort('created_at', 'desc');
    }
}
