<?php

namespace App\Filament\Resources\Locations\Tables;

use Carbon\Traits\TogglableDetection;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\FIlters\TernaryFilter;
use Filament\Tables\Table;

class LocationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('location_code')
                    ->label('Location Code')
                    ->searchable()
                    ->sortable(),
                
                TextColumn::make('location_name')
                    ->label('Loation Name')
                    ->searchable()
                    ->sortable(),
                
                TextColumn::make('location_type')
                    ->label('Location Type')
                    ->badge()
                    ->formatStateUsing(
                        fn (string $state): string => match($state) {
                            'warehouse' => 'Warehouse',
                            'production' => 'Production',
                            'staging' => 'staging',
                            'return' => 'Return',
                            'repair' => 'Repair',
                            'other' => 'Other',
                            default => ucfirst($state),
                        }
                    )
                    ->color(
                        fn (string $state): string => match ($state) {
                            'warehouse' => 'info',
                            'production' => 'success',
                            'staging' => 'warning',
                            'return' => 'danger',
                            'repair' => 'gray',
                            default => 'secondary',
                        }
                    )
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Descriptiom')
                    ->limit(40)
                    ->placeholder('-')
                    ->toggleable(),
                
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
                SelectFilter::make('location_type')
                    ->label('Location Type')
                    ->options([
                        'warehouse' => 'Warehouse',
                        'production' => 'Production',
                        'staging' => 'staging',
                        'return' => 'Return',
                        'repair' => 'Repair',
                        'other' => 'Other',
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
