<?php

namespace App\Filament\Resources\ArticleColours\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ArticleColoursTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('articleName.article_name')
                    ->label('Article Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('colour_name')
                    ->label('Colour Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('colour_code')
                    ->label('Colour Code')
                    ->searchable()
                    ->sortable(),

                IconColumn::make('is_active')
                    ->label('Active')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('article_name_id')
                    ->label('Article Name')
                    ->relationship('articleName', 'article_name'),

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
