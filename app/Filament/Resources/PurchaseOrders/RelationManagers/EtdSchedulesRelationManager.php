<?php

namespace App\Filament\Resources\PurchaseOrders\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class EtdSchedulesRelationManager extends RelationManager
{
    protected static string $relationship = 'etdSchedules';

    protected static ?string $title = 'ETD Schedule Detail';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('slot_name')
            ->columns([
                TextColumn::make('article.article_no')
                    ->label('Article No')
                    ->searchable(),

                TextColumn::make('articleColour.colour_name')
                    ->label('Colour')
                    ->searchable(),

                TextColumn::make('slot_name')
                    ->label('Schedule')
                    ->sortable(),

                TextColumn::make('etd_date')
                    ->label('ETD Date')
                    ->date()
                    ->sortable(),

                TextColumn::make('quantity')
                    ->label('Scheduled Quantity')
                    ->numeric()
                    ->suffix(' pairs'),

                TextColumn::make('details_count')
                    ->label('Size Details')
                    ->counts('details'),
            ])
            ->defaultSort('etd_date')
            ->headerActions([])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
