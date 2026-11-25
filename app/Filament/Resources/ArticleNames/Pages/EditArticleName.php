<?php

namespace App\Filament\Resources\ArticleNames\Pages;

use App\Filament\Resources\ArticleNames\ArticleNameResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditArticleName extends EditRecord
{
    protected static string $resource = ArticleNameResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
