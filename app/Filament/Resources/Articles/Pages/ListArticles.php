<?php

namespace App\Filament\Resources\Articles\Pages;

use App\Filament\Pages\ImportArticles;
use App\Exports\ArticleTemplateExport;
use App\Filament\Resources\Articles\ArticleResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;

class ListArticles extends ListRecords
{
    protected static string $resource = ArticleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importExcel')
                ->label('Import Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->url(ImportArticles::getUrl()),

            Action::make('downloadTemplate')
                ->label('Download Excel Template')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->action(function () {
                    return Excel::download(
                        new ArticleTemplateExport(),
                        'Template_Articles.xlsx'
                    );
                }),

            CreateAction::make(),
        ];
    }
}
