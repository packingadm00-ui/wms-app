<?php

namespace App\Filament\Resources\ArticleColours;

use App\Filament\Resources\ArticleColours\Pages\CreateArticleColour;
use App\Filament\Resources\ArticleColours\Pages\EditArticleColour;
use App\Filament\Resources\ArticleColours\Pages\ListArticleColours;
use App\Filament\Resources\ArticleColours\Schemas\ArticleColourForm;
use App\Filament\Resources\ArticleColours\Tables\ArticleColoursTable;
use App\Models\ArticleColour;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class ArticleColourResource extends Resource
{
    protected static ?string $model = ArticleColour::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static string|UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Article Colours';

    protected static ?string $recordTitleAttribute = 'colour_name';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return ArticleColourForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ArticleColoursTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArticleColours::route('/'),
            'create' => CreateArticleColour::route('/create'),
            'edit' => EditArticleColour::route('/{record}/edit'),
        ];
    }
}
