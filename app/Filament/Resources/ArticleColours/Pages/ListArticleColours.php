<?php

namespace App\Filament\Resources\ArticleColours\Pages;

use App\Exports\ArticleColourTemplateExport;
use App\Filament\Pages\ImportArticleColours;
use App\Filament\Resources\ArticleColours\ArticleColourResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;

class ListArticleColours extends ListRecords
{
    protected static string $resource = ArticleColourResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importExcel')
                ->label('Import Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->url(ImportArticleColours::getUrl()),

            Action::make('downloadTemplate')
                ->label('Download Excel Template')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->action(function () {
                    return Excel::download(
                        new ArticleColourTemplateExport(),
                        'Template_Article_Colours.xlsx'
                    );
                }),

            CreateAction::make(),
        ];
    }
}
