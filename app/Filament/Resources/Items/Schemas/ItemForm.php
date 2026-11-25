<?php

namespace App\Filament\Resources\Items\Schemas;

use App\Models\Article;
use App\Models\ArticleColour;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;

class ItemForm
{
    protected static function getSizeRange(?string $gender): array
    {
        return match ($gender) {
            'Men' => range(37, 46),
            'Women' => range(36, 41),
            'kids' => range(28, 36),
            default => [],
        };
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('article_id')
                ->label('Article No')
                ->options(
                    fn () => Article::where('is_active', true)
                        ->orderBy('article_no')
                        ->pluck('article_no', 'id')
                )
                ->searchable()
                ->live()
                ->required()
                ->afterStateUpdated(function (callable $set, $state) {
                    $article = $state
                        ? Article::with('articleName')->find($state)
                        : null;

                    $set(
                        'article_name_display',
                        $article?->articleName?->article_name ?? '-'
                    );

                    $set('gender_display', $article?->gender ?? '-');
                    $set('article_colour_id', null);

                    // Semua ukuran otomatis terpilih saat Article dipilih.
                    $set(
                        'sizes',
                        self::getSizeRange($article?->gender)
                    );
                }),

            TextInput::make('article_name_display')
                ->label('Article Name')
                ->readOnly()
                ->dehydrated(false),

            TextInput::make('gender_display')
                ->label('Gender')
                ->readOnly()
                ->dehydrated(false),

            Select::make('article_colour_id')
                ->label('Colour')
                ->options(function (callable $get) {
                    $articleId = $get('article_id');

                    if (! $articleId) {
                        return [];
                    }

                    $article = Article::find($articleId);

                    if (! $article) {
                        return [];
                    }

                    return ArticleColour::where(
                        'article_name_id',
                        $article->article_name_id
                    )
                        ->where('is_active', true)
                        ->orderBy('colour_name')
                        ->get()
                        ->mapWithKeys(fn ($colour) => [
                            $colour->id => $colour->colour_name
                                . ' (' . $colour->colour_code . ')',
                        ])
                        ->all();
                })
                ->searchable()
                ->required(),

            CheckboxList::make('sizes')
                ->label('Select Sizes')
                ->options(function (callable $get) {
                    $article = $get('article_id')
                        ? Article::find($get('article_id'))
                        : null;

                    return collect(
                        self::getSizeRange($article?->gender)
                    )
                        ->mapWithKeys(fn ($size) => [
                            (string) $size => (string) $size,
                        ])
                        ->all();
                })
                ->columns(5)
                ->bulkToggleable()
                ->required()
                ->visibleOn('create')
                ->helperText(
                    'Semua ukuran otomatis terpilih. Hilangkan centang pada ukuran yang tidak ingin dibuat.'
                ),

            Select::make('size')
                ->label('Size')
                ->options(function (callable $get) {
                    $article = $get('article_id')
                        ? Article::find($get('article_id'))
                        : null;

                    return collect(
                        self::getSizeRange($article?->gender)
                    )
                        ->mapWithKeys(fn ($size) => [
                            (string) $size => (string) $size,
                        ])
                        ->all();
                })
                ->required()
                ->visibleOn('edit'),

            TextInput::make('barcode')
                ->label('Barcode')
                ->maxLength(100)
                ->visibleOn('edit')
                ->helperText(
                    'Barcode dapat diedit manual. Format otomatis awal: Article No + Size + 0.'
                ),
        ]);
    }
}
