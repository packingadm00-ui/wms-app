<?php

namespace App\Filament\Resources\AllocationDocuments\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use App\Models\PurchaseOrder;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\TextInput;
use App\Services\AllocationService;
use Filament\Forms\Components\Select;
use App\Models\AllocationDetail;
use Filament\Forms\Components\Repeater;
use Filament\Schemas\Components\Utilities\Get;

class SelectedPurchaseOrdersRelationManager extends RelationManager
{
    protected static string $relationship = 'selectedPurchaseOrders';

    protected static ?string $title = 'Selected Purchase Orders';

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('po_number')
            ->columns([
                TextColumn::make('po_number')
                    ->label('PO Number')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('customer.customer_name')
                    ->label('Customer')
                    ->searchable(),

                TextColumn::make('po_category')
                    ->label('Category')
                    ->badge()
                    ->color('info'),

                TextColumn::make('etd')
                    ->label('ETD')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('details_sum_quantity')
                    ->label('Order Qty')
                    ->sum('details', 'quantity')
                    ->numeric()
                    ->alignEnd(),

                TextColumn::make('etd_schedule_summary')
                    ->label('ETD Schedule')
                    ->state(function (PurchaseOrder $record): string {
                        return $record->etdSchedules()
                            ->orderBy('etd_date')
                            ->get()
                            ->map(fn ($schedule) =>
                                $schedule->slot_name
                                . ' - '
                                . $schedule->etd_date->format('d M Y')
                                . ' ('
                                . number_format($schedule->quantity)
                                . ')'
                            )
                            ->implode("\n") ?: '-';
                    })
                    ->wrap(),
            ])
            
