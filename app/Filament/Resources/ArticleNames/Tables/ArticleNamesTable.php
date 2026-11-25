<?php

namespace App\Filament\Resources\ArticleNames\Tables;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ArticleNamesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('article_name')
                    ->label('Article Name')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('first_registration_month')
                    ->label('First Month')
                    ->sortable(),

                TextColumn::make('first_registration_year')
                    ->label('First Year')
                    ->sortable(),

                TextColumn::make('description')
                    ->label('Description')
                    ->limit(50)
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
                SelectFilter::make('first_registration_month')
                    ->label('First Month')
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

                SelectFilter::make('first_registration_year')
                    ->label('First Year')
                    ->options(fn (): array => \App\Models\ArticleName::query()
                        ->whereNotNull('first_registration_year')
                        ->distinct()
                        ->orderBy('first_registration_year', 'desc')
                        ->pluck('first_registration_year', 'first_registration_year')
                        ->all()),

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
