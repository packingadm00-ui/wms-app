<?php

namespace App\Filament\Resources\AllocationDocuments\Pages;

use App\Filament\Resources\AllocationDocuments\AllocationDocumentResource;
use App\Models\AllocationDocument;
use App\Models\PurchaseOrder;
use App\Models\PoEtdSchedule;
use App\Models\AllocationRuleDefault;
use App\Models\AllocationDocumentRule;
use App\Services\AllocationService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Resources\Pages\EditRecord;
use Filament\Schemas\Schema;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\View;
use Illuminate\Support\Facades\DB;

class EditAllocationDocument extends EditRecord
{
    protected static string $resource = AllocationDocumentResource::class;

    public int $activeAllocationTab = 1;

    public ?int $selectedArticleId = null;

    /** Currently selected PO inside the PO Status tab. */
    public ?int $activePurchaseOrderId = null;

    /**
     * Temporary manual input for PO Status.
     * Key: purchase_order_detail_id, Value: allocation quantity.
     */
    public array $newAllocations = [];

    /** Editable Priority Rules state for the two rule scopes. */
    public array $companyDefaultRules = [];

    public array $customPriorityRules = [];

    /** Aggregated validation issues shown when Save or Post is blocked. */
    public array $postValidationErrors = [];

    public string $validationHeading = 'Allocation tidak dapat diproses';

    public string $validationIntro = 'Periksa masalah berikut, lakukan perbaikan, lalu coba kembali.';

    public ?string $productionDateFilter = null;

    public ?string $hourFromFilter = null;

    public ?string $hourToFilter = null;

    public ?string $loriFilter = null;

    public ?string $lineFilter = null;

    public ?string $locationFilter = null;