            ->defaultSort('etd', 'asc')
            ->recordActions([
                Action::make('addEtdSlot')
                    ->label('Add ETD Slot')
                    ->icon('heroicon-o-calendar-days')
                    ->color('info')
                    ->visible(fn (): bool =>
                        $this->getOwnerRecord()->status === 'Draft'
                    )
                    ->schema([
                        TextInput::make('slot_name')
                            ->label('Slot Name')
                            ->placeholder('Contoh: W1')
                            ->required()
                            ->maxLength(20),

                        DatePicker::make('etd_date')
                            ->label('ETD Date')
                            ->required()
                            ->native(false),

                        TextInput::make('quantity')
                            ->label('Total Quantity')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->required(),
                    ])
                    ->action(function (
                        array $data,
                        PurchaseOrder $record
                    ): void {
                        $record->etdSchedules()->create([
                            'slot_name' => strtoupper(trim($data['slot_name'])),
                            'etd_date' => $data['etd_date'],
                            'quantity' => (int) $data['quantity'],
                        ]);
                    })
                    ->successNotificationTitle('ETD slot created'),

                
                Action::make('generateEtdDistribution')
                    ->label('Generate Distribution')
                    ->icon('heroicon-o-calculator')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription(
                        'Generate proportional size distribution for all ETD slots of this PO. Manual quantities will be preserved.'
                    )
                    ->visible(fn (): bool =>
                        $this->getOwnerRecord()->status === 'Draft'
                    )
                    ->action(function (
                        PurchaseOrder $record,
                        AllocationService $service
                    ): void {
                        $firstSchedule = $record->etdSchedules()
                            ->orderBy('etd_date')
                            ->orderBy('id')
                            ->first();

                        if (! $firstSchedule) {
                            throw new \RuntimeException(
                                'Create at least one ETD schedule first.'
                            );
                        }

                        $service->saveProportionalEtdDetails($firstSchedule);
                    })
                    ->successNotificationTitle('ETD distribution generated'),
                
                
                Action::make('manualEtdOverride')
                    ->label('Manual Override')
                    ->icon('heroicon-o-pencil-square')
                    ->color('warning')
                    ->modalWidth('lg')
                    ->visible(fn (): bool =>
                        $this->getOwnerRecord()->status === 'Draft'
                    )
                    ->schema([
                        Select::make('schedule_id')
                            ->label('ETD Schedule')
                            ->options(function (PurchaseOrder $record): array {
                                return $record->etdSchedules()
                                    ->orderBy('etd_date')
                                    ->orderBy('id')
                                    ->get()
                                    ->mapWithKeys(fn ($schedule) => [
                                        $schedule->id =>
                                            $schedule->slot_name
                                            . ' - '
                                            . $schedule->etd_date->format('d M Y')
                                            . ' (Qty: '
                                            . number_format($schedule->quantity)
                                            . ')',
                                    ])
                                    ->all();
                            })
                            ->required()
                            ->searchable(),

                        Select::make('item_id')
                            ->label('Article Size')
                            ->options(function (PurchaseOrder $record): array {
                                return $record->details()
                                    ->with('item')
                                    ->get()
                                    ->mapWithKeys(fn ($detail) => [
                                        $detail->item_id =>
                                            'Size ' . $detail->item?->size
                                            . ' | ' . $detail->item?->item_code,
                                    ])
                                    ->all();
                            })
                            ->required()
                            ->searchable(),

                        TextInput::make('quantity')
                            ->label('Manual Quantity')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->required(),
                    ])
                    ->action(function (
                        array $data,
                        PurchaseOrder $record,
                        AllocationService $service
                    ): void {
                        $schedule = $record->etdSchedules()
                            ->whereKey($data['schedule_id'])
                            ->firstOrFail();

                        $service->saveManualEtdQuantity(
                            $schedule,
                            (int) $data['item_id'],
                            (int) $data['quantity']
                        );

                        // Recalculate automatic quantities while preserving manual entries.
                        $service->saveProportionalEtdDetails($schedule);
                    })
                    ->successNotificationTitle('Manual ETD quantity updated'),

                Action::make('viewEtdDistribution')
                    ->label('View ETD Distribution')
                    ->icon('heroicon-o-table-cells')
                    ->color('gray')
                    ->modalHeading(
                        fn (PurchaseOrder $record): string =>
                            'ETD Distribution - ' . $record->po_number
                    )
                    ->modalWidth('7xl')
                    ->modalContent(
                        fn (PurchaseOrder $record) =>
                            view('filament.allocation.etd-distribution', [
                                'record' => $record,
                            ])
                    )
                    ->modalSubmitAction(false)
                    ->modalCancelActionLabel('Close'),

                Action::make('addAllocation')
                    ->label('Add Allocation')
                    ->icon('heroicon-o-plus-circle')
                    ->color('primary')
                    ->modalHeading('Add PO Allocation')
                    ->modalWidth('2xl')
                    ->visible(fn (PurchaseOrder $record): bool =>
                        $this->getOwnerRecord()->status === 'Draft'
                    )
                    ->schema([
                        Select::make('purchase_order_detail_id')
                            ->label('PO Item / Size')
                            ->options(fn (PurchaseOrder $record): array =>
                                $record->details()
                                    ->with('item')
                                    ->get()
                                    ->mapWithKeys(fn ($detail) => [
                                        $detail->id =>
                                            ($detail->item?->item_code ?? '-')
                                            . ' | Size: '
                                            . ($detail->item?->size ?? '-')
                                            . ' | Order: '
                                            . number_format($detail->quantity),
                                    ])
                                    ->all()
                            )
                            ->searchable()
                            ->required(),

                        TextInput::make('quantity')
                            ->label('Allocation Quantity')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->required(),
                    ])
                    ->action(function (
                        array $data,
                        PurchaseOrder $record,
                        AllocationService $service
                    ): void {
                        $purchaseOrderDetail = $record->details()
                            ->findOrFail($data['purchase_order_detail_id']);

                        $service->saveAllocationDetail(
                            $this->getOwnerRecord(),
                            $purchaseOrderDetail,
                            (int) $data['quantity']
                        );
                    })
                    ->successNotificationTitle('Allocation detail saved'),
                
                Action::make('assignProductionSources')
                    ->label('Assign Production Sources')
                    ->icon('heroicon-o-queue-list')
                    ->color('success')
                    ->modalHeading('Assign Production Sources')
                    ->modalWidth('3xl')
                    ->visible(fn (PurchaseOrder $record): bool =>
                        $this->getOwnerRecord()->status === 'Draft'
                    )
                    ->schema([
                        Select::make('allocation_detail_id')
                            ->label('Allocation Detail / Item / Size')
                            ->options(fn (PurchaseOrder $record): array =>
                                AllocationDetail::query()
                                    ->with('item')
                                    ->where(
                                        'allocation_document_id',
                                        $this->getOwnerRecord()->id
                                    )
                                    ->whereHas('purchaseOrderDetail', fn ($query) =>
                                        $query->where('purchase_order_id', $record->id)
                                    )
                                    ->get()
                                    ->mapWithKeys(fn ($detail) => [
                                        $detail->id =>
                                            ($detail->item?->item_code ?? '-')
                                            . ' | Size: '
                                            . ($detail->item?->size ?? '-')
                                            . ' | Allocation: '
                                            . number_format($detail->quantity),
                                    ])
                                    ->all()
                            )
                            ->searchable()
                            ->live()
                            ->required(),

                        Repeater::make('sources')
                            ->label('Production Receipt Sources (FIFO)')
                            ->schema([
                                Select::make('receipt_detail_id')
                                    ->label('Production Receipt')
                                    ->options(function (
                                        Get $get,
                                        AllocationService $service
                                    ): array {
                                        $allocationDetailId = $get('../../allocation_detail_id');

                                        if (!$allocationDetailId) {
                                            return [];
                                        }

                                        $allocationDetail = AllocationDetail::find(
                                            $allocationDetailId
                                        );

                                        if (!$allocationDetail) {
                                            return [];
                                        }

                                        return $service->getAvailableProduction()
                                            ->where('item_id', $allocationDetail->item_id)
                                            ->mapWithKeys(fn ($source) => [
                                                $source->receipt_detail_id =>
                                                    'Receipt #' . $source->production_receipt_id
                                                    . ' | '
                                                    . $source->production_date
                                                    . ' | Available: '
                                                    . number_format($source->available_quantity),
                                            ])
                                            ->all();
                                    })
                                    ->searchable()
                                    ->required(),

                                TextInput::make('quantity')
                                    ->label('Source Quantity')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->required(),
                            ])
                            ->columns(2)
                            ->minItems(1)
                            ->required(),
                    ])
                    ->action(function (
                        array $data,
                        PurchaseOrder $record,
                        AllocationService $service
                    ): void {
                        $allocationDetail = AllocationDetail::query()
                            ->whereKey($data['allocation_detail_id'])
                            ->where(
                                'allocation_document_id',
                                $this->getOwnerRecord()->id
                            )
                            ->whereHas('purchaseOrderDetail', fn ($query) =>
                                $query->where('purchase_order_id', $record->id)
                            )
                            ->firstOrFail();

                        $service->saveAllocationSources(
                            $allocationDetail,
                            $data['sources'] ?? []
                        );
                    })
                    ->successNotificationTitle('Production sources assigned'),
        
            ]);    
    }
}
