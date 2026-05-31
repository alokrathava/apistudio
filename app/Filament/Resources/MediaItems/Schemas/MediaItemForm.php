<?php

namespace App\Filament\Resources\MediaItems\Schemas;

use App\Enums\MediaVisibility;
use App\Models\MediaCollection;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MediaItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('File')
                ->columns(2)
                ->schema([
                    Select::make('studio_app_id')
                        ->label('API App')
                        ->relationship('studioApp', 'name')
                        ->searchable()
                        ->preload()
                        ->required()
                        ->live(),

                    Select::make('media_collection_id')
                        ->label('Collection')
                        ->options(fn ($get): array => MediaCollection::where('studio_app_id', $get('studio_app_id'))
                            ->pluck('name', 'id')
                            ->toArray())
                        ->nullable()
                        ->searchable()
                        ->helperText('Optional. Group this file under a Media Collection, e.g. Consent PDFs, Avatars.'),

                    FileUpload::make('file_name')
                        ->label('File')
                        ->disk('public')
                        ->directory(fn ($get): string => 'media/'.($get('studio_app_id') ?? 'unknown').'/uncategorized')
                        ->maxSize(10240)
                        ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp', 'image/gif', 'application/pdf', 'text/plain'])
                        ->columnSpanFull()
                        ->storeFileNamesIn('original_name'),
                ]),

            Section::make('Metadata')
                ->columns(2)
                ->schema([
                    TextInput::make('title')
                        ->nullable()
                        ->maxLength(255),

                    TextInput::make('alt_text')
                        ->label('Alt Text')
                        ->nullable()
                        ->maxLength(255),

                    Select::make('visibility')
                        ->options(collect(MediaVisibility::cases())->mapWithKeys(fn ($case) => [$case->value => $case->getLabel()]))
                        ->default(MediaVisibility::Private->value)
                        ->required()
                        ->helperText('Public: served without auth. Private: requires active membership. Internal: server-only, never served. Archived: not publicly accessible.'),

                    Textarea::make('description')
                        ->nullable()
                        ->columnSpanFull(),

                    Textarea::make('metadata')
                        ->nullable()
                        ->columnSpanFull()
                        ->helperText('Optional JSON metadata'),
                ]),
        ]);
    }
}
