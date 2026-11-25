<?php

namespace App\Filament\Resources\ArticleColours\Schemas;

use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use App\Services\ColourCodeGenerator;

class ArticleColourForm
{
    /**
     * Dictionary singkatan warna dan istilah warna.
     */
        protected static array $colourDictionary = [
        'BLACK' => 'BLK',
        'WHITE' => 'WHT',
        'RICH' => 'RIH',
        'GOLD' => 'GLD',
        'SILVER' => 'SLV',
        'GREY' => 'GRY',
        'GRAY' => 'GRY',
        'NAVY' => 'NVY',
        'BLUE' => 'BLU',
        'RED' => 'RED',
        'GREEN' => 'GRN',
        'YELLOW' => 'YLW',
        'ORANGE' => 'ORG',
        'PINK' => 'PNK',
        'PURPLE' => 'PUR',
        'BROWN' => 'BRN',
        'BEIGE' => 'BGE',
        'CREAM' => 'CRM',
        'RICH GOLD' => 'RIHGLD',
        'DARK' => 'DRK',
        'LIGHT' => 'LGT',
        'METALLIC' => 'MTL',
        'MATTE' => 'MTT',
        'GLOSSY' => 'GLS',
        'NEON' => 'NEN',
        'OLIVE' => 'OLV',
        'MAROON' => 'MRN',
        'CHARCOAL' => 'CHR',
        'CORAL' => 'CRL',
    ];

    public static function generateColourCode(?string $colourName): string
    {
        if (blank($colourName)) {
            return '';
        }

        $name = strtoupper(trim($colourName));

        $name = preg_replace('/\s*\/\s*/', ' / ', $name);
        $name = preg_replace('/\s+/', ' ', $name);

        $parts = explode(' / ', $name);

        $code = '';

        foreach ($parts as $part) {
            $part = trim($part);

            if (isset(self::$colourDictionary[$part])) {
                $code .= self::$colourDictionary[$part];
                continue;
            }

            $words = preg_split('/\s+/', $part);

            foreach ($words as $word) {
                if (isset(self::$colourDictionary[$word])) {
                    $code .= self::$colourDictionary[$word];
                } else {
                    $code .= substr(
                        preg_replace('/[^A-Z0-9]/', '', $word),
                        0,
                        3
                    );
                }
            }
        }

        return $code;
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('article_name_id')
                    ->label('Article Name')
                    ->relationship(
                        name: 'articleName',
                        titleAttribute: 'article_name'
                    )
                    ->searchable()
                    ->preload()
                    ->required(),

                TextInput::make('colour_name')
                    ->label('Colour Name')
                    ->required()
                    ->maxLength(100)
                    ->live(onBlur: true)
                    ->afterStateUpdated(function (
                        ?string $state,
                        Set $set
                    ): void {
                        $set(
                            'colour_code',
                            ColourCodeGenerator::generate($state)
                        );
                    }),
                TextInput::make('colour_code')
                    ->label('Colour Code')
                    ->required()
                    ->maxLength(30)
                    ->readOnly()
                    ->dehydrated(),

                Toggle::make('is_active')
                    ->label('Active')
                    ->default(true),
            ]);
    }
}
