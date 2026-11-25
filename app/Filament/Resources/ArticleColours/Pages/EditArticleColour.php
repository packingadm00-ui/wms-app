<?php

namespace App\Filament\Resources\ArticleColours\Pages;

use App\Filament\Resources\ArticleColours\ArticleColourResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditArticleColour extends EditRecord
{
    protected static string $resource = ArticleColourResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
