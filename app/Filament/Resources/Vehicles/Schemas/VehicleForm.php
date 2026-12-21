<?php

namespace App\Filament\Resources\Vehicles\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class VehicleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Vehicle Information')
                    ->schema([
                        TextInput::make('vehicle_code')
                            ->label('Vehicle Code')
                            ->placeholder('Example: VH001')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),

                        TextInput::make('plate_number')
                            ->label('Plate Number')
                            ->placeholder('Example: B 1234 ABC')
                            ->required()
                            ->maxLength(20)
                            ->unique(ignoreRecord: true),

                        Select::make('vehicle_type')
                            ->label('Vehicle Type')
                            ->options([
                                'Truck' => 'Truck',
                                'Pickup' => 'Pickup',
                                'Box Truck' => 'Box Truck',
                                'Van' => 'Van',
                                'Container' => 'Container',
                                'Other' => 'Other',
                            ])
                            ->searchable()
                            ->required(),

                        Select::make('ownership_type')
                            ->label('Ownership Type')
                            ->options([
                                'company' => 'Company',
                                'vendor' => 'Vendor',
                            ])
                            ->required()
                            ->live()
                            ->afterStateUpdated(function (Set $set, $state): void {
                                if ($state === 'company') {
                                    $set('vendor_name', null);
                                }
                            }),

                        TextInput::make('vendor_name')
                            ->label('Vendor Name')
                            ->placeholder('Nama perusahaan ekspedisi')
                            ->maxLength(150)
                            ->visible(fn (Get $get): bool => $get('ownership_type') === 'vendor')
                            ->required(fn (Get $get): bool => $get('ownership_type') === 'vendor'),
                    ])
                    ->columns(2),

                Section::make('Vehicle Capacity')
                    ->schema([
                        TextInput::make('capacity')
                            ->label('Capacity')
                            ->numeric()
                            ->minValue(0)
                            ->placeholder('Example: 5000'),

                        Select::make('capacity_unit')
                            ->label('Capacity Unit')
                            ->options([
                                'Kg' => 'Kg',
                                'Carton' => 'Carton',
                                'Pallet' => 'Pallet',
                                'Other' => 'Other',
                            ])
                            ->searchable(),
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
