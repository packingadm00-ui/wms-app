<?php

namespace App\Filament\Resources\Articles\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;;
use Filament\Tables\Table;
use Symfony\Component\Finder\Iterator\SortableIterator;

class ArticlesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('article_no')
                    ->label('Article No')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('articleName.article_name')
                    ->label('Article Name')
                    ->searchable()
                    ->sortable(),
                
                TextColumn::make('brand.brand_name')
                    ->label('Brand')
                    ->searchable()
                    ->sortable(),
                
                TextColumn::make('gender')
                    ->label('Gender')
                    ->badge()
                    ->sortable(),

                TextColumn::make('FOB')
                    ->label('FOB')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),
                
                TextColumn::make('HPP')
                    ->label('HPP')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),

                TextColumn::make('INC PPN')
                    ->label('INC PPN')
                    ->numeric(decimalPlaces: 2)
                    ->sortable(),    
                
                TextColumn::make('first_registration_month')
                    ->label('Registration Month')
                    ->sortable(),

                TextColumn::make('first_registration_year')
                    ->label('Registration year')
                    ->sortable(),
                
                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('gender')
                    ->options([
                        'Men' => 'Men',
                        'Women' => 'Women',
                        'Kids' => 'Kids'
                    ]),
                SelectFilter::make('fisrt_registration_month')
                    ->label('Registration MOnth')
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
                TernaryFilter::make('is_active')
                    ->label('Active Status'),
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
