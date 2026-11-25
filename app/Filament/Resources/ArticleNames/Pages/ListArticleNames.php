<?php

namespace App\Filament\Resources\ArticleNames\Pages;

use App\Exports\ArticleNameTemplateExport;
use App\Filament\Pages\ImportArticleNames;
use App\Filament\Resources\ArticleNames\ArticleNameResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;

class ListArticleNames extends ListRecords
{
    protected static string $resource = ArticleNameResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importExcel')
                ->label('Import Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->url(ImportArticleNames::getUrl()),

            Action::make('downloadTemplate')
                ->label('Download Excel Template')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->action(function () {
                    return Excel::download(
                        new ArticleNameTemplateExport(),
                        'Template_Article_Names.xlsx'
                    );
                }),

            CreateAction::make(),
        ];
    }
}
