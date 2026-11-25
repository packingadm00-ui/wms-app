<?php

namespace App\Filament\Resources\Vehicles\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class VehiclesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('vehicle_code')
                    ->label('Vehicle Code')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('plate_number')
                    ->label('Plate Number')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('vehicle_type')
                    ->label('Vehicle Type')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('ownership_type')
                    ->label('Ownership')
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string => ucfirst($state)
                    )
                    ->color(
                        fn (string $state): string => $state === 'company'
                            ? 'info'
                            : 'warning'
                    )
                    ->sortable(),

                TextColumn::make('vendor_name')
                    ->label('Vendor Name')
                    ->searchable()
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('capacity')
                    ->label('Capacity')
                    ->numeric(decimalPlaces: 2)
                    ->placeholder('-'),

                TextColumn::make('capacity_unit')
                    ->label('Unit')
                    ->placeholder('-'),

                TextColumn::make('is_active')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(
                        fn (bool $state): string => $state
                            ? 'Active'
                            : 'Inactive'
                    )
                    ->color(
                        fn (bool $state): string => $state
                            ? 'success'
                            : 'gray'
                    )
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('ownership_type')
                    ->label('Ownership')
                    ->options([
                        'company' => 'Company',
                        'vendor' => 'Vendor',
                    ]),

                TernaryFilter::make('is_active')
                    ->label('Status')
                    ->trueLabel('Active')
                    ->falseLabel('Inactive')
                    ->placeholder('All Statuses'),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
