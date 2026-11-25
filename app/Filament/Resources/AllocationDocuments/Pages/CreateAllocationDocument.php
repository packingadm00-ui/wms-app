<?php

namespace App\Filament\Resources\AllocationDocuments\Pages;

use App\Filament\Resources\AllocationDocuments\AllocationDocumentResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Support\Str;
use App\Services\AllocationService;

class CreateAllocationDocument extends CreateRecord
{
    protected static string $resource = AllocationDocumentResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['allocation_number'] = 'ALLOC-' .
            now()->format('Ymd-His') . '-' .
            Str::upper(Str::random(6));

        $data['status'] = 'Draft';
        $data['created_by'] = auth()->id();

        return $data;
    }
    protected function afterCreate(): void
    {
        app(AllocationService::class)
            ->snapshotDefaultRules($this->record);
    }
}
