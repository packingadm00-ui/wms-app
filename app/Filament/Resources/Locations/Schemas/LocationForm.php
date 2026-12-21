<?php

namespace App\Filament\Resources\Locations\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class LocationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Location Information')
                    ->schema([
                        TextInput::make('location_code')
                            ->label('Location Code')
                            ->placeholder('Example: WH001')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),

                        TextInput::make('location_name')
                            ->label('Location Name')
                            ->placeholder('Example: Finished Goods Warehouse')
                            ->required()
                            ->maxLength(150),

                        Select::make('location_type')
                            ->label('Location Type')
                            ->options([
                                'warehouse' => 'Warehouse',
                                'production' => 'Production',
                                'staging' => 'Staging',
                                'return' => 'Return',
                                'repair' => 'Repair',
                                'other' => 'Other'
                            ])
                            ->required()
                            ->searchable(),

                        Textarea::make('description')
                            ->label('Description')
                            ->placeholder('Warehouse Location Description')
                            ->rows(3)
                            ->columnSpanFull(),
                    ])
                    ->columns(2),

                Section::make('Status')
                    ->schema([
                        Toggle::make('is_active')
                            ->label('Active')
                            ->default(true),
                    ]),
            ]);
    }
}
