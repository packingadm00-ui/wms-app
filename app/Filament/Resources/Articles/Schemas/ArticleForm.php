<?php

namespace App\Filament\Resources\Articles\Schemas;

use App\Models\ArticleName;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ArticleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('article_no')
                    ->label('Article No')
                    ->required()
                    ->maxLength(50)
                    ->unique(ignoreRecord: true),

                Select::make('article_name_id')
                    ->label('Article Name')
                    ->relationship(
                        name: 'articleName',
                        titleAttribute: 'article_name'
                    )
                    ->searchable()
                    ->preload()
                    ->required(),

                Select::make('brand_id')
                    ->label('Brand')
                    ->relationship(
                        name: 'brand',
                        titleAttribute: 'brand_name'
                    )
                    ->searchable()
                    ->preload()
                    ->required(),

                Select::make('gender')
                    ->label('Gender')
                    ->options([
                        'Men' => 'Men',
                        'Women' => 'Women',
                        'Kids' => 'Kids',
                    ])
                    ->required(),

                TextInput::make('fob')
                    ->label('FOB / Pair')
                    ->numeric()
                    ->default(0)
                    ->prefix('Rp')
                    ->minValue(0),

                TextInput::make('hpp')
                    ->label('HPP / Pair')
                    ->numeric()
                    ->default(0)
                    ->prefix('Rp')
                    ->minValue(0)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (
                        Get $get,
                        Set $set
                    ): void {
                        $hpp = (float) ($get('hpp') ?? 0);
                        $ppn = (float) ($get('ppn_percentage') ?? 0);

                        $set(
                            'inc_ppn',
                            round($hpp * (1 + ($ppn / 100)), 2)
                        );
                    }),

                TextInput::make('ppn_percentage')
                    ->label('PPN (%)')
                    ->numeric()
                    ->default(0)
                    ->suffix('%')
                    ->minValue(0)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (
                        Get $get,
                        Set $set
                    ): void {
                        $hpp = (float) ($get('hpp') ?? 0);
                        $ppn = (float) ($get('ppn_percentage') ?? 0);

                        $set(
                            'inc_ppn',
                            round($hpp * (1 + ($ppn / 100)), 2)
                        );
                    }),

                TextInput::make('inc_ppn')
                    ->label('INC PPN / Pair')
                    ->numeric()
                    ->prefix('Rp')
                    ->readOnly()
                    ->dehydrated(),

                Select::make('first_registration_month')
                    ->label('First Registration Month')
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
                    ])
                    ->required(),

                TextInput::make('first_registration_year')
                    ->label('First Registration Year')
                    ->numeric()
                    ->integer()
                    ->minValue(2000)
                    ->maxValue(2100)
                    ->required(),

                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
            ]);
    }
}
