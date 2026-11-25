<?php

namespace App\Filament\Resources\AllocationDocuments\Pages;

use App\Filament\Resources\AllocationDocuments\AllocationDocumentResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListAllocationDocuments extends ListRecords
{
    protected static string $resource = AllocationDocumentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