    /**
     * Restore the last saved Draft Article when the Edit page is opened again.
     * Livewire properties are session state; persisted allocation details are
     * the source of truth after a full page reload.
     */
    protected function afterFill(): void
    {
        $record = $this->getRecord();

        if (! $record) {
            return;
        }

        $this->loadPriorityRuleState();

        if ($record->status !== 'Draft') {
            return;
        }

        $savedDetail = \App\Models\AllocationDetail::query()
            ->where('allocation_document_id', $record->getKey())
            ->with('purchaseOrderDetail.item')
            ->orderBy('id')
            ->get()
            ->first(function ($detail) {
                return $detail->purchaseOrderDetail?->item?->article_id !== null;
            });

        $articleId = $savedDetail?->purchaseOrderDetail?->item?->article_id;

        if ($articleId) {
            $this->openPoStatusForArticle((int) $articleId);
        }
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            // Allocation document header
            $this->getFormContentComponent(),

            // Main allocation workspace
            Tabs::make('Allocation Workspace')
                // Re-mount the Tabs component when the requested tab changes.
                // Filament's Alpine tab state is initialized on mount; changing
                // only the PHP property may otherwise leave the previous tab active.
                ->key('allocation-workspace-' . $this->activeAllocationTab)
                ->tabs([
                    Tab::make('Articles')
                        ->icon('heroicon-o-squares-2x2')
                        ->schema([
                            Section::make('Article Selection')
                                ->description(
                                    'Select an article and review its available production.'
                                )
                                ->schema([
                                    View::make('filament.allocation.articles')
                                        ->viewData(fn () => [
                                            'record' => $this->getRecord(),
                                            'selectedArticleId' => $this->selectedArticleId,
                                            'productionData' => app(AllocationService::class)
                                                ->getArticleProductionOverview([
                                                    'production_date' => $this->productionDateFilter,
                                                    'hour_from' => $this->hourFromFilter,
                                                    'hour_to' => $this->hourToFilter,
                                                    'lori_number' => $this->loriFilter,
                                                    'line_name' => $this->lineFilter,
                                                    'location_id' => $this->locationFilter,
                                                ]),
                                            'filterOptions' => [
                                                'loris' => DB::table('production_receipts')
                                                    ->where('status', 'Posted')
                                                    ->whereNotNull('lori_number')
                                                    ->where('lori_number', '!=', '')
                                                    ->distinct()
                                                    ->orderBy('lori_number')
                                                    ->pluck('lori_number'),

                                                'lines' => DB::table('production_receipts')
                                                    ->where('status', 'Posted')
                                                    ->whereNotNull('line_name')
                                                    ->where('line_name', '!=', '')
                                                    ->distinct()
                                                    ->orderBy('line_name')
                                                    ->pluck('line_name'),

                                                'locations' => DB::table('locations')
                                                    ->where('is_active', true)
                                                    ->orderBy('location_name')
                                                    ->pluck('location_name', 'id'),
                                            ],
                                        ]),
                                ]),
                        ]),

                    Tab::make('Priority Rules')
                        ->icon('heroicon-o-adjustments-horizontal')
                        ->schema([
                            Section::make('Allocation Priority Rules')
                                ->description(
                                    'Edit Company Default rules for future documents, or customize the priority snapshot for this Draft allocation.'
                                )
                                ->schema([
                                    View::make('filament.allocation.priority-rules')
                                        ->viewData(fn () => [
                                            'record' => $this->getRecord(),
                                            'companyDefaultRules' => $this->companyDefaultRules,
                                            'customPriorityRules' => $this->customPriorityRules,
                                            'canEditCustomRules' => $this->getRecord()?->status === 'Draft',
                                        ]),
                                ]),
                        ]),

                    Tab::make('ETD')
                        ->icon('heroicon-o-calendar-days')
                        ->schema([
                            Section::make('ETD Schedule')
                                ->description(
                                    'Read-only view of ETD schedules registered on the related Purchase Orders.'
                                )
                                ->schema([
                                    View::make('filament.allocation.etd-schedules')
                                        ->viewData(fn () => [
                                            'selectedArticleId' => $this->selectedArticleId,
                                            'etdSchedules' => $this->getEtdSchedulesForSelectedArticle(),
                                        ]),
                                ]),
                        ]),

                    Tab::make('PO Status')
                        ->icon('heroicon-o-clipboard-document-list')
                        ->schema([
                            Section::make('Purchase Order Status')
                                ->description(
                                    'Review all purchase orders related to the selected article and manage allocation by size.'
                                )
                                ->schema([
                                    View::make('filament.allocation.po-status')
                                        ->viewData(fn () => [
                                            'record' => $this->getRecord(),
                                            'selectedArticleId' => $this->selectedArticleId,
                                            'activePurchaseOrderId' => $this->activePurchaseOrderId,
                                            'purchaseOrders' => $this->getPurchaseOrdersForSelectedArticle(),
                                            'newAllocations' => $this->newAllocations,
                                            'allocationPreview' => $this->getManualAllocationPreview(),
                                        ]),
                                ]),
                        ]),

                    Tab::make('Summary')
                        ->icon('heroicon-o-chart-bar')
                        ->schema([
                            Section::make('Allocation Summary')
                                ->description(
                                    'Summary for this Allocation Document only. Previous Posted quantities are shown separately for context.'
                                )
                                ->schema([
                                    View::make('filament.allocation.summary')
                                        ->viewData(fn () => [
                                            'record' => $this->getRecord(),
                                            'summary' => app(AllocationService::class)
                                                ->getAllocationDocumentSummary($this->getRecord()),
                                        ]),
                                ]),
                        ]),

                    Tab::make('History')
                        ->icon('heroicon-o-clock')
                        ->schema([
                            Section::make('Posted Allocation History')
                                ->description(
                                    'Posted Allocation Documents that contain the same Article No as this document.'
                                )
                                ->schema([
                                    View::make('filament.allocation.history')
                                        ->viewData(fn () => [
                                            'record' => $this->getRecord(),
                                            'historyRows' => $this->getPostedAllocationHistory(),
                                        ]),
                                ]),
                        ]),
                ])
                ->contained(false)
                ->activeTab(fn (): int => $this->activeAllocationTab),

            View::make('filament.allocation.post-validation-errors')
                ->viewData(fn () => [
                    'validationIssues' => $this->postValidationErrors,
                    'validationHeading' => $this->validationHeading,
                    'validationIntro' => $this->validationIntro,
                ]),
        ]);
    }

    /**
     * Find Posted Allocation Documents that share Article No values with
     * the current document. The current document is included only if Posted.
     */
    protected function getPostedAllocationHistory()
    {
        $record = $this->getRecord();

        if (! $record) {
            return collect();
        }

        $articleIds = \App\Models\AllocationDetail::query()
            ->where('allocation_document_id', $record->getKey())
            ->whereHas('item', fn ($query) => $query->whereNotNull('article_id'))
            ->with('item:id,article_id')
            ->get()
            ->pluck('item.article_id')
            ->filter()
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($this->selectedArticleId) {
            $articleIds->push((int) $this->selectedArticleId);
            $articleIds = $articleIds->unique()->values();
        }

        if ($articleIds->isEmpty()) {
            return collect();
        }

        return AllocationDocument::query()
            ->where('status', 'Posted')
            ->whereHas('details.item', fn ($query) =>
                $query->whereIn('article_id', $articleIds->all())
            )
            ->with([
                'postedBy:id,name',
                'details.purchaseOrderDetail.purchaseOrder:id,po_number,po_category',
                'details.item:id,article_id',
                'details.item.article:id,article_no',
            ])
            ->orderByDesc('posted_at')
            ->orderByDesc('id')
            ->get()
            ->map(function (AllocationDocument $historyDocument) use ($articleIds) {
                $matchingDetails = $historyDocument->details
                    ->filter(fn ($detail) =>
                        $detail->item && $articleIds->contains((int) $detail->item->article_id)
                    );

                $articles = $matchingDetails
                    ->groupBy(fn ($detail) => (int) $detail->item->article_id)
                    ->map(function ($articleDetails) {
                        $firstDetail = $articleDetails->first();
                        $article = $firstDetail?->item?->article;

                        $purchaseOrders = $articleDetails
                            ->filter(fn ($detail) => $detail->purchaseOrderDetail?->purchaseOrder !== null)
                            ->groupBy(fn ($detail) => (int) $detail->purchaseOrderDetail->purchaseOrder->id)
                            ->map(function ($poDetails) {
                                $purchaseOrder = $poDetails->first()->purchaseOrderDetail->purchaseOrder;

                                return [
                                    'id' => (int) $purchaseOrder->id,
                                    'po_number' => $purchaseOrder->po_number,
                                    'category' => $purchaseOrder->po_category,
                                    'quantity' => (int) $poDetails->sum('quantity'),
                                ];
                            })
                            ->sortBy('po_number')
                            ->values();

                        return [
                            'article_id' => (int) $firstDetail->item->article_id,
                            'article_no' => $article?->article_no ?? '—',
                            'quantity' => (int) $articleDetails->sum('quantity'),
                            'purchase_orders' => $purchaseOrders,
                        ];
                    })
                    ->sortBy('article_no')
                    ->values();

                return [
                    'id' => $historyDocument->getKey(),
                    'allocation_number' => $historyDocument->allocation_number,
                    'url' => AllocationDocumentResource::getUrl('edit', [
                        'record' => $historyDocument,
                    ]),
                    'articles' => $articles,
                    'posted_at' => $historyDocument->posted_at,
                    'posted_by' => $historyDocument->postedBy?->name,
                    'quantity' => (int) $matchingDetails->sum('quantity'),
                ];
            })
            ->values();
    }

    /**
     * Return every PO containing at least one item from the selected article.
     * This intentionally does not filter by the document's selected POs.
     */
    protected function getPurchaseOrdersForSelectedArticle()
    {
        if (! $this->selectedArticleId) {
            return collect();
        }

        return PurchaseOrder::query()
            ->whereHas('details.item', function ($query) {
                $query->where('article_id', $this->selectedArticleId);
            })
            ->with([
                'customer',
                'etdSchedules' => fn ($query) => $query
                    ->orderBy('etd_date')
                    ->orderBy('id'),
                'details' => function ($query) {
                    $query
                        ->whereHas('item', function ($itemQuery) {
                            $itemQuery->where('article_id', $this->selectedArticleId);
                        })
                        ->with([
                            'item.articleColour',
                            'allocationDetails.allocationDocument',
                        ])
                        ->orderBy('id');
                },
            ])
            ->orderByRaw('CASE WHEN etd IS NULL THEN 1 ELSE 0 END')
            ->orderBy('etd')
            ->orderBy('po_number')
            ->get();
    }

    /**
     * Return read-only ETD schedule rows for the currently selected Article.
     * ETD remains managed from Purchase Order; this tab only displays it.
     */
    protected function getEtdSchedulesForSelectedArticle()
    {
        if (! $this->selectedArticleId) {
            return collect();
        }

        return PoEtdSchedule::query()
            ->where('article_id', $this->selectedArticleId)
            ->whereHas('purchaseOrder.details.item', function ($query) {
                $query->where('article_id', $this->selectedArticleId);
            })
            ->with([
                'purchaseOrder:id,po_number',
                'article:id,article_no',
                'articleColour:id,colour_name,colour_code',
                'details' => fn ($query) => $query
                    ->with('item:id,size,item_code')
                    ->orderBy('id'),
            ])
            ->orderBy('etd_date')
            ->orderBy('purchase_order_id')
            ->orderBy('slot_name')
            ->get();
    }

    /**
     * Calculate a read-only preview from manual New Allocation inputs.
     * This method never saves allocation details or consumes production.
     */
    protected function getManualAllocationPreview(): array
    {
        $purchaseOrders = $this->getPurchaseOrdersForSelectedArticle();

        if ($purchaseOrders->isEmpty()) {
            return [];
        }

        $document = $this->getRecord();
        $service = app(AllocationService::class);
        $itemIds = $purchaseOrders
            ->flatMap(fn ($purchaseOrder) => $purchaseOrder->details->pluck('item_id'))
            ->map(fn ($itemId) => (int) $itemId)
            ->unique()
            ->values()
            ->all();
        $productionPool = $service->buildSharedProductionPool($itemIds);
        $requestedByItem = [];

        // First pass: total manual input for each item across every PO related to the selected article.
        foreach ($purchaseOrders as $purchaseOrder) {
            foreach ($purchaseOrder->details as $detail) {
                $quantity = max(0, (int) ($this->newAllocations[$detail->id] ?? 0));
                $itemId = (int) $detail->item_id;
                $requestedByItem[$itemId] = ($requestedByItem[$itemId] ?? 0) + $quantity;
            }
        }

        // Second pass: calculate target and shared production validation for every related PO detail.
        $preview = [];

        foreach ($purchaseOrders as $purchaseOrder) {
            foreach ($purchaseOrder->details as $detail) {
                $detailId = (int) $detail->id;
                $itemId = (int) $detail->item_id;
                $newQuantity = max(0, (int) ($this->newAllocations[$detailId] ?? 0));
                $availableQuantity = (int) ($productionPool[$itemId]['total_available'] ?? 0);
                $itemRequestedQuantity = (int) ($requestedByItem[$itemId] ?? 0);
                $requirement = $service->getNextPriorityRequirement($document, $detail);

                $remainingTarget = $requirement
                    ? (int) $requirement['additional_quantity']
                    : 0;
                $remainingTargetAfterInput = max(0, $remainingTarget - $newQuantity);
                $remainingProduction = max(0, $availableQuantity - $itemRequestedQuantity);
                $productionShortage = max(0, $itemRequestedQuantity - $availableQuantity);

                if ($newQuantity > $remainingTarget && $newQuantity > 0) {
                    $status = 'Exceeds Target';
                } elseif ($requirement === null) {
                    $status = 'Completed';
                } elseif ($newQuantity <= 0) {
                    $status = 'No Input';
                } elseif ($productionShortage > 0) {
                    $status = 'Insufficient Production';
                } else {
                    $status = 'Ready';
                }

                $preview[$detailId] = [
                    'is_selected' => true,
                    'order_quantity' => (int) $detail->quantity,
                    'posted_quantity' => (int) ($requirement['posted_allocated_quantity'] ?? 0),
                    'target_percentage' => $requirement['target_percentage'] ?? null,
                    'target_quantity' => $requirement['target_quantity'] ?? null,
                    'remaining_target' => $remainingTarget,
                    'new_quantity' => $newQuantity,
                    'remaining_target_after_input' => $remainingTargetAfterInput,
                    'available_production' => $availableQuantity,
                    'item_requested_quantity' => $itemRequestedQuantity,
                    'remaining_production' => $remainingProduction,
                    'production_shortage' => $productionShortage,
                    'status' => $status,
                ];
            }
        }

        return $preview;
    }

    /**
     * Load the current company defaults and this document's rule snapshot.
     */
    protected function loadPriorityRuleState(): void
    {
        $this->companyDefaultRules = AllocationRuleDefault::query()
            ->orderBy('priority_order')
            ->get(['priority_order', 'po_category', 'target_percentage', 'is_active'])
            ->map(fn ($rule) => [
                'priority_order' => (int) $rule->priority_order,
                'po_category' => $rule->po_category,
                'target_percentage' => (int) $rule->target_percentage,
                'is_active' => (bool) $rule->is_active,
            ])->values()->all();

        $this->customPriorityRules = $this->getRecord()
            ->rules()
            ->orderBy('priority_order')
            ->get(['priority_order', 'po_category', 'target_percentage', 'is_active'])
            ->map(fn ($rule) => [
                'priority_order' => (int) $rule->priority_order,
                'po_category' => $rule->po_category,
                'target_percentage' => (int) $rule->target_percentage,
                'is_active' => (bool) $rule->is_active,
            ])->values()->all();
    }

    public function addCompanyDefaultRule(): void
    {
        $this->companyDefaultRules[] = [
            'priority_order' => count($this->companyDefaultRules) + 1,
            'po_category' => 'UMA',
            'target_percentage' => 100,
            'is_active' => true,
        ];
    }

    public function removeCompanyDefaultRule(int $index): void
    {
        unset($this->companyDefaultRules[$index]);
        $this->companyDefaultRules = array_values($this->companyDefaultRules);
        $this->renumberPriorityRules($this->companyDefaultRules);
    }

    public function addCustomPriorityRule(): void
    {
        if ($this->getRecord()?->status !== 'Draft') {
            return;
        }

        $this->customPriorityRules[] = [
            'priority_order' => count($this->customPriorityRules) + 1,
            'po_category' => 'UMA',
            'target_percentage' => 100,
            'is_active' => true,
        ];
    }

    public function removeCustomPriorityRule(int $index): void
    {
        if ($this->getRecord()?->status !== 'Draft') {
            return;
        }

        unset($this->customPriorityRules[$index]);
        $this->customPriorityRules = array_values($this->customPriorityRules);
        $this->renumberPriorityRules($this->customPriorityRules);
    }

    protected function renumberPriorityRules(array &$rules): void
    {
        usort($rules, fn ($a, $b) =>
            ((int) ($a['priority_order'] ?? 0)) <=> ((int) ($b['priority_order'] ?? 0))
        );

        foreach ($rules as $index => &$rule) {
            $rule['priority_order'] = $index + 1;
        }
        unset($rule);
    }

    protected function validatePriorityRuleRows(array $rules, string $label): array
    {
        if (empty($rules)) {
            throw new \InvalidArgumentException("{$label} must contain at least one priority rule.");
        }

        foreach ($rules as $index => $rule) {
            $order = filter_var($rule['priority_order'] ?? null, FILTER_VALIDATE_INT);
            if ($order === false || $order < 1) {
                throw new \InvalidArgumentException("Priority order must be a positive integer at row " . ($index + 1) . ".");
            }
        }

        usort($rules, fn ($a, $b) =>
            ((int) $a['priority_order']) <=> ((int) $b['priority_order'])
        );

        $validated = [];
        foreach (array_values($rules) as $index => $rule) {
            $category = strtoupper(trim((string) ($rule['po_category'] ?? '')));
            $percentage = (int) ($rule['target_percentage'] ?? 0);

            if (! in_array($category, ['PROMO', 'PRE-PACK', 'UMA', 'DM-MP', 'BUFFER'], true)) {
                throw new \InvalidArgumentException("Invalid PO Category at priority row " . ($index + 1) . ".");
            }

            if (! in_array($percentage, [50, 75, 100], true)) {
                throw new \InvalidArgumentException("Target must be 50%, 75%, or 100% at priority row " . ($index + 1) . ".");
            }

            $validated[] = [
                'priority_order' => $index + 1,
                'po_category' => $category,
                'target_percentage' => $percentage,
                'is_active' => (bool) ($rule['is_active'] ?? false),
            ];
        }

        if (! collect($validated)->contains('is_active', true)) {
            throw new \InvalidArgumentException("{$label} must have at least one active rule.");
        }

        return $validated;
    }

    public function saveCompanyDefaultRules(): void
    {
        $rules = $this->validatePriorityRuleRows($this->companyDefaultRules, 'Company Default');

        DB::transaction(function () use ($rules): void {
            AllocationRuleDefault::query()->lockForUpdate()->get();
            AllocationRuleDefault::query()->delete();

            foreach ($rules as $rule) {
                AllocationRuleDefault::create($rule);
            }
        });

        $this->loadPriorityRuleState();

        \Filament\Notifications\Notification::make()
            ->title('Company Default Priority Rules saved')
            ->success()
            ->send();
    }

    public function applyCompanyDefaultRules(): void
    {
        $record = $this->getRecord();

        if (! $record || $record->status !== 'Draft') {
            throw new \RuntimeException('Only Draft allocation documents can change priority rules.');
        }

        $rules = AllocationRuleDefault::query()
            ->where('is_active', true)
            ->orderBy('priority_order')
            ->get();

        if ($rules->isEmpty()) {
            throw new \RuntimeException('No active Company Default Priority Rules found.');
        }

        DB::transaction(function () use ($record, $rules): void {
            $locked = AllocationDocument::query()
                ->whereKey($record->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'Draft') {
                throw new \RuntimeException('Only Draft allocation documents can change priority rules.');
            }

            $locked->rules()->delete();

            foreach ($rules as $rule) {
                $locked->rules()->create([
                    'priority_order' => $rule->priority_order,
                    'po_category' => $rule->po_category,
                    'target_percentage' => $rule->target_percentage,
                    'is_active' => $rule->is_active,
                ]);
            }
        });

        $this->loadPriorityRuleState();

        \Filament\Notifications\Notification::make()
            ->title('Company Default applied to this allocation')
            ->success()
            ->send();
    }

    public function saveCustomPriorityRules(): void
    {
        $record = $this->getRecord();

        if (! $record || $record->status !== 'Draft') {
            throw new \RuntimeException('Only Draft allocation documents can change custom priority rules.');
        }

        $rules = $this->validatePriorityRuleRows($this->customPriorityRules, 'Custom Allocation');

        DB::transaction(function () use ($record, $rules): void {
            $locked = AllocationDocument::query()
                ->whereKey($record->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status !== 'Draft') {
                throw new \RuntimeException('Only Draft allocation documents can change custom priority rules.');
            }

            $locked->rules()->delete();

            foreach ($rules as $rule) {
                $locked->rules()->create($rule);
            }
        });

        $this->loadPriorityRuleState();

        \Filament\Notifications\Notification::make()
            ->title('Custom Allocation Priority Rules saved')
            ->success()
            ->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('saveManualAllocations')
                ->label('Save Allocation')
                ->icon('heroicon-o-document-check')
                ->color('primary')
                ->visible(fn (AllocationDocument $record): bool =>
                    $record->status === 'Draft' && $this->selectedArticleId !== null
                )
                ->requiresConfirmation(fn (): bool =>
                    $this->hasManualPriorityTargetExceeded()
                )
                ->modalHeading('Priority Target Exceeded')
                ->modalDescription(fn (): string =>
                    $this->getManualPriorityWarningDescription()
                )
                ->action(function (
                    AllocationDocument $record,
                    AllocationService $service
                ): void {
                    $this->postValidationErrors = [];

                    try {
                        $this->saveManualAllocations($record, $service);
                    } catch (\InvalidArgumentException $exception) {
                        $this->validationHeading = 'Allocation tidak dapat disimpan';
                        $this->validationIntro = 'Periksa masalah validasi berikut. Jumlah alokasi belum disimpan; dokumen tetap berstatus Draft.';
                        $this->postValidationErrors = array_values(array_filter(
                            array_map('trim', preg_split('/\r\n|\r|\n/', $exception->getMessage()) ?: []),
                            fn ($line) => $line !== ''
                        ));

                        $this->dispatch('open-modal', id: 'post-validation-errors');
                    }
                })
                ->successNotificationTitle('Allocation saved as Draft'),

            Action::make('postAllocation')
                ->label('Post Allocation')
                ->disabled(fn (AllocationDocument $record): bool =>
                    ! $record->details()->exists()
                    || $this->hasUnsavedManualAllocationChanges($record)
                )
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->requiresConfirmation()
                ->modalHeading('Confirm Allocation Posting')
                ->modalDescription(fn (AllocationDocument $record): string =>
                    $this->getPostedPriorityWarningDescription($record)
                )
                ->visible(fn (AllocationDocument $record): bool =>
                    $record->status === 'Draft'
                )
                ->action(function (
                    AllocationDocument $record,
                    AllocationService $service
                ): void {
                    $this->postValidationErrors = [];

                    try {
                        $service->postAllocation($record);
                    } catch (\InvalidArgumentException $exception) {
                        $this->validationHeading = 'Posting tidak dapat dilanjutkan';
                        $this->validationIntro = 'Perbaiki masalah validasi berikut sebelum melakukan Post Allocation.';
                        $lines = preg_split('/\r\n|\r|\n/', trim($exception->getMessage())) ?: [];
                        $issues = [];

                        foreach ($lines as $line) {
                            $line = trim(preg_replace('/^[-•]\s*/u', '', $line));

                            if ($line === '' || str_starts_with($line, 'Posting tidak dapat dilanjutkan.')) {
                                continue;
                            }

                            if (preg_match('/^Ditemukan\s+\d+\s+masalah:/u', $line)) {
                                continue;
                            }

                            $issues[] = $line;
                        }

                        $this->postValidationErrors = array_values(array_unique($issues));

                        if (empty($this->postValidationErrors)) {
                            $this->postValidationErrors = [$exception->getMessage()];
                        }

                        $this->dispatch('open-modal', id: 'post-validation-errors');
                    }
                })
                ->successNotificationTitle('Allocation successfully posted'),

            Action::make('reverseAllocation')
                ->label('Reverse Allocation')
                ->icon('heroicon-o-arrow-uturn-left')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Reverse Allocation')
                ->modalDescription(
                    'This will reverse the Posted allocation and release its production quantities. The allocation history will be preserved.'
                )
                ->modalWidth('lg')
                ->schema([
                    Textarea::make('reversal_reason')
                        ->label('Reversal Reason')
                        ->placeholder('Explain why this allocation must be reversed...')
                        ->required()
                        ->rows(4)
                        ->maxLength(1000),
                ])
                ->visible(fn (AllocationDocument $record): bool =>
                    $record->status === 'Posted'
                )
                ->action(function (
                    array $data,
                    AllocationDocument $record,
                    AllocationService $service
                ): void {
                    $service->reverseAllocation(
                        $record,
                        $data['reversal_reason']
                    );
                })
                ->successNotificationTitle('Allocation successfully reversed'),
        ];
    }

    /**
     * Priority Rules are advisory. Return warning lines without blocking Save or Post.
     *
     * @param iterable<array{detail: \App\Models\PurchaseOrderDetail, quantity: int}> $entries
     */
    protected function getPriorityTargetWarningLines(
        AllocationDocument $record,
        iterable $entries
    ): array {
        $service = app(AllocationService::class);
        $warnings = [];

        foreach ($entries as $entry) {
            /** @var \App\Models\PurchaseOrderDetail $detail */
            $detail = $entry['detail'];
            $quantity = (int) $entry['quantity'];

            if ($quantity <= 0) {
                continue;
            }

            $purchaseOrder = $detail->purchaseOrder;
            $category = $purchaseOrder?->po_category;

            if (! $category) {
                continue;
            }

            $rules = $record->rules()
                ->where('po_category', $category)
                ->where('is_active', true)
                ->orderBy('priority_order')
                ->get();

            // No active rule for this PO category: nothing to warn about.
            if ($rules->isEmpty()) {
                continue;
            }

            $postedQuantity = $service->getPostedAllocatedQuantity((int) $detail->id);
            $nextRule = $rules->first(function ($rule) use ($service, $detail, $postedQuantity) {
                $target = $service->calculateTargetQuantity(
                    (int) $detail->quantity,
                    (int) $rule->target_percentage
                );

                return $target > $postedQuantity;
            });

            if ($nextRule) {
                $targetQuantity = $service->calculateTargetQuantity(
                    (int) $detail->quantity,
                    (int) $nextRule->target_percentage
                );
                $remainingTarget = max(0, $targetQuantity - $postedQuantity);
                $targetLabel = $nextRule->target_percentage . '%';
            } else {
                $remainingTarget = 0;
                $targetLabel = 'all targets completed';
            }

            if ($quantity <= $remainingTarget) {
                continue;
            }

            $poNumber = $purchaseOrder?->po_number ?? ('PO Detail #' . $detail->id);
            $size = $detail->item?->size ? ' / Size ' . $detail->item->size : '';

            $warnings[] = sprintf(
                '%s%s: input %s pair(s), remaining target %s pair(s) (%s).',
                $poNumber,
                $size,
                number_format($quantity),
                number_format($remainingTarget),
                $targetLabel
            );
        }

        return $warnings;
    }

    protected function getManualPriorityWarningLines(): array
    {
        if ($this->selectedArticleId === null) {
            return [];
        }

        $entries = [];

        foreach ($this->getPurchaseOrdersForSelectedArticle() as $purchaseOrder) {
            foreach ($purchaseOrder->details as $detail) {
                $quantity = (int) ($this->newAllocations[$detail->id] ?? 0);

                if ($quantity > 0) {
                    $entries[] = [
                        'detail' => $detail,
                        'quantity' => $quantity,
                    ];
                }
            }
        }

        return $this->getPriorityTargetWarningLines($this->getRecord(), $entries);
    }

    protected function hasManualPriorityTargetExceeded(): bool
    {
        return ! empty($this->getManualPriorityWarningLines());
    }

    protected function getManualPriorityWarningDescription(): string
    {
        $warnings = $this->getManualPriorityWarningLines();

        if (empty($warnings)) {
            return 'Are you sure you want to save this allocation as Draft?';
        }

        return "Some quantities exceed the current Priority Rule target. Priority Rules are guidance only. Continue saving?\n\n"
            . implode("\n", array_slice($warnings, 0, 8));
    }

    protected function getPostedPriorityWarningDescription(
        AllocationDocument $record
    ): string {
        $details = $record->details()
            ->with(['purchaseOrderDetail.purchaseOrder', 'purchaseOrderDetail.item'])
            ->get();

        $entries = $details->map(fn ($allocationDetail) => [
            'detail' => $allocationDetail->purchaseOrderDetail,
            'quantity' => (int) $allocationDetail->quantity,
        ])->filter(fn ($entry) => $entry['detail'] !== null);

        $warnings = $this->getPriorityTargetWarningLines($record, $entries);

        if (empty($warnings)) {
            return 'Are you sure you want to post this allocation? Posted allocation cannot be edited.';
        }

        return "Some quantities exceed the current Priority Rule target. Priority Rules are guidance only. If you confirm, this allocation will still be posted.\n\n"
            . implode("\n", array_slice($warnings, 0, 8));
    }

    protected function hasUnsavedManualAllocationChanges(
        AllocationDocument $record
    ): bool {
        if ($this->selectedArticleId === null) {
            return false;
        }

        $saved = \App\Models\AllocationDetail::query()
            ->where('allocation_document_id', $record->id)
            ->whereHas('purchaseOrderDetail.item', fn ($query) =>
                $query->where('article_id', $this->selectedArticleId)
            )
            ->pluck('quantity', 'purchase_order_detail_id')
            ->map(fn ($quantity) => (int) $quantity)
            ->all();

        $entered = [];
        foreach ($this->newAllocations as $detailId => $quantity) {
            $quantity = (int) $quantity;
            if ($quantity > 0) {
                $entered[(int) $detailId] = $quantity;
            }
        }

        ksort($saved);
        ksort($entered);

        return $saved !== $entered;
    }

    
    protected function saveManualAllocations(
        AllocationDocument $record,
        AllocationService $service
    ): void {
        $purchaseOrders = $this->getPurchaseOrdersForSelectedArticle();

        // Kumpulkan hanya PO Detail milik Article aktif.
        $validDetailIds = $purchaseOrders
            ->flatMap(fn ($purchaseOrder) =>
                $purchaseOrder->details->pluck('id')
            )
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->flip();

        // Buang input tertinggal dari Article lain.
        $allocations = collect($this->newAllocations)
            ->filter(fn ($quantity, $detailId) =>
                $validDetailIds->has((int) $detailId)
            )
            ->mapWithKeys(fn ($quantity, $detailId) => [
                (int) $detailId => max(0, (int) $quantity),
            ])
            ->all();

        $service->saveManualAllocations(
            $record,
            (int) $this->selectedArticleId,
            $purchaseOrders->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all(),
            $allocations
        );

        $this->newAllocations = $allocations;
    }



    public function updatedNewAllocations($value, $key): void
    {
        $detailId = (int) $key;

        if ($this->selectedArticleId === null || $detailId <= 0) {
            unset($this->newAllocations[$key]);
            return;
        }

        // Tolak update input yang berasal dari Article sebelumnya.
        $belongsToSelectedArticle = \App\Models\PurchaseOrderDetail::query()
            ->whereKey($detailId)
            ->whereHas('item', fn ($query) =>
                $query->where('article_id', $this->selectedArticleId)
            )
            ->exists();

        if (! $belongsToSelectedArticle) {
            unset($this->newAllocations[$key]);
        }
    }


    public function openPoStatusForArticle(int $articleId): void
    {
        $this->selectedArticleId = $articleId;

        // Select the first PO for this Article; the PO Status view uses Livewire
        // state instead of Alpine state so it remains correct after tab remounts.
        $this->activePurchaseOrderId = $this->getPurchaseOrdersForSelectedArticle()
            ->first()?->id;

        // Restore this Article's previously saved Draft inputs when returning
        // to PO Status, while keeping other Article scopes untouched.
        $this->newAllocations = \App\Models\AllocationDetail::query()
            ->where('allocation_document_id', $this->getRecord()->id)
            ->whereHas('purchaseOrderDetail.item', fn ($query) =>
                $query->where('article_id', $articleId)
            )
            ->pluck('quantity', 'purchase_order_detail_id')
            ->map(fn ($quantity) => (int) $quantity)
            ->all();

        // Tab order: Articles (1), Priority Rules (2), ETD (3), PO Status (4).
        $this->activeAllocationTab = 4;
    }

    public function selectPurchaseOrder(int $purchaseOrderId): void
    {
        // Only allow selecting a PO that belongs to the currently selected Article.
        $exists = $this->getPurchaseOrdersForSelectedArticle()
            ->contains(fn ($purchaseOrder) => (int) $purchaseOrder->id === $purchaseOrderId);

        if (! $exists) {
            return;
        }

        $this->activePurchaseOrderId = $purchaseOrderId;
    }
}
