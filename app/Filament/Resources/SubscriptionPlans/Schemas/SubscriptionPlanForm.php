<?php

namespace App\Filament\Resources\SubscriptionPlans\Schemas;

use App\Enums\SubscriptionPlanStatus;
use Filament\Forms\Components\KeyValue;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class SubscriptionPlanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, callable $set): void {
                                if ($operation === 'create' && $state) {
                                    $set('key', Str::slug($state));
                                }
                            }),

                        TextInput::make('key')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->alphaDash(),

                        Select::make('status')
                            ->options(SubscriptionPlanStatus::class)
                            ->required()
                            ->default(SubscriptionPlanStatus::Active->value),

                        Select::make('billing_interval')
                            ->options([
                                'monthly' => 'Monthly',
                                'yearly' => 'Yearly',
                                'one_time' => 'One-time',
                                'custom' => 'Custom',
                            ])
                            ->nullable(),

                        TextInput::make('price_cents')
                            ->label('Price (cents)')
                            ->numeric()
                            ->minValue(0)
                            ->default(0)
                            ->required()
                            ->helperText('Plan records are structural only. Real billing is not implemented yet.'),

                        TextInput::make('currency')
                            ->maxLength(3)
                            ->default('CAD')
                            ->required(),

                        TextInput::make('sort_order')
                            ->numeric()
                            ->minValue(0)
                            ->default(0),

                        Toggle::make('is_public')
                            ->default(false),

                        Textarea::make('description')
                            ->nullable()
                            ->columnSpanFull(),
                    ]),

                Section::make('Plan Configuration')
                    ->columns(2)
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        KeyValue::make('limits')
                            ->nullable()
                            ->columnSpanFull(),

                        KeyValue::make('features')
                            ->nullable()
                            ->columnSpanFull(),
                    ]),

                Section::make('Metadata')
                    ->collapsible()
                    ->collapsed()
                    ->schema([
                        KeyValue::make('metadata')
                            ->nullable()
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
