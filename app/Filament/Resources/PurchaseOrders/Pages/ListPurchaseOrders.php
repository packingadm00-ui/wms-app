<?php

namespace App\Filament\Resources\PurchaseOrders\Pages;

use App\Exports\PurchaseOrder\PurchaseOrderImportTemplateExport;
use App\Filament\Pages\ImportPurchaseOrders;
use App\Filament\Resources\PurchaseOrders\PurchaseOrderResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Maatwebsite\Excel\Facades\Excel;

class ListPurchaseOrders extends ListRecords
{
    protected static string $resource = PurchaseOrderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importExcel')
                ->label('Import Excel')
                ->icon('heroicon-o-arrow-up-tray')
                ->color('info')
                ->url(ImportPurchaseOrders::getUrl()),

            Action::make('downloadTemplate')
                ->label('Download Excel Template')
                ->icon('heroicon-o-document-arrow-down')
                ->color('success')
                ->action(fn () => Excel::download(
                    new PurchaseOrderImportTemplateExport(),
                    'Template_Purchase_Orders.xlsx'
                )),

            CreateAction::make(),
        ];
    }
}
