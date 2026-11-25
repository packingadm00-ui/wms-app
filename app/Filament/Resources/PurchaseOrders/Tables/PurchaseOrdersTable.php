<?php

namespace App\Filament\Resources\PurchaseOrders\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PurchaseOrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('po_number')
                    ->label('Customer PO Number')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),

                TextColumn::make('customer.customer_name')
                    ->label('Customer')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('order_month')
                    ->label('Order Month')
                    ->sortable(),

                TextColumn::make('order_year')
                    ->label('Order Year')
                    ->sortable(),

                TextColumn::make('po_date')
                    ->label('PO Date')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('etd')
                    ->label('ETD')
                    ->date('d M Y')
                    ->placeholder('-')
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Draft' => 'gray',
                        'Confirmed' => 'success',
                        'Closed' => 'info',
                        'Cancelled' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('details_count')
                    ->label('Total Lines')
                    ->counts('details')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'Draft' => 'Draft',
                        'Confirmed' => 'Confirmed',
                        'Closed' => 'Closed',
                        'Cancelled' => 'Cancelled',
                    ]),

                SelectFilter::make('order_month')
                    ->label('Order Month')
                    ->options([
                        'January' => 'January',
                        'February' => 'February',
                        'March' => 'March',
                        'April' => 'April',
                        'May' => 'May',
                        'June' => 'June',
                        'July' => 'July',
                        'August' => 'August',
                        'September' => 'September',
                        'October' => 'October',
                        'November' => 'November',
                        'December' => 'December',
                    ]),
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
