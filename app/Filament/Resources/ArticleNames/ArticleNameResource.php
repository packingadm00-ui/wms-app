<?php

namespace App\Filament\Resources\ArticleNames;

use App\Filament\Resources\ArticleNames\Pages\CreateArticleName;
use App\Filament\Resources\ArticleNames\Pages\EditArticleName;
use App\Filament\Resources\ArticleNames\Pages\ListArticleNames;
use App\Filament\Resources\ArticleNames\Schemas\ArticleNameForm;
use App\Filament\Resources\ArticleNames\Tables\ArticleNamesTable;
use App\Models\ArticleName;
use BackedEnum;
use UnitEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class ArticleNameResource extends Resource
{
    protected static ?string $model = ArticleName::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'article_name';

    protected static string|\UnitEnum|null $navigationGroup = 'Master Data';

    protected static ?string $navigationLabel = 'Article Names';

    protected static ?string $modelLabel = 'Article Name';
    protected static ?string $pluralModelLabel = 'Article Names';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return ArticleNameForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ArticleNamesTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArticleNames::route('/'),
            'create' => CreateArticleName::route('/create'),
            'edit' => EditArticleName::route('/{record}/edit'),
        ];
    }
}
