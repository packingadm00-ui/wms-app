<?php

namespace App\Filament\Resources\ArticleNames\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ArticleNameForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Article Name Information')
                    ->schema([
                        TextInput::make('article_name')
                            ->label('Article Name')
                            ->placeholder('Contoh: Running Shoes')
                            ->required()
                            ->maxLength(150)
                            ->unique(ignoreRecord: true),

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
                            ->required()
                            ->searchable(),

                        TextInput::make('first_registration_year')
                            ->label('First Registration Year')
                            ->numeric()
                            ->integer()
                            ->minValue(2000)
                            ->maxValue(2100)
                            ->required(),

                        Textarea::make('description')
                            ->label('Description')
                            ->placeholder('Product Description')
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
