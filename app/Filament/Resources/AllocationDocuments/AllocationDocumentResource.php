<?php

namespace App\Filament\Resources\AllocationDocuments;

use App\Filament\Resources\AllocationDocuments\Pages\CreateAllocationDocument;
use App\Filament\Resources\AllocationDocuments\Pages\EditAllocationDocument;
use App\Filament\Resources\AllocationDocuments\Pages\ListAllocationDocuments;
use App\Filament\Resources\AllocationDocuments\Schemas\AllocationDocumentForm;
use App\Filament\Resources\AllocationDocuments\Tables\AllocationDocumentsTable;
use App\Models\AllocationDocument;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use App\Filament\Resources\AllocationDocuments\RelationManagers\SelectedPurchaseOrdersRelationManager;
use App\Filament\Resources\AllocationDocuments\RelationManagers\PriorityRulesRelationManager;
use BackedEnum;

class AllocationDocumentResource extends Resource
{
    protected static ?string $model = AllocationDocument::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowsRightLeft;

    protected static ?string $recordTitleAttribute = 'allocation_number';

    protected static string|\UnitEnum|null $navigationGroup = 'Production';

    protected static ?string $navigationLabel = 'PO Allocation';

    protected static ?string $modelLabel = 'PO Allocation';

    protected static ?string $pluralModelLabel = 'PO Allocations';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return AllocationDocumentForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return AllocationDocumentsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            SelectedPurchaseOrdersRelationManager::class,
            PriorityRulesRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAllocationDocuments::route('/'),
            'create' => CreateAllocationDocument::route('/create'),
            'edit' => EditAllocationDocument::route('/{record}/edit'),
            
        ];
    }
    public static function getNavigationUrl(): string
    {
        return static::getUrl('create');
    }
}
