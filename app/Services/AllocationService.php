<?php

namespace App\Services;

use App\Models\ProductionReceiptDetail;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use App\Models\PurchaseOrderDetail;
use App\Models\AllocationDocument;
use App\Models\AllocationDocumentRule;
use App\Models\AllocationRuleDefault;
use App\Models\PurchaseOrder;
use App\Models\PoEtdSchedule;

class AllocationService
{
    /**
     * Get available production from Posted Production Receipts.
     *
     * Available Quantity =
     * Production Receipt Quantity - Posted Allocation Quantity
     */
    
    public function getAvailableProduction(?array $itemIds = null): Collection
    {
        $allocatedSources = DB::table('allocation_sources')
            ->join(
                'allocation_details',
                'allocation_sources.allocation_detail_id',
                '=',
                'allocation_details.id'
            )
            ->join(
                'allocation_documents',
                'allocation_details.allocation_document_id',
                '=',
                'allocation_documents.id'
            )
            ->where('allocation_documents.status', 'Posted')
            ->select(
                'allocation_sources.production_receipt_detail_id'
            )
            ->selectRaw(
                'SUM(allocation_sources.quantity) as allocated_quantity'
            )
            ->groupBy('allocation_sources.production_receipt_detail_id');

        return ProductionReceiptDetail::query()
            ->join(
                'production_receipts',
                'production_receipt_details.production_receipt_id',
                '=',
                'production_receipts.id'
            )
            ->leftJoin(
                'locations',
                'production_receipts.location_id',
                '=',
                'locations.id'
            )
            ->leftJoinSub(
                $allocatedSources,
                'allocated_sources',
                function ($join) {
                    $join->on(
                        'production_receipt_details.id',
                        '=',
                        'allocated_sources.production_receipt_detail_id'
                    );
                }
            )
            ->where('production_receipts.status', 'Posted')
            ->when($itemIds !== null, function ($query) use ($itemIds) {
                $query->whereIn('production_receipt_details.item_id', $itemIds);
            })
            ->select([
                'production_receipt_details.id as receipt_detail_id',
                'production_receipt_details.production_receipt_id',
                'production_receipt_details.item_id',
                'production_receipt_details.quantity as received_quantity',
                'production_receipts.receipt_number',
                'production_receipts.production_date',
                'production_receipts.hour_period',
                'production_receipts.line_name',
                'production_receipts.lori_number',
                'production_receipts.location_id',
                'locations.location_name',
            ])
            ->selectRaw(
                'COALESCE(allocated_sources.allocated_quantity, 0) as allocated_quantity'
            )
            ->selectRaw(
                'GREATEST(
                    production_receipt_details.quantity
                    - COALESCE(allocated_sources.allocated_quantity, 0),
                    0
                ) as available_quantity'
            )
            ->whereRaw(
                'production_receipt_details.quantity > COALESCE(allocated_sources.allocated_quantity, 0)'
            )
            ->orderBy('production_receipts.production_date')
            ->orderBy('production_receipts.hour_period')
            ->orderBy('production_receipt_details.id')
            ->get();
    }

    /**
     * Calculate target allocation quantity using Round Up.
     */
    public function calculateTargetQuantity(
        int $orderQuantity,
        int $targetPercentage
    ): int {
        if ($orderQuantity < 0) {
            throw new \InvalidArgumentException(
                'Order quantity cannot be negative.'
            );
        }

        if (!in_array($targetPercentage, [50, 75, 100], true)) {
            throw new \InvalidArgumentException(
                'Target percentage must be 50, 75, or 100.'
            );
        }

        return (int) ceil(
            $orderQuantity * $targetPercentage / 100
        );
    }
    /**
     * Calculate additional allocation quantity.
     */
    public function calculateAdditionalAllocation(
        int $targetQuantity,
        int $postedAllocatedQuantity
    ): int {
        return max(
            0,
            $targetQuantity - $postedAllocatedQuantity
        );
    }
    /**
     * Get total posted allocation for one PO Detail.
     */
    public function getPostedAllocatedQuantity(
        int $purchaseOrderDetailId
    ): int {
        return (int) PurchaseOrderDetail::query()
            ->whereKey($purchaseOrderDetailId)
            ->withSum([
                'allocationDetails as posted_allocated_quantity' => function ($query) {
                    $query->whereHas('allocationDocument', function ($documentQuery) {
                        $documentQuery->where('status', 'Posted');
                    });
                },
            ], 'quantity')
            ->value('posted_allocated_quantity') ?? 0;
    }

    /**
     * Calculate allocation requirement for one PO Detail.
     */
    public function getAllocationRequirement(
        PurchaseOrderDetail $purchaseOrderDetail,
        int $targetPercentage
    ): array {
        $orderQuantity = (int) $purchaseOrderDetail->quantity;

        // Calculate target quantity with Round Up.
        $targetQuantity = $this->calculateTargetQuantity(
            $orderQuantity,
            $targetPercentage
        );

        // Get previously posted allocation.
        $postedAllocatedQuantity = $this->getPostedAllocatedQuantity(
            (int) $purchaseOrderDetail->id
        );

        // Calculate additional quantity needed.
        $additionalQuantity = $this->calculateAdditionalAllocation(
            $targetQuantity,
            $postedAllocatedQuantity
        );

        return [
            'order_quantity' => $orderQuantity,
            'target_percentage' => $targetPercentage,
            'target_quantity' => $targetQuantity,
            'posted_allocated_quantity' => $postedAllocatedQuantity,
            'additional_quantity' => $additionalQuantity,
        ];
    }

    
    /**
     * Get production overview grouped by Article.
     *
     * Includes fully allocated production sources so that
     * Production, Allocated, and Available totals remain accurate.
     */
    

    public function getArticleProductionOverview(array $filters = []): array
    {
        $allocated = DB::table('allocation_sources as als')
            ->join(
                'allocation_details as ad',
                'als.allocation_detail_id',
                '=',
                'ad.id'
            )
            ->join(
                'allocation_documents as doc',
                'ad.allocation_document_id',
                '=',
                'doc.id'
            )
            ->where('doc.status', 'Posted')
            ->select('als.production_receipt_detail_id')
            ->selectRaw('SUM(als.quantity) as allocated_quantity')
            ->groupBy('als.production_receipt_detail_id');

        $sources = DB::table('production_receipt_details as prd')
            ->join(
                'production_receipts as pr',
                'prd.production_receipt_id',
                '=',
                'pr.id'
            )
            ->join('items as i', 'prd.item_id', '=', 'i.id')
            ->join('articles as a', 'i.article_id', '=', 'a.id')
            ->join(
                'article_names as an',
                'a.article_name_id',
                '=',
                'an.id'
            )
            ->leftJoin(
                'locations as l',
                'pr.location_id',
                '=',
                'l.id'
            )
            ->leftJoinSub($allocated, 'al', function ($join) {
                $join->on(
                    'prd.id',
                    '=',
                    'al.production_receipt_detail_id'
                );
            })
            ->where('pr.status', 'Posted')
            ->select([
                'prd.id as receipt_detail_id',
                'prd.item_id',
                'a.id as article_id',
                'a.article_no',
                'an.article_name',
                'pr.production_date',
                'pr.hour_period',
                'pr.lori_number',
                'pr.line_name',
                'pr.location_id',
                'l.location_name',
            ])
            ->selectRaw('prd.quantity as production_quantity')
            ->selectRaw(
                'COALESCE(al.allocated_quantity, 0) as allocated_quantity'
            )
            ->selectRaw(
                'GREATEST(
                    prd.quantity - COALESCE(al.allocated_quantity, 0),
                    0
                ) as available_quantity'
            )
            ->orderBy('pr.production_date')
            ->orderBy('pr.hour_period')
            ->orderBy('prd.id')
            ->get();

        $filteredSources = $sources->filter(function ($source) use ($filters) {

            if (
                !empty($filters['production_date']) &&
                $source->production_date !== $filters['production_date']
            ) {
                return false;
            }

            if (
                !empty($filters['hour_from']) &&
                $source->hour_period < $filters['hour_from']
            ) {
                return false;
            }

            if (
                !empty($filters['hour_to']) &&
                $source->hour_period > $filters['hour_to']
            ) {
                return false;
            }

            if (
                !empty($filters['lori_number']) &&
                $source->lori_number !== $filters['lori_number']
            ) {
                return false;
            }

            if (
                !empty($filters['line_name']) &&
                $source->line_name !== $filters['line_name']
            ) {
                return false;
            }

            if (
                !empty($filters['location_id']) &&
                (int) $source->location_id !== (int) $filters['location_id']
            ) {
                return false;
            }

            return true;
        })->values();

        $otherSources = $sources
            ->reject(function ($source) use ($filteredSources) {
                return $filteredSources->contains(
                    'receipt_detail_id',
                    $source->receipt_detail_id
                );
            })
            ->filter(function ($source) {
                return (int) $source->available_quantity > 0;
            })
            ->values();

        $groupArticles = function ($collection) {
            return $collection
                ->groupBy('article_id')
                ->map(function ($rows) {
                    $first = $rows->first();

                    return [
                        'article_id' => (int) $first->article_id,
                        'article_no' => $first->article_no,
                        'article_name' => $first->article_name,
                        'production_quantity' => (int) $rows->sum(
                            'production_quantity'
                        ),
                        'allocated_quantity' => (int) $rows->sum(
                            'allocated_quantity'
                        ),
                        'available_quantity' => (int) $rows->sum(
                            'available_quantity'
                        ),
                    ];
                })
                ->sortBy('article_no')
                ->values();
        };

        return [
            'filtered' => $groupArticles($filteredSources),
            'other' => $groupArticles($otherSources),
        ];
    }

    /**
     * Get total available production quantity for one item.
     */
    public function getTotalAvailableProductionForItem(
        int $itemId
    ): int {
        return (int) $this->getAvailableProductionForItem($itemId)
            ->sum('available_quantity');
    }

    /**
     * Generate FIFO production source recommendation.
     */
    public function recommendFifoSources(
        int $itemId,
        int $requiredQuantity
    ): Collection {
        if ($requiredQuantity <= 0) {
            return collect();
        }

        $sources = $this->getAvailableProductionForItem($itemId);

        $recommendations = collect();
        $remainingQuantity = $requiredQuantity;

        foreach ($sources as $source) {
            if ($remainingQuantity <= 0) {
                break;
            }

            $availableQuantity = (int) $source->available_quantity;

            $suggestedQuantity = min(
                $availableQuantity,
                $remainingQuantity
            );

            if ($suggestedQuantity <= 0) {
                continue;
            }

            $recommendations->push([
                'receipt_detail_id' => $source->receipt_detail_id,
                'production_receipt_id' => $source->production_receipt_id,
                'item_id' => $source->item_id,
                'available_quantity' => $availableQuantity,
                'suggested_quantity' => $suggestedQuantity,
            ]);

            $remainingQuantity -= $suggestedQuantity;
        }

        return $recommendations;
    }

    /**
     * Validate manually selected production sources.
     */
    public function validateManualSources(
        array $selectedSources,
        int $requiredQuantity,
        int $itemId
    ): array {
        if ($requiredQuantity <= 0) {
            throw new \InvalidArgumentException(
                'Required quantity must be greater than zero.'
            );
        }

        if (empty($selectedSources)) {
            throw new \InvalidArgumentException(
                'At least one production source must be selected.'
            );
        }

        $availableSources = $this->getAvailableProduction()
            ->keyBy('receipt_detail_id');

        $validatedSources = [];
        $totalSelectedQuantity = 0;
        $sourceQuantities = [];

        foreach ($selectedSources as $source) {
            $receiptDetailId = (int) ($source['receipt_detail_id'] ?? 0);
            $quantity = (int) ($source['quantity'] ?? 0);

            if (isset($sourceQuantities[$receiptDetailId])) {
                throw new \InvalidArgumentException(
                    "Duplicate production source ID {$receiptDetailId}."
                );
            }

            $sourceQuantities[$receiptDetailId] = $quantity;

            if ($quantity <= 0) {
                throw new \InvalidArgumentException(
                    'Source quantity must be greater than zero.'
                );
            }

            $availableSource = $availableSources->get($receiptDetailId);

            if (!$availableSource) {
                throw new \InvalidArgumentException(
                    "Production source ID {$receiptDetailId} is unavailable."
                );
            }

            if ((int) $availableSource->item_id !== $itemId) {
                throw new \InvalidArgumentException(
                    "Production source ID {$receiptDetailId} belongs to a different item."
                );
            }   

            if ($quantity > (int) $availableSource->available_quantity) {
                throw new \InvalidArgumentException(
                    "Selected quantity exceeds available quantity for source ID {$receiptDetailId}."
                );
            }

            $validatedSources[] = [
                'receipt_detail_id' => $receiptDetailId,
                'quantity' => $quantity,
            ];

            $totalSelectedQuantity += $quantity;
        }

        if ($totalSelectedQuantity !== $requiredQuantity) {
            throw new \InvalidArgumentException(
                "Selected quantity must equal required quantity ({$requiredQuantity})."
            );
        }

        return $validatedSources;
    }
    
/**
 * Copy company default priority rules
 * into an allocation document.
 *
 * A snapshot can only be created once per document.
 */
public function snapshotDefaultRules(
    AllocationDocument $document
): void {
    DB::transaction(function () use ($document) {

        // Lock allocation document first.
        $lockedDocument = AllocationDocument::query()
            ->whereKey($document->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($lockedDocument->status !== 'Draft') {
            throw new \RuntimeException(
                'Priority rules can only be initialized for Draft allocation documents.'
            );
        }

        // Prevent duplicate snapshots.
        if ($lockedDocument->rules()->exists()) {
            throw new \RuntimeException(
                'Priority rules have already been initialized for this allocation document.'
            );
        }

        $defaultRules = AllocationRuleDefault::query()
            ->where('is_active', true)
            ->orderBy('priority_order')
            ->get();

        if ($defaultRules->isEmpty()) {
            throw new \RuntimeException(
                'No active allocation priority rules found.'
            );
        }

        foreach ($defaultRules as $rule) {
            AllocationDocumentRule::create([
                'allocation_document_id' => $lockedDocument->id,
                'priority_order' => $rule->priority_order,
                'po_category' => $rule->po_category,
                'target_percentage' => $rule->target_percentage,
                'is_active' => $rule->is_active,
            ]);
        }
    });
}


    /**
     * Get the next applicable priority rule for a PO Detail.
     */
    public function getNextPriorityRequirement(
        AllocationDocument $document,
        PurchaseOrderDetail $purchaseOrderDetail
    ): ?array {
        $category = $purchaseOrderDetail->purchaseOrder->po_category;

        if (!$category) {
            throw new \RuntimeException(
                'PO Category is not defined.'
            );
        }

        $postedQuantity = $this->getPostedAllocatedQuantity(
            (int) $purchaseOrderDetail->id
        );

        $rules = $document->rules()
            ->where('po_category', $category)
            ->where('is_active', true)
            ->orderBy('priority_order')
            ->get();

        foreach ($rules as $rule) {
            $targetQuantity = $this->calculateTargetQuantity(
                (int) $purchaseOrderDetail->quantity,
                (int) $rule->target_percentage
            );

            if ($targetQuantity <= $postedQuantity) {
                continue;
            }

            return [
                'priority_order' => $rule->priority_order,
                'po_category' => $rule->po_category,
                'target_percentage' => $rule->target_percentage,
                'order_quantity' => (int) $purchaseOrderDetail->quantity,
                'target_quantity' => $targetQuantity,
                'posted_allocated_quantity' => $postedQuantity,
                'additional_quantity' => $targetQuantity - $postedQuantity,
            ];
        }

        return null;
    }

    /**
     * Generate allocation preview for one PO Detail.
     */
    public function getAllocationPreview(
        AllocationDocument $document,
        PurchaseOrderDetail $purchaseOrderDetail
    ): array {
        $requirement = $this->getNextPriorityRequirement(
            $document,
            $purchaseOrderDetail
        );

        if ($requirement === null) {
            return [
                'status' => 'Completed',
                'requirement' => null,
                'available_quantity' => 0,
                'allocatable_quantity' => 0,
                'shortage_quantity' => 0,
                'sources' => collect(),
            ];
        }

        $itemId = (int) $purchaseOrderDetail->item_id;

        $availableQuantity = $this->getTotalAvailableProductionForItem(
            $itemId
        );

        $additionalQuantity = (int) $requirement['additional_quantity'];

        $allocatableQuantity = min(
            $additionalQuantity,
            $availableQuantity
        );

        $shortageQuantity = max(
            0,
            $additionalQuantity - $allocatableQuantity
        );

        $sources = $this->recommendFifoSources(
            $itemId,
            $allocatableQuantity
        );

        return [
            'status' => $shortageQuantity > 0 ? 'Insufficient Stock' : 'Ready',
            'requirement' => $requirement,
            'available_quantity' => $availableQuantity,
            'allocatable_quantity' => $allocatableQuantity,
            'shortage_quantity' => $shortageQuantity,
            'sources' => $sources,
        ];
    }


    /**
     * Generate allocation preview using a shared production pool.
     *
     * The pool is passed by reference so production quantity
     * consumed by one PO cannot be recommended to another PO.
     */
    public function getAllocationPreviewFromSharedPool(
        AllocationDocument $document,
        PurchaseOrderDetail $purchaseOrderDetail,
        array &$pool
    ): array {
        if ($document->status !== 'Draft') {
            throw new \RuntimeException(
                'Only Draft allocation documents can be previewed.'
            );
        }

        $requirement = $this->getNextPriorityRequirement(
            $document,
            $purchaseOrderDetail
        );

        if ($requirement === null) {
            return [
                'status' => 'Completed',
                'requirement' => null,
                'available_quantity' => 0,
                'allocatable_quantity' => 0,
                'shortage_quantity' => 0,
                'sources' => [],
            ];
        }

        $itemId = (int) $purchaseOrderDetail->item_id;

        $availableQuantity = (int) (
            $pool[$itemId]['total_available'] ?? 0
        );

        $requiredQuantity = (int) $requirement['additional_quantity'];

        $allocation = $this->allocateFromSharedPool(
            $pool,
            $itemId,
            $requiredQuantity
        );

        return [
            'status' => $allocation['shortage_quantity'] > 0
                ? 'Insufficient Stock'
                : 'Ready',
            'requirement' => $requirement,
            'available_quantity' => $availableQuantity,
            'allocatable_quantity' => $allocation['allocated_quantity'],
            'shortage_quantity' => $allocation['shortage_quantity'],
            'sources' => collect($allocation['sources']),
        ];
    }


    
        /**
         * Generate a global allocation preview using priority rules.
         *
         * Global order:
         * 1. Priority Rule order
         * 2. Earliest PO ETD
         * 3. PO Number
         * 4. PO Detail ID
         *
         * All PO Details share one production pool.
         */
        public function getFullAllocationPreview(
            AllocationDocument $document
        ): array {
            if ($document->status !== 'Draft') {
                throw new \RuntimeException(
                    'Only Draft allocation documents can be previewed.'
                );
            }

            // Build one shared production pool.
            $pool = $this->buildSharedProductionPool();

            // Get selected POs.
            $purchaseOrders = $this->getSelectedPurchaseOrders($document);

            // Build a global list of PO Details.
            $candidates = [];

            foreach ($purchaseOrders as $purchaseOrder) {
                foreach ($purchaseOrder->details as $detail) {
                    $requirement = $this->getNextPriorityRequirement(
                        $document,
                        $detail
                    );

                    $candidates[] = [
                        'purchase_order' => $purchaseOrder,
                        'detail' => $detail,
                        'requirement' => $requirement,
                        'priority_order' => $requirement
                            ? (int) $requirement['priority_order']
                            : PHP_INT_MAX,
                        'etd_sort' => $purchaseOrder->etd
                            ? (string) $purchaseOrder->etd
                            : '9999-12-31',
                    ];
                }
            }

            // Sort all PO Details globally by priority, then ETD.
            usort($candidates, function ($a, $b) {
                return [
                    $a['priority_order'],
                    $a['etd_sort'],
                    $a['purchase_order']->po_number,
                    (int) $a['detail']->id,
                ] <=> [
                    $b['priority_order'],
                    $b['etd_sort'],
                    $b['purchase_order']->po_number,
                    (int) $b['detail']->id,
                ];
            });

            $allocationSequence = [];

            foreach ($candidates as $candidate) {
                $purchaseOrder = $candidate['purchase_order'];
                $detail = $candidate['detail'];

                // Allocate from the shared pool in global priority order.
                $preview = $this->getAllocationPreviewFromSharedPool(
                    $document,
                    $detail,
                    $pool
                );

                $allocationSequence[] = [
                    'priority_order' => $candidate['priority_order'],
                    'purchase_order_id' => $purchaseOrder->id,
                    'po_number' => $purchaseOrder->po_number,
                    'etd' => $purchaseOrder->etd,
                    'po_category' => $purchaseOrder->po_category,
                    'purchase_order_detail_id' => $detail->id,
                    'item_id' => $detail->item_id,
                    'item_code' => $detail->item->item_code ?? null,
                    'size' => $detail->item->size ?? null,
                    'order_quantity' => (int) $detail->quantity,
                    'preview' => $preview,
                ];
            }

            return [
                'allocation_sequence' => $allocationSequence,
                'remaining_production_pool' => $pool,
            ];
        }



    /**
     * Get confirmed purchase orders that still need allocation.
     */
    public function getSelectablePurchaseOrders(): Collection
    {
        return PurchaseOrder::query()
            ->with(['customer', 'details.item'])
            ->where('status', 'Confirmed')
            ->whereHas('details')
            ->orderBy('etd')
            ->orderBy('po_number')
            ->get()
            ->filter(function ($purchaseOrder) {
                return $purchaseOrder->details->contains(
                    function ($detail) {
                        $postedQuantity = $this->getPostedAllocatedQuantity(
                            (int) $detail->id
                        );

                        return $postedQuantity < (int) $detail->quantity;
                    }
                );
            })
            ->values();
    }

    
/**
 * Save selected purchase orders to an allocation document.
 *
 * Existing allocation details cannot be detached
 * from their selected purchase orders.
 */
public function saveSelectedPurchaseOrders(
    AllocationDocument $document,
    array $purchaseOrderIds
): void {
    DB::transaction(function () use ($document, $purchaseOrderIds) {

        // Lock allocation document first.
        $lockedDocument = AllocationDocument::query()
            ->whereKey($document->id)
            ->lockForUpdate()
            ->firstOrFail();

        if ($lockedDocument->status !== 'Draft') {
            throw new \RuntimeException(
                'Only Draft allocation documents can be modified.'
            );
        }

        if (empty($purchaseOrderIds)) {
            throw new \InvalidArgumentException(
                'Select at least one purchase order.'
            );
        }

        $purchaseOrderIds = array_values(
            array_unique(array_map('intval', $purchaseOrderIds))
        );

        // Lock selected POs in consistent ID order.
        $validPurchaseOrders = PurchaseOrder::query()
            ->whereIn('id', $purchaseOrderIds)
            ->where('status', 'Confirmed')
            ->whereHas('details')
            ->orderBy('id')
            ->lockForUpdate()
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (count($validPurchaseOrders) !== count($purchaseOrderIds)) {
            throw new \InvalidArgumentException(
                'One or more selected purchase orders are invalid or not Confirmed.'
            );
        }

        // Prevent removing a PO that already has allocation details.
        $hasDetachedAllocationDetails = \App\Models\AllocationDetail::query()
            ->where('allocation_document_id', $lockedDocument->id)
            ->whereHas('purchaseOrderDetail', function ($query) use ($validPurchaseOrders) {
                $query->whereNotIn(
                    'purchase_order_id',
                    $validPurchaseOrders
                );
            })
            ->lockForUpdate()
            ->exists();

        if ($hasDetachedAllocationDetails) {
            throw new \RuntimeException(
                'Cannot remove a Purchase Order that already has allocation details. Remove its allocation details first.'
            );
        }

        // Save selected POs only after all validations pass.
        $lockedDocument->selectedPurchaseOrders()
            ->sync($validPurchaseOrders);
    });
}

    
    /**
     * Build a shared production pool for allocation preview.
     *
     * Each production receipt detail is tracked independently.
     */
    public function buildSharedProductionPool(?array $itemIds = null): array
    {
        $availableSources = $this->getAvailableProduction($itemIds);

        $pool = [];

        foreach ($availableSources as $source) {
            $itemId = (int) $source->item_id;

            if (!isset($pool[$itemId])) {
                $pool[$itemId] = [
                    'item_id' => $itemId,
                    'total_available' => 0,
                    'sources' => [],
                ];
            }

            $availableQuantity = (int) $source->available_quantity;

            $pool[$itemId]['total_available'] += $availableQuantity;

            $pool[$itemId]['sources'][] = [
                'receipt_detail_id' => (int) $source->receipt_detail_id,
                'production_receipt_id' => (int) $source->production_receipt_id,
                'production_date' => $source->production_date,
                'available_quantity' => $availableQuantity,
                'remaining_quantity' => $availableQuantity,
            ];
        }

        return $pool;
    }

    /**
     * Allocate production from shared pool using FIFO.
     *
     * The pool is modified by reference so the next PO
     * can only use the remaining production quantity.
     */
    public function allocateFromSharedPool(
        array &$pool,
        int $itemId,
        int $requiredQuantity
    ): array {
        if ($requiredQuantity <= 0) {
            return [
                'sources' => [],
                'allocated_quantity' => 0,
                'shortage_quantity' => 0,
            ];
        }

        if (!isset($pool[$itemId])) {
            return [
                'sources' => [],
                'allocated_quantity' => 0,
                'shortage_quantity' => $requiredQuantity,
            ];
        }

        $remainingQuantity = $requiredQuantity;
        $selectedSources = [];

        foreach ($pool[$itemId]['sources'] as &$source) {
            if ($remainingQuantity <= 0) {
                break;
            }

            $availableQuantity = (int) $source['remaining_quantity'];

            if ($availableQuantity <= 0) {
                continue;
            }

            $takeQuantity = min(
                $availableQuantity,
                $remainingQuantity
            );

            $selectedSources[] = [
                'receipt_detail_id' => $source['receipt_detail_id'],
                'production_receipt_id' => $source['production_receipt_id'],
                'quantity' => $takeQuantity,
            ];

            // Reduce shared production balance.
            $source['remaining_quantity'] -= $takeQuantity;
            $pool[$itemId]['total_available'] -= $takeQuantity;

            $remainingQuantity -= $takeQuantity;
        }

        unset($source);

        $allocatedQuantity = $requiredQuantity - $remainingQuantity;

        return [
            'sources' => $selectedSources,
            'allocated_quantity' => $allocatedQuantity,
            'shortage_quantity' => $remainingQuantity,
        ];
    }

    /**
     * Get PO ETD schedules ordered by earliest ETD first.
     */
    public function getOrderedEtdSchedules(
        PurchaseOrder $purchaseOrder
    ): Collection {
        return $purchaseOrder->etdSchedules()
            ->orderBy('etd_date')
            ->orderBy('id')
            ->get();
    }

    /**
     * Distribute ETD quantity proportionally across item sizes.
     * Uses integer quantities and largest-remainder adjustment.
     */
    public function distributeEtdQuantityProportionally(
        array $sizeOrders,
        int $etdQuantity
    ): array {
        if ($etdQuantity < 0) {
            throw new \InvalidArgumentException(
                'ETD quantity cannot be negative.'
            );
        }

        $totalOrderQuantity = array_sum($sizeOrders);

        if ($totalOrderQuantity <= 0) {
            throw new \InvalidArgumentException(
                'Total order quantity must be greater than zero.'
            );
        }

        if ($etdQuantity > $totalOrderQuantity) {
            throw new \InvalidArgumentException(
                'ETD quantity cannot exceed total order quantity.'
            );
        }

        $allocations = [];
        $remainders = [];
        $allocatedTotal = 0;

        foreach ($sizeOrders as $itemId => $orderQuantity) {
            $orderQuantity = (int) $orderQuantity;

            if ($orderQuantity < 0) {
                throw new \InvalidArgumentException(
                    'Size order quantity cannot be negative.'
                );
            }

            $exactQuantity = (
                $etdQuantity * $orderQuantity
            ) / $totalOrderQuantity;

            $baseQuantity = (int) floor($exactQuantity);

            $allocations[$itemId] = $baseQuantity;

            $remainders[$itemId] = $exactQuantity - $baseQuantity;

            $allocatedTotal += $baseQuantity;
        }

        // Distribute remaining pairs based on largest decimal remainder.
        arsort($remainders);

        $remainingPairs = $etdQuantity - $allocatedTotal;

        foreach ($remainders as $itemId => $remainder) {
            if ($remainingPairs <= 0) {
                break;
            }

            if ($allocations[$itemId] >= (int) $sizeOrders[$itemId]) {
                continue;
            }

            $allocations[$itemId]++;
            $remainingPairs--;
        }

        return $allocations;
    }

    
    
/**
 * Save proportional size allocation into ETD schedule details.
 *
 * Manual quantities across ALL ETD slots are reserved first.
 * Automatic quantities are distributed proportionally afterward.
 * Earlier ETD slots are processed first.
 */
public function saveProportionalEtdDetails(
    PoEtdSchedule $schedule
): void {
    DB::transaction(function () use ($schedule) {

        // Lock PO first. This serializes all ETD changes for this PO.
$purchaseOrder = PurchaseOrder::query()
    ->whereKey($schedule->purchase_order_id)
    ->lockForUpdate()
    ->with('details')
    ->firstOrFail();

// Lock all ETD schedules in chronological order.
$schedules = PoEtdSchedule::query()
    ->where('purchase_order_id', $purchaseOrder->id)
    ->orderBy('etd_date')
    ->orderBy('id')
    ->lockForUpdate()
    ->get();

if (!$schedules->contains('id', (int) $schedule->id)) {
    throw new \InvalidArgumentException(
        'ETD schedule does not belong to this purchase order.'
    );
}

        if ($schedules->isEmpty()) {
            return;
        }

        $scheduleIds = $schedules->pluck('id')->all();

        // Lock and load all size details for these ETD slots.
        $allScheduleDetails = \App\Models\PoEtdScheduleDetail::query()
            ->whereIn('po_etd_schedule_id', $scheduleIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->groupBy('po_etd_schedule_id');

        // Original PO quantity for each size.
        $sizeOrders = $purchaseOrder->details
            ->pluck('quantity', 'item_id')
            ->map(fn ($quantity) => (int) $quantity)
            ->all();

        // Total manual quantity reserved across all ETD slots.
        $remainingManualReservation = [];

        foreach ($sizeOrders as $itemId => $orderQuantity) {
            $remainingManualReservation[$itemId] = 0;
        }

        foreach ($schedules as $currentSchedule) {
            $slotDetails = $allScheduleDetails->get(
                $currentSchedule->id,
                collect()
            );

            foreach ($slotDetails->where('is_manual', true) as $manualDetail) {
                $itemId = (int) $manualDetail->item_id;
                $quantity = (int) $manualDetail->quantity;

                if (!array_key_exists($itemId, $sizeOrders)) {
                    throw new \InvalidArgumentException(
                        "Item ID {$itemId} does not belong to this purchase order."
                    );
                }

                $remainingManualReservation[$itemId] += $quantity;
            }
        }

        // Manual quantities across all slots cannot exceed PO quantities.
        foreach ($remainingManualReservation as $itemId => $manualTotal) {
            if ($manualTotal > $sizeOrders[$itemId]) {
                throw new \InvalidArgumentException(
                    "Item ID {$itemId}: total manual ETD quantity exceeds PO order quantity."
                );
            }
        }

        // Track quantities already assigned to earlier ETD slots.
        $alreadyScheduledBySize = array_fill_keys(
            array_keys($sizeOrders),
            0
        );

        foreach ($schedules as $currentSchedule) {

            $slotDetails = $allScheduleDetails->get(
                $currentSchedule->id,
                collect()
            );

            // Read manual quantities for the current slot.
            $manualQuantities = $slotDetails
                ->where('is_manual', true)
                ->pluck('quantity', 'item_id')
                ->map(fn ($quantity) => (int) $quantity)
                ->all();

            $manualTotal = array_sum($manualQuantities);

            // Remove current slot manual quantities from the reservation.
            // The remaining reservation now represents FUTURE slots only.
            foreach ($manualQuantities as $itemId => $quantity) {
                $itemId = (int) $itemId;

                $remainingManualReservation[$itemId] -= $quantity;
            }

            // Calculate quantity available for automatic distribution.
            $remainingBySize = [];

            foreach ($sizeOrders as $itemId => $orderQuantity) {

                $futureManual = (int) (
                    $remainingManualReservation[$itemId] ?? 0
                );

                $alreadyScheduled = (int) (
                    $alreadyScheduledBySize[$itemId] ?? 0
                );

                $currentManual = (int) (
                    $manualQuantities[$itemId] ?? 0
                );

                $availableForCurrentSlot =
                    $orderQuantity
                    - $alreadyScheduled
                    - $futureManual;

                if ($currentManual > $availableForCurrentSlot) {
                    throw new \InvalidArgumentException(
                        "ETD {$currentSchedule->slot_name}: manual quantity exceeds remaining order quantity for item ID {$itemId}."
                    );
                }

                $remainingBySize[$itemId] = max(
                    0,
                    $availableForCurrentSlot - $currentManual
                );
            }

            // Calculate quantity that still needs automatic distribution.
            $remainingSlotQuantity =
                (int) $currentSchedule->quantity - $manualTotal;

            if ($remainingSlotQuantity < 0) {
                throw new \InvalidArgumentException(
                    "ETD {$currentSchedule->slot_name}: manual quantities exceed schedule quantity."
                );
            }

            // Automatic quantity cannot exceed remaining size capacities.
            if (
                $remainingSlotQuantity >
                array_sum($remainingBySize)
            ) {
                throw new \InvalidArgumentException(
                    "ETD {$currentSchedule->slot_name}: schedule quantity exceeds remaining PO quantity after manual reservations."
                );
            }

            // Distribute remaining quantity proportionally.
            if ($remainingSlotQuantity > 0) {
                $allocations = $this->distributeEtdQuantityProportionally(
                    $remainingBySize,
                    $remainingSlotQuantity
                );
            } else {
                $allocations = array_fill_keys(
                    array_keys($remainingBySize),
                    0
                );
            }

            // Save automatic quantities without overwriting manual entries.
            foreach ($allocations as $itemId => $quantity) {

                $existingDetail = \App\Models\PoEtdScheduleDetail::query()
                    ->where('po_etd_schedule_id', $currentSchedule->id)
                    ->where('item_id', $itemId)
                    ->first();

                if ($existingDetail && $existingDetail->is_manual) {
                    continue;
                }

                \App\Models\PoEtdScheduleDetail::updateOrCreate(
                    [
                        'po_etd_schedule_id' => $currentSchedule->id,
                        'item_id' => $itemId,
                    ],
                    [
                        'quantity' => $quantity,
                        'is_manual' => false,
                    ]
                );
            }

            // Update cumulative scheduled quantities for the next slot.
            foreach ($sizeOrders as $itemId => $orderQuantity) {

                $manualQuantity = (int) (
                    $manualQuantities[$itemId] ?? 0
                );

                $automaticQuantity = (int) (
                    $allocations[$itemId] ?? 0
                );

                $alreadyScheduledBySize[$itemId] +=
                    $manualQuantity + $automaticQuantity;
            }
        }
    });
}


    
/**
 * Save manually adjusted ETD quantity for one item size.
 *
 * Total manual quantities across all ETD slots
 * cannot exceed the PO order quantity.
 */
public function saveManualEtdQuantity(
    PoEtdSchedule $schedule,
    int $itemId,
    int $quantity
): void {
    if ($quantity < 0) {
        throw new \InvalidArgumentException(
            'ETD quantity cannot be negative.'
        );
    }

    DB::transaction(function () use ($schedule, $itemId, $quantity) {

        // Lock the PO first to serialize manual ETD changes.
        $purchaseOrder = PurchaseOrder::query()
            ->whereKey($schedule->purchase_order_id)
            ->lockForUpdate()
            ->firstOrFail();

        // Lock all schedules in the same order as proportional calculation.
        $lockedSchedules = PoEtdSchedule::query()
            ->where('purchase_order_id', $purchaseOrder->id)
            ->orderBy('etd_date')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        // Find the selected schedule from the locked collection.
        $lockedSchedule = $lockedSchedules->firstWhere(
            'id',
            (int) $schedule->id
        );

        if (!$lockedSchedule) {
            throw new \InvalidArgumentException(
                'ETD schedule does not belong to this purchase order.'
            );
        }

        // Confirm that the item belongs to this PO.
        $orderDetail = PurchaseOrderDetail::query()
            ->where('purchase_order_id', $purchaseOrder->id)
            ->where('item_id', $itemId)
            ->first();

        if (!$orderDetail) {
            throw new \InvalidArgumentException(
                'Selected item does not belong to this purchase order.'
            );
        }

        
// Lock and load all manual ETD details for this PO.
$manualDetails = \App\Models\PoEtdScheduleDetail::query()
    ->whereHas('etdSchedule', function ($query) use ($purchaseOrder) {
        $query->where('purchase_order_id', $purchaseOrder->id);
    })
    ->where('is_manual', true)
    ->orderBy('id')
    ->lockForUpdate()
    ->get();

// Manual quantity for the same item in other slots.
$otherManualQuantity = (int) $manualDetails
    ->where('item_id', $itemId)
    ->where('po_etd_schedule_id', '!=', $lockedSchedule->id)
    ->sum('quantity');

$totalManualQuantity = $otherManualQuantity + $quantity;

if ($totalManualQuantity > (int) $orderDetail->quantity) {
    throw new \InvalidArgumentException(
        'Total manual ETD quantity across all slots cannot exceed PO order quantity.'
    );
}

// Manual quantity for other items in the current slot.
$currentSlotManualQuantity = (int) $manualDetails
    ->where('po_etd_schedule_id', $lockedSchedule->id)
    ->where('item_id', '!=', $itemId)
    ->sum('quantity');

$newSlotManualTotal = $currentSlotManualQuantity + $quantity;

if ($newSlotManualTotal > (int) $lockedSchedule->quantity) {
    throw new \InvalidArgumentException(
        'Total manual quantity cannot exceed this ETD schedule quantity.'
    );
}


        // Save the new manual quantity.
        \App\Models\PoEtdScheduleDetail::updateOrCreate(
            [
                'po_etd_schedule_id' => $lockedSchedule->id,
                'item_id' => $itemId,
            ],
            [
                'quantity' => $quantity,
                'is_manual' => true,
            ]
        );
    });
}


    /**
     * Validate ETD schedule quantities and size distribution.
     */
    public function validateEtdScheduleDetails(
        PoEtdSchedule $schedule
    ): void {
        $schedule->loadMissing('details');

        $scheduleQuantity = (int) $schedule->quantity;

        $totalDetailQuantity = (int) $schedule->details->sum('quantity');

        // Total size quantities must equal the ETD schedule quantity.
        if ($totalDetailQuantity !== $scheduleQuantity) {
            throw new \InvalidArgumentException(
                "ETD {$schedule->slot_name}: total size quantity ({$totalDetailQuantity}) must equal schedule quantity ({$scheduleQuantity})."
            );
        }

        $purchaseOrder = $schedule->purchaseOrder()
            ->with('details')
            ->firstOrFail();

        // Total scheduled quantity per item cannot exceed PO order quantity.
        foreach ($purchaseOrder->details as $orderDetail) {
            $totalScheduledQuantity = \App\Models\PoEtdScheduleDetail::query()
                ->where('item_id', $orderDetail->item_id)
                ->whereHas('etdSchedule', function ($query) use ($purchaseOrder) {
                    $query->where('purchase_order_id', $purchaseOrder->id);
                })
                ->sum('quantity');

            if ($totalScheduledQuantity > (int) $orderDetail->quantity) {
                throw new \InvalidArgumentException(
                    "Item ID {$orderDetail->item_id}: total ETD quantity exceeds PO order quantity."
                );
            }
        }
    }
        /**
     * Validate all ETD schedules for one purchase order.
     */
    public function validateAllEtdSchedules(
        PurchaseOrder $purchaseOrder
    ): void {
        $schedules = $this->getOrderedEtdSchedules($purchaseOrder);

        foreach ($schedules as $schedule) {
            $this->validateEtdScheduleDetails($schedule);
        }
    }
        /**
     * Get selected purchase orders for an allocation document.
     */
    public function getSelectedPurchaseOrders(
        AllocationDocument $document
    ): Collection {
        if ($document->status !== 'Draft') {
            throw new \RuntimeException(
                'Only Draft allocation documents can be previewed.'
            );
        }

        return $document->selectedPurchaseOrders()
            ->with([
                'customer',
                'details.item',
                'etdSchedules.details',
            ])
            ->orderBy('etd')
            ->orderBy('po_number')
            ->get();
    }

        /**
     * Get ETD schedule details ordered by earliest ETD.
     */
    public function getOrderedEtdScheduleDetails(
        PurchaseOrder $purchaseOrder
    ): Collection {
        return \App\Models\PoEtdScheduleDetail::query()
            ->with([
                'item',
                'etdSchedule',
            ])
            ->whereHas('etdSchedule', function ($query) use ($purchaseOrder) {
                $query->where('purchase_order_id', $purchaseOrder->id);
            })
            ->join(
                'po_etd_schedules',
                'po_etd_schedule_details.po_etd_schedule_id',
                '=',
                'po_etd_schedules.id'
            )
            ->orderBy('po_etd_schedules.etd_date')
            ->orderBy('po_etd_schedules.id')
            ->orderBy('po_etd_schedule_details.item_id')
            ->select('po_etd_schedule_details.*')
            ->get();
    }
        /**
     * Get active allocation rules in priority order.
     */
    public function getOrderedAllocationRules(
        AllocationDocument $document
    ): Collection {
        return $document->rules()
            ->where('is_active', true)
            ->orderBy('priority_order')
            ->get();
    }
    /**
     * Validate that ETD schedule detail belongs to the selected PO detail.
     */
    public function validateEtdAllocationLink(
        PurchaseOrderDetail $purchaseOrderDetail,
        int $etdScheduleDetailId
    ): void {
        $etdDetail = \App\Models\PoEtdScheduleDetail::query()
            ->with('etdSchedule')
            ->find($etdScheduleDetailId);

        if (!$etdDetail) {
            throw new \InvalidArgumentException(
                'ETD schedule detail not found.'
            );
        }

        if (
            (int) $etdDetail->item_id !==
            (int) $purchaseOrderDetail->item_id
        ) {
            throw new \InvalidArgumentException(
                'ETD item does not match the purchase order item.'
            );
        }

        if (
            (int) $etdDetail->etdSchedule->purchase_order_id !==
            (int) $purchaseOrderDetail->purchase_order_id
        ) {
            throw new \InvalidArgumentException(
                'ETD schedule does not belong to this purchase order.'
            );
        }
    }
        /**
     * Save allocation detail linked to a specific ETD schedule detail.
     */
    
    
/**
 * Save allocation detail linked to a specific ETD schedule detail.
 *
 * Validates both ETD capacity and the next Priority Rule target.
 */
public function saveAllocationDetail(
    AllocationDocument $document,
    PurchaseOrderDetail $purchaseOrderDetail,
    int $quantity
): \App\Models\AllocationDetail {
    return DB::transaction(function () use ($document, $purchaseOrderDetail, $quantity) {
        $lockedDocument = AllocationDocument::query()
            ->whereKey($document->id)->lockForUpdate()->firstOrFail();

        if ($lockedDocument->status !== 'Draft') {
            throw new \RuntimeException('Only Draft allocation documents can be modified.');
        }
        if ($quantity <= 0) {
            throw new \InvalidArgumentException('Allocation quantity must be greater than zero.');
        }

        $lockedPoDetail = PurchaseOrderDetail::query()
            ->whereKey($purchaseOrderDetail->id)->lockForUpdate()->firstOrFail();

        $isSelected = $lockedDocument->selectedPurchaseOrders()
            ->whereKey($lockedPoDetail->purchase_order_id)->exists();
        if (!$isSelected) {
            throw new \InvalidArgumentException('Purchase Order is not selected in this allocation document.');
        }

        // Priority Rules are advisory guidance, not a hard allocation limit.
        // Production availability and source validation remain the enforcement points.

        // One allocation detail per PO Detail. ETD scheduling is independent.
        return \App\Models\AllocationDetail::updateOrCreate(
            [
                'allocation_document_id' => $lockedDocument->id,
                'purchase_order_detail_id' => $lockedPoDetail->id,
            ],
            [
                'item_id' => $lockedPoDetail->item_id,
                'quantity' => $quantity,
            ]
        );
    });
}


        /**
     * Save production receipt sources for an allocation detail.
     */
    
    /**
     * Save production receipt sources for an allocation detail.
     */
    
    public function saveAllocationSources(
        \App\Models\AllocationDetail $allocationDetail,
        array $selectedSources
    ): void {
        DB::transaction(function () use (
            $allocationDetail,
            $selectedSources
        ) {
            // Lock allocation document before modifying sources.
            $document = AllocationDocument::query()
                ->whereKey($allocationDetail->allocation_document_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($document->status !== 'Draft') {
                throw new \RuntimeException(
                    'Only Draft allocation documents can be modified.'
                );
            }

            // Reload allocation detail after document lock.
            $lockedDetail = \App\Models\AllocationDetail::query()
                ->whereKey($allocationDetail->id)
                ->where('allocation_document_id', $document->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Validate selected production sources.
            $validatedSources = $this->validateManualSources(
                $selectedSources,
                (int) $lockedDetail->quantity,
                (int) $lockedDetail->item_id
            );

            // Replace previous source selections.
            $lockedDetail->sources()->delete();

            foreach ($validatedSources as $source) {
                \App\Models\AllocationSource::create([
                    'allocation_detail_id' => $lockedDetail->id,
                    'production_receipt_detail_id' => $source['receipt_detail_id'],
                    'quantity' => $source['quantity'],
                ]);
            }
        });
    }
    /**
     * Validate production source availability before posting.
     *
     * This method must run inside a database transaction.
     * Production receipt detail rows are locked to prevent
     * concurrent allocations from consuming the same stock.
     */
    public function validateProductionSourcesForPosting(
        AllocationDocument $document
    ): void {
        if ($document->status !== 'Draft') {
            throw new \RuntimeException(
                'Only Draft allocation documents can be posted.'
            );
        }

        $details = $document->details()
            ->with('sources')
            ->get();

        if ($details->isEmpty()) {
            throw new \InvalidArgumentException(
                'Allocation document has no details.'
            );
        }

        $requestedBySource = [];

        foreach ($details as $allocationDetail) {
            $sources = $allocationDetail->sources;

            if ($sources->isEmpty()) {
                throw new \InvalidArgumentException(
                    "Allocation detail ID {$allocationDetail->id} has no production sources."
                );
            }

            $detailSourceTotal = 0;

            foreach ($sources as $source) {
                $receiptDetailId = (int) $source->production_receipt_detail_id;
                $quantity = (int) $source->quantity;

                if ($quantity <= 0) {
                    throw new \InvalidArgumentException(
                        "Invalid source quantity for receipt detail ID {$receiptDetailId}."
                    );
                }

                if (isset($requestedBySource[$receiptDetailId])) {
                    $requestedBySource[$receiptDetailId]['quantity'] += $quantity;
                } else {
                    $requestedBySource[$receiptDetailId] = [
                        'quantity' => $quantity,
                        'item_id' => (int) $allocationDetail->item_id,
                    ];
                }

                if (
                    $requestedBySource[$receiptDetailId]['item_id']
                    !== (int) $allocationDetail->item_id
                ) {
                    throw new \InvalidArgumentException(
                        "Production source ID {$receiptDetailId} is linked to different items."
                    );
                }

                $detailSourceTotal += $quantity;
            }

            if ($detailSourceTotal !== (int) $allocationDetail->quantity) {
                throw new \InvalidArgumentException(
                    "Allocation detail ID {$allocationDetail->id}: source total does not match allocation quantity."
                );
            }
        }

        $receiptDetailIds = array_keys($requestedBySource);

        sort($receiptDetailIds);

        // Lock production receipt details in consistent ID order.
        $receiptDetails = ProductionReceiptDetail::query()
            ->with('productionReceipt')
            ->whereIn('id', $receiptDetailIds)
            ->orderBy('id')
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        // Check that every source still exists and belongs to a Posted receipt.
        foreach ($requestedBySource as $receiptDetailId => $requested) {
            $receiptDetail = $receiptDetails->get($receiptDetailId);

            if (!$receiptDetail) {
                throw new \InvalidArgumentException(
                    "Production source ID {$receiptDetailId} no longer exists."
                );
            }

            if (
                $receiptDetail->productionReceipt->status !== 'Posted'
            ) {
                throw new \InvalidArgumentException(
                    "Production source ID {$receiptDetailId} is not from a Posted receipt."
                );
            }

            if (
                (int) $receiptDetail->item_id !== $requested['item_id']
            ) {
                throw new \InvalidArgumentException(
                    "Production source ID {$receiptDetailId} belongs to a different item."
                );
            }
        }

        // Read existing Posted allocations using a locking read.
        $postedSources = DB::table('allocation_sources')
            ->join(
                'allocation_details',
                'allocation_sources.allocation_detail_id',
                '=',
                'allocation_details.id'
            )
            ->join(
                'allocation_documents',
                'allocation_details.allocation_document_id',
                '=',
                'allocation_documents.id'
            )
            ->whereIn(
                'allocation_sources.production_receipt_detail_id',
                $receiptDetailIds
            )
            ->where('allocation_documents.status', 'Posted')
            ->select(
                'allocation_sources.production_receipt_detail_id',
                'allocation_sources.quantity'
            )
            ->lockForUpdate()
            ->get()
            ->groupBy('production_receipt_detail_id');

        foreach ($requestedBySource as $receiptDetailId => $requested) {
            $receiptDetail = $receiptDetails->get($receiptDetailId);

            $alreadyAllocated = (int) (
                $postedSources->get($receiptDetailId, collect())
                    ->sum('quantity')
            );

            $availableQuantity = max(
                0,
                (int) $receiptDetail->quantity - $alreadyAllocated
            );

            if ($requested['quantity'] > $availableQuantity) {
                throw new \InvalidArgumentException(
                    "Production source ID {$receiptDetailId}: requested quantity ({$requested['quantity']}) exceeds current available quantity ({$availableQuantity})."
                );
            }
        }
    }


    /**
     * Persist manual PO Status inputs as Draft allocation details and FIFO sources.
     *
     * This operation does not consume production. Only Posted allocations reduce
     * available production. All changes (PO links, details and sources) are atomic.
     */
    public function saveManualAllocations(
        AllocationDocument $document,
        int $articleId,
        array $purchaseOrderIds,
        array $manualAllocations
    ): AllocationDocument {
        return DB::transaction(function () use (
            $document,
            $articleId,
            $purchaseOrderIds,
            $manualAllocations
        ) {
            $lockedDocument = AllocationDocument::query()
                ->whereKey($document->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedDocument->status !== 'Draft') {
                throw new \RuntimeException(
                    'Only Draft allocation documents can be modified.'
                );
            }

            if ($articleId <= 0) {
                throw new \InvalidArgumentException(
                    'Select an Article before saving allocation.'
                );
            }

            $purchaseOrderIds = array_values(array_unique(array_filter(
                array_map('intval', $purchaseOrderIds),
                fn ($id) => $id > 0
            )));

            if (empty($purchaseOrderIds)) {
                throw new \InvalidArgumentException(
                    'No Purchase Orders found for the selected Article.'
                );
            }

            // Lock and verify every PO passed by PO Status.
            $purchaseOrders = PurchaseOrder::query()
                ->whereIn('id', $purchaseOrderIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            if ($purchaseOrders->count() !== count($purchaseOrderIds)) {
                throw new \InvalidArgumentException(
                    'One or more Purchase Orders no longer exist.'
                );
            }

            
            // Load only PO details belonging to the selected Article and the POs
            // currently shown by PO Status.
            $poDetails = PurchaseOrderDetail::query()
                ->whereIn('purchase_order_id', $purchaseOrderIds)
                ->whereHas('item', fn ($query) =>
                    $query->where('article_id', $articleId)
                )
                ->with(['item', 'purchaseOrder'])
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                // Keep the same PO order shown in PO Status (ETD, then PO number).
                ->sortBy(function ($detail) use ($purchaseOrderIds) {
                    $poPosition = array_search(
                        (int) $detail->purchase_order_id,
                        $purchaseOrderIds,
                        true
                    );

                    return sprintf('%05d-%010d', $poPosition === false ? 99999 : $poPosition, $detail->id);
                })
                ->values()
                ->keyBy('id');

            if ($poDetails->isEmpty()) {
                throw new \InvalidArgumentException(
                    'No PO Detail belongs to the selected Article.'
                );
            }

            // Normalize and validate the submitted quantities.
            $requested = [];
            foreach ($manualAllocations as $detailId => $rawQuantity) {
                $quantity = (int) $rawQuantity;

                if ($quantity < 0) {
                    throw new \InvalidArgumentException(
                        "Allocation quantity for PO Detail {$detailId} cannot be negative."
                    );
                }

                if ($quantity === 0) {
                    continue;
                }

                $detailId = (int) $detailId;
                if (!$poDetails->has($detailId)) {
                    throw new \InvalidArgumentException(
                        "PO Detail ID {$detailId} does not belong to the selected Article and Purchase Orders."
                    );
                }

                $po = $purchaseOrders->get(
                    (int) $poDetails->get($detailId)->purchase_order_id
                );
                if (!$po || $po->status !== 'Confirmed') {
                    throw new \InvalidArgumentException(
                        'Only Confirmed Purchase Orders can receive allocation.'
                    );
                }

                $requested[$detailId] = $quantity;
            }

            if (empty($requested)) {
                throw new \InvalidArgumentException(
                    'Enter at least one New Allocation quantity before saving.'
                );
            }

            // Hard limit: Posted allocations plus this Draft request cannot exceed PO quantity.
            $this->validateOrderQuantities($requested, $poDetails, (int) $lockedDocument->id);

            // Priority targets are advisory only. Quantities may exceed the next
            // target or continue after all targets are completed. Production
            // availability remains a hard validation below.

            // One shared FIFO pool prevents multiple POs of the same item/size
            // from being assigned the same production receipt quantity.
            $itemIds = $poDetails->whereIn('id', array_keys($requested))
                ->pluck('item_id')
                ->map(fn ($id) => (int) $id)
                ->unique()
                ->values()
                ->all();

            $pool = $this->buildSharedProductionPool($itemIds);

            // Build every FIFO allocation plan first. Do not write any detail/source
            // until all requested quantities have passed the production check.
            $allocationPlans = [];
            $productionErrors = [];

            foreach ($requested as $detailId => $quantity) {
                $poDetail = $poDetails->get($detailId);
                $itemId = (int) $poDetail->item_id;

                $allocation = $this->allocateFromSharedPool(
                    $pool,
                    $itemId,
                    $quantity
                );

                if ($allocation['shortage_quantity'] > 0) {
                    $poNumber = $poDetail->purchaseOrder?->po_number ?? 'PO tidak diketahui';
                    $item = $poDetail->item;
                    $itemCode = $item?->item_code ?? 'Item tidak diketahui';
                    $size = $item?->size;
                    $itemLabel = $itemCode . ($size !== null && $size !== '' ? ' / Size ' . $size : '');

                    $productionErrors[] = sprintf(
                        '%s — %s: kekurangan produksi %s pasang.',
                        $poNumber,
                        $itemLabel,
                        number_format((int) $allocation['shortage_quantity'], 0, ',', '.')
                    );

                    continue;
                }

                $allocationPlans[$detailId] = [
                    'item_id' => $itemId,
                    'quantity' => $quantity,
                    'sources' => $allocation['sources'],
                ];
            }

            if (!empty($productionErrors)) {
                throw new \InvalidArgumentException(
                    "Alokasi tidak dapat disimpan karena produksi tersedia tidak mencukupi:\n- "
                    . implode("\n- ", $productionErrors)
                    . "\n\nKurangi jumlah alokasi sesuai kekurangan di atas, atau tunggu hasil produksi tambahan berstatus Posted."
                );
            }

            foreach ($allocationPlans as $detailId => $plan) {
                $allocationDetail = \App\Models\AllocationDetail::query()
                    ->updateOrCreate(
                        [
                            'allocation_document_id' => $lockedDocument->id,
                            'purchase_order_detail_id' => $detailId,
                        ],
                        [
                            'item_id' => $plan['item_id'],
                            'quantity' => $plan['quantity'],
                        ]
                    );

                // Replace the Draft source recommendation for this detail.
                $allocationDetail->sources()->delete();

                foreach ($plan['sources'] as $source) {
                    \App\Models\AllocationSource::create([
                        'allocation_detail_id' => $allocationDetail->id,
                        'production_receipt_detail_id' => $source['receipt_detail_id'],
                        'quantity' => $source['quantity'],
                    ]);
                }
            }

            // Clear saved Draft details in this Article/PO scope when the user
            // removed their input. Details belonging to other Articles remain.
            $staleDetails = \App\Models\AllocationDetail::query()
                ->where('allocation_document_id', $lockedDocument->id)
                ->whereIn('purchase_order_detail_id', $poDetails->keys())
                ->whereNotIn('purchase_order_detail_id', array_keys($requested))
                ->get();

            foreach ($staleDetails as $staleDetail) {
                $staleDetail->sources()->delete();
                $staleDetail->delete();
            }

            // Preserve previously saved Article scopes while automatically
            // associating all POs currently included in this Article's PO Status.
            $existingPoIds = $lockedDocument->selectedPurchaseOrders()
                ->pluck('purchase_orders.id')
                ->map(fn ($id) => (int) $id)
                ->all();

            $confirmedPurchaseOrderIds = $purchaseOrders
                ->filter(fn ($purchaseOrder) => $purchaseOrder->status === 'Confirmed')
                ->keys()
                ->map(fn ($id) => (int) $id)
                ->all();

            $lockedDocument->selectedPurchaseOrders()->sync(
                array_values(array_unique(array_merge(
                    $existingPoIds,
                    $confirmedPurchaseOrderIds
                )))
            );

            return $lockedDocument->fresh([
                'details.sources',
                'details.purchaseOrderDetail',
                'selectedPurchaseOrders',
            ]);
        });
    }

    /**
     * Ensure the current allocation plus all previously Posted allocations
     * never exceeds the ordered quantity on each PO Detail.
     * Must run inside a transaction after the PO Detail rows are locked.
     */
    protected function validateOrderQuantities(
        array $quantityByPoDetail,
        $lockedPoDetails,
        int $currentDocumentId
    ): void {
        if (empty($quantityByPoDetail)) {
            return;
        }

        $poDetailIds = array_map('intval', array_keys($quantityByPoDetail));

        $postedQuantities = DB::table('allocation_details')
            ->join(
                'allocation_documents',
                'allocation_details.allocation_document_id',
                '=',
                'allocation_documents.id'
            )
            ->whereIn('allocation_details.purchase_order_detail_id', $poDetailIds)
            ->where('allocation_documents.status', 'Posted')
            ->where('allocation_documents.id', '<>', $currentDocumentId)
            ->select(
                'allocation_details.purchase_order_detail_id',
                DB::raw('SUM(allocation_details.quantity) as posted_quantity')
            )
            ->groupBy('allocation_details.purchase_order_detail_id')
            ->get()
            ->keyBy('purchase_order_detail_id');

        $errors = [];

        foreach ($quantityByPoDetail as $poDetailId => $currentQuantity) {
            $poDetail = $lockedPoDetails->get((int) $poDetailId);

            if (!$poDetail) {
                continue;
            }

            $orderedQuantity = (int) $poDetail->quantity;
            $alreadyPosted = (int) ($postedQuantities->get((int) $poDetailId)?->posted_quantity ?? 0);
            $totalAfterPosting = $alreadyPosted + (int) $currentQuantity;

            if ($totalAfterPosting > $orderedQuantity) {
                $poNumber = $poDetail->purchaseOrder?->po_number ?? 'PO tidak diketahui';
                $item = $poDetail->item;
                $itemCode = $item?->item_code ?? 'Item tidak diketahui';
                $size = $item?->size;
                $itemLabel = $itemCode . ($size !== null && $size !== '' ? ' / Size ' . $size : '');
                $excess = $totalAfterPosting - $orderedQuantity;

                $errors[] = sprintf(
                    '%s — %s: quantity order %s pasang, sudah Posted %s pasang, alokasi saat ini %s pasang. Melebihi order sebanyak %s pasang.',
                    $poNumber,
                    $itemLabel,
                    number_format($orderedQuantity, 0, ',', '.'),
                    number_format($alreadyPosted, 0, ',', '.'),
                    number_format((int) $currentQuantity, 0, ',', '.'),
                    number_format($excess, 0, ',', '.')
                );
            }
        }

        if (!empty($errors)) {
            throw new \InvalidArgumentException(
                "Alokasi tidak dapat dilanjutkan karena melebihi quantity order:\n- "
                . implode("\n- ", $errors)
                . "\n\nKurangi quantity alokasi agar total seluruh Allocation berstatus Posted tidak melebihi quantity pada Purchase Order."
            );
        }
    }


    /**
     * Build a summary scoped strictly to one Allocation Document.
     *
     * Previous Posted quantities are shown separately for context.
     * Production source balances are calculated from the same receipt rows
     * referenced by this document, not from the global WMS production pool.
     */
    public function getAllocationDocumentSummary(AllocationDocument $document): array
    {
        $documentId = (int) $document->id;

        $previousPosted = DB::table('allocation_details as prior_ad')
            ->join('allocation_documents as prior_doc', 'prior_ad.allocation_document_id', '=', 'prior_doc.id')
            ->where('prior_doc.status', 'Posted')
            ->where('prior_doc.id', '<>', $documentId)
            ->select('prior_ad.purchase_order_detail_id')
            ->selectRaw('SUM(prior_ad.quantity) as previous_posted_quantity')
            ->groupBy('prior_ad.purchase_order_detail_id');

        $details = DB::table('purchase_order_details as pod')
            ->join('purchase_orders as po', 'pod.purchase_order_id', '=', 'po.id')
            ->join('allocation_document_purchase_orders as selected_po', 'po.id', '=', 'selected_po.purchase_order_id')
            ->join('items as i', 'pod.item_id', '=', 'i.id')
            ->leftJoin('articles as a', 'i.article_id', '=', 'a.id')
            ->leftJoin('article_names as an', 'a.article_name_id', '=', 'an.id')
            ->leftJoin('article_colours as ac', 'i.article_colour_id', '=', 'ac.id')
            ->leftJoin('allocation_details as ad', function ($join) use ($documentId) {
                $join->on('ad.purchase_order_detail_id', '=', 'pod.id')
                    ->where('ad.allocation_document_id', '=', $documentId);
            })
            ->leftJoinSub($previousPosted, 'previous_posted', function ($join) {
                $join->on('pod.id', '=', 'previous_posted.purchase_order_detail_id');
            })
            ->where('selected_po.allocation_document_id', $documentId)
            ->select([
                'ad.id as allocation_detail_id',
                'pod.id as purchase_order_detail_id',
                'po.id as purchase_order_id',
                'po.po_number',
                'po.po_category',
                'po.etd',
                'i.id as item_id',
                'i.item_code',
                'i.size',
                'a.article_no',
                'an.article_name',
                'ac.colour_name',
                'ac.colour_code',
                'pod.quantity as order_quantity',
            ])
            ->selectRaw('COALESCE(ad.quantity, 0) as current_allocation_quantity')
            ->selectRaw('COALESCE(previous_posted.previous_posted_quantity, 0) as previous_posted_quantity')
            ->orderBy('po.po_number')
            ->orderBy('a.article_no')
            ->orderBy('ac.colour_name')
            ->orderByRaw('CAST(i.size AS UNSIGNED)')
            ->get()
            ->map(function ($row) use ($document) {
                $order = (int) $row->order_quantity;
                $previous = (int) $row->previous_posted_quantity;
                $current = (int) $row->current_allocation_quantity;
                $effectiveCurrent = in_array($document->status, ['Draft', 'Posted'], true)
                    ? $current
                    : 0;
                $remaining = max(0, $order - $previous - $effectiveCurrent);

                $row->order_quantity = $order;
                $row->previous_posted_quantity = $previous;
                $row->current_allocation_quantity = $current;
                $row->effective_current_quantity = $effectiveCurrent;
                $row->total_after_current_document = $previous + $effectiveCurrent;
                $row->remaining_order_quantity = $remaining;
                $row->fulfillment_percentage = $order > 0
                    ? round((($previous + $current) / $order) * 100, 1)
                    : 0;

                return $row;
            });

        $currentSources = DB::table('allocation_sources as als')
            ->join('allocation_details as source_ad', 'als.allocation_detail_id', '=', 'source_ad.id')
            ->where('source_ad.allocation_document_id', $documentId)
            ->select('als.production_receipt_detail_id')
            ->selectRaw('SUM(als.quantity) as document_source_quantity')
            ->groupBy('als.production_receipt_detail_id');

        $postedSourceTotals = DB::table('allocation_sources as posted_als')
            ->join('allocation_details as posted_ad', 'posted_als.allocation_detail_id', '=', 'posted_ad.id')
            ->join('allocation_documents as posted_doc', 'posted_ad.allocation_document_id', '=', 'posted_doc.id')
            ->where('posted_doc.status', 'Posted')
            ->select('posted_als.production_receipt_detail_id')
            ->selectRaw('SUM(posted_als.quantity) as posted_source_quantity')
            ->groupBy('posted_als.production_receipt_detail_id');

        $sources = DB::table('production_receipt_details as prd')
            ->joinSub($currentSources, 'current_sources', function ($join) {
                $join->on('prd.id', '=', 'current_sources.production_receipt_detail_id');
            })
            ->join('production_receipts as pr', 'prd.production_receipt_id', '=', 'pr.id')
            ->leftJoin('items as source_item', 'prd.item_id', '=', 'source_item.id')
            ->leftJoin('articles as source_article', 'source_item.article_id', '=', 'source_article.id')
            ->leftJoin('article_names as source_article_name', 'source_article.article_name_id', '=', 'source_article_name.id')
            ->leftJoin('article_colours as source_colour', 'source_item.article_colour_id', '=', 'source_colour.id')
            ->leftJoin('locations as loc', 'pr.location_id', '=', 'loc.id')
            ->leftJoinSub($postedSourceTotals, 'posted_sources', function ($join) {
                $join->on('prd.id', '=', 'posted_sources.production_receipt_detail_id');
            })
            ->where('pr.status', 'Posted')
            ->where('prd.quantity', '>', 0)
            ->select([
                'prd.id as receipt_detail_id',
                'prd.item_id',
                'source_item.item_code',
                'source_item.size',
                'source_article.article_no',
                'source_article_name.article_name',
                'source_colour.colour_name',
                'source_colour.colour_code',
                'pr.receipt_number',
                'pr.production_date',
                'pr.hour_period',
                'pr.line_name',
                'pr.lori_number',
                'loc.location_name',
            ])
            ->selectRaw('prd.quantity as receipt_quantity')
            ->selectRaw('current_sources.document_source_quantity')
            ->selectRaw('COALESCE(posted_sources.posted_source_quantity, 0) as posted_source_quantity')
            ->selectRaw('GREATEST(prd.quantity - COALESCE(posted_sources.posted_source_quantity, 0), 0) as available_quantity')
            ->orderBy('pr.production_date')
            ->orderBy('pr.hour_period')
            ->orderBy('pr.receipt_number')
            ->get()
            ->map(function ($row) use ($document) {
                $row->receipt_quantity = (int) $row->receipt_quantity;
                $row->document_source_quantity = (int) $row->document_source_quantity;
                $row->posted_source_quantity = (int) $row->posted_source_quantity;
                $row->available_quantity = (int) $row->available_quantity;

                // For a Draft, this document has not consumed the source yet.
                // For Posted, available_quantity already includes this document's consumption.
                $row->draft_source_shortage = $document->status === 'Draft'
                    ? max(0, $row->document_source_quantity - $row->available_quantity)
                    : 0;

                return $row;
            });

        $orderQuantity = (int) $details->sum('order_quantity');
        $previousPostedQuantity = (int) $details->sum('previous_posted_quantity');
        $currentAllocationQuantity = (int) $details->sum('current_allocation_quantity');
        $effectiveCurrentQuantity = (int) $details->sum('effective_current_quantity');
        $remainingOrderQuantity = (int) $details->sum('remaining_order_quantity');
        $sourceAllocationQuantity = (int) $sources->sum('document_source_quantity');
        $sourceAvailableQuantity = (int) $sources->sum('available_quantity');

        $orderExceededRows = $details->filter(function ($row) {
            return $row->total_after_current_document > $row->order_quantity;
        })->values();

        $sourceShortageRows = $sources->filter(function ($row) {
            return $row->draft_source_shortage > 0;
        })->values();

        return [
            'document' => $document,
            'kpis' => [
                'article_count' => $details->pluck('article_no')->filter()->unique()->count(),
                'po_count' => $details->pluck('purchase_order_id')->unique()->count(),
                'order_quantity' => $orderQuantity,
                'previous_posted_quantity' => $previousPostedQuantity,
                'current_allocation_quantity' => $currentAllocationQuantity,
                'remaining_order_quantity' => $remainingOrderQuantity,
                'source_allocation_quantity' => $sourceAllocationQuantity,
                'source_available_quantity' => $sourceAvailableQuantity,
                'fulfillment_percentage' => $orderQuantity > 0
                    ? round((($previousPostedQuantity + $effectiveCurrentQuantity) / $orderQuantity) * 100, 1)
                    : 0,
            ],
            'details' => $details,
            'sources' => $sources,
            'validations' => [
                'order_exceeded' => $orderExceededRows,
                'source_shortage' => $sourceShortageRows,
            ],
        ];
    }

    /**
     * Post an allocation document.
     *
     * All validations and status changes are performed
     * inside one database transaction.
     */
    public function postAllocation(AllocationDocument $document): AllocationDocument
    {
        return DB::transaction(function () use ($document) {
            $lockedDocument = AllocationDocument::query()
                ->whereKey($document->id)->lockForUpdate()->firstOrFail();
            if ($lockedDocument->status !== 'Draft') {
                throw new \RuntimeException('Only Draft allocation documents can be posted.');
            }

            $details = $lockedDocument->details()
                ->with(['purchaseOrderDetail.purchaseOrder', 'sources'])
                ->orderBy('purchase_order_detail_id')->orderBy('id')->get();
            if ($details->isEmpty()) {
                throw new \InvalidArgumentException('Allocation document has no details.');
            }

            $selectedPoIds = $lockedDocument->selectedPurchaseOrders()
                ->pluck('purchase_orders.id')->map(fn ($id) => (int) $id)->all();
            if (empty($selectedPoIds)) {
                throw new \InvalidArgumentException('No Purchase Orders selected.');
            }

            $lockedPurchaseOrders = PurchaseOrder::query()
                ->whereIn('id', $selectedPoIds)->orderBy('id')->lockForUpdate()
                ->get()->keyBy('id');
            if ($lockedPurchaseOrders->count() !== count($selectedPoIds)) {
                throw new \InvalidArgumentException('One or more selected Purchase Orders no longer exist.');
            }
            foreach ($lockedPurchaseOrders as $purchaseOrder) {
                if ($purchaseOrder->status !== 'Confirmed') {
                    throw new \InvalidArgumentException("Purchase Order {$purchaseOrder->po_number} is not Confirmed.");
                }
            }

            // Allocation is grouped by PO Detail only; no ETD dependency.
            $quantityByPoDetail = [];
            foreach ($details as $allocationDetail) {
                $poDetail = $allocationDetail->purchaseOrderDetail;
                if (!$poDetail) {
                    throw new \InvalidArgumentException("Allocation detail ID {$allocationDetail->id} has an invalid PO Detail reference.");
                }
                if ((int) $allocationDetail->item_id !== (int) $poDetail->item_id) {
                    throw new \InvalidArgumentException("Allocation detail ID {$allocationDetail->id}: Item does not match between Allocation Detail and PO Detail.");
                }
                if (!in_array((int) $poDetail->purchase_order_id, $selectedPoIds, true)) {
                    throw new \InvalidArgumentException("PO Detail ID {$poDetail->id} belongs to a PO that is not selected.");
                }
                $quantity = (int) $allocationDetail->quantity;
                if ($quantity <= 0) {
                    throw new \InvalidArgumentException("Allocation detail ID {$allocationDetail->id} must have a quantity greater than zero.");
                }
                $id = (int) $poDetail->id;
                $quantityByPoDetail[$id] = ($quantityByPoDetail[$id] ?? 0) + $quantity;
            }

            $poDetailIds = array_keys($quantityByPoDetail);
            sort($poDetailIds);
            $lockedPoDetails = PurchaseOrderDetail::query()
                ->whereIn('id', $poDetailIds)->orderBy('id')->lockForUpdate()
                ->get()->keyBy('id');
            if ($lockedPoDetails->count() !== count($poDetailIds)) {
                throw new \InvalidArgumentException('One or more Purchase Order Details no longer exist.');
            }

            $lockedPoDetails->load(['purchaseOrder', 'item']);
            $this->validateOrderQuantities(
                $quantityByPoDetail,
                $lockedPoDetails,
                (int) $lockedDocument->id
            );

            // Priority targets are advisory only. Posting is not blocked when
            // an allocation exceeds the next target or all targets are complete.
            // Production-source availability remains a hard validation below.

            // Validate production source availability before posting.
            $this->validateProductionSourcesForPosting($lockedDocument);

            $previousStatus = $lockedDocument->status;

            $lockedDocument->update([
                'status' => 'Posted',
                'posted_by' => auth()->id(),
                'posted_at' => now(),
            ]);

            // Allocation Posted adds stock to Ready to Inspection.
            // The source-keyed ledger sync is idempotent within this transaction.
            app(\App\Services\StockLedgerService::class)
                ->syncPostedAllocation($lockedDocument);

            DB::table('allocation_audits')->insert([
                'allocation_document_id' => $lockedDocument->id,
                'action' => 'Posted',
                'old_value' => $previousStatus,
                'new_value' => 'Posted',
                'reason' => null,
                'user_id' => auth()->id(),
                'created_at' => now(),
            ]);

            return $lockedDocument->fresh(['details', 'rules', 'selectedPurchaseOrders']);
        });
    }

    /**
     * Reverse a posted allocation document.
     *
     * Reversal preserves transaction history and releases
     * the production quantities for future allocations.
     */
    
    /**
     * Reverse a posted allocation document.
     *
     * Reversal preserves transaction history and releases
     * production quantities for future allocations.
     */
    public function reverseAllocation(
        AllocationDocument $document,
        string $reason
    ): AllocationDocument {
        $reason = trim($reason);

        if ($reason === '') {
            throw new \InvalidArgumentException(
                'Reversal reason is required.'
            );
        }

        return DB::transaction(function () use ($document, $reason) {

            // Lock allocation document.
            $lockedDocument = AllocationDocument::query()
                ->whereKey($document->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedDocument->status !== 'Posted') {
                throw new \RuntimeException(
                    'Only Posted allocation documents can be reversed.'
                );
            }

            // Get related PO Detail IDs.
            $purchaseOrderDetailIds = $lockedDocument->details()
                ->pluck('purchase_order_detail_id')
                ->unique()
                ->values()
                ->all();

            if (empty($purchaseOrderDetailIds)) {
                throw new \InvalidArgumentException(
                    'Allocation document has no details.'
                );
            }


            $lockedPoDetails = PurchaseOrderDetail::query()
                ->whereIn('id', $purchaseOrderDetailIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($lockedPoDetails->count() !== count($purchaseOrderDetailIds)) {
                throw new \InvalidArgumentException(
                    'One or more Purchase Order Details no longer exist.'
                );
            }


            // Prevent reversal if a newer Posted allocation
            // exists for any of the same PO Details.
            $hasNewerPostedAllocation = DB::table(
                'allocation_details as current_details'
            )
                ->join(
                    'allocation_documents as current_documents',
                    'current_details.allocation_document_id',
                    '=',
                    'current_documents.id'
                )
                ->join(
                    'allocation_details as newer_details',
                    'current_details.purchase_order_detail_id',
                    '=',
                    'newer_details.purchase_order_detail_id'
                )
                ->join(
                    'allocation_documents as newer_documents',
                    'newer_details.allocation_document_id',
                    '=',
                    'newer_documents.id'
                )
                ->whereIn(
                    'current_details.purchase_order_detail_id',
                    $purchaseOrderDetailIds
                )
                ->where('current_documents.id', $lockedDocument->id)
                ->where('newer_documents.status', 'Posted')
                ->where(function ($query) use ($lockedDocument) {
                    $query->where(
                        'newer_documents.posted_at',
                        '>',
                        $lockedDocument->posted_at
                    )->orWhere(function ($subQuery) use ($lockedDocument) {
                        $subQuery->where(
                            'newer_documents.posted_at',
                            '=',
                            $lockedDocument->posted_at
                        )->where(
                            'newer_documents.id',
                            '>',
                            $lockedDocument->id
                        );
                    });
                })
                ->exists();

            if ($hasNewerPostedAllocation) {
                throw new \RuntimeException(
                    'Cannot reverse this allocation. A newer Posted allocation document must be reversed first.'
                );
            }

            // Preserve details and sources.
            // Only change the document status and reversal audit fields.
            $previousStatus = $lockedDocument->status;

            $lockedDocument->update([
                'status' => 'Reversed',
                'reversed_by' => auth()->id(),
                'reversed_at' => now(),
                'reversal_reason' => $reason,
            ]);

            DB::table('allocation_audits')->insert([
                'allocation_document_id' => $lockedDocument->id,
                'action' => 'Reversed',
                'old_value' => $previousStatus,
                'new_value' => 'Reversed',
                'reason' => $reason,
                'user_id' => auth()->id(),
                'created_at' => now(),
            ]);

            return $lockedDocument->fresh([
                'details.sources',
                'rules',
                'selectedPurchaseOrders',
                'createdBy',
                'postedBy',
                'reversedBy',
            ]);
        });
    }

    /**
     * Logically delete an allocation document without removing its history.
     *
     * Draft: any authenticated user may delete; reason is optional.
     * Posted/Reversed: Admin only; reason is mandatory.
     *
     * A Posted document can only be deleted after newer Posted documents
     * sharing its PO details or production receipt sources are handled first.
     */
    public function deleteAllocation(
        AllocationDocument $document,
        ?string $reason = null
    ): AllocationDocument {
        $reason = trim((string) $reason);
        $user = auth()->user();

        if (!$user) {
            throw new \RuntimeException('Authentication is required to delete an allocation.');
        }

        return DB::transaction(function () use ($document, $reason, $user) {
            $lockedDocument = AllocationDocument::query()
                ->whereKey($document->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedDocument->status === 'Deleted') {
                throw new \RuntimeException('This allocation document has already been deleted.');
            }

            $oldStatus = $lockedDocument->status;

            if ($oldStatus === 'Draft') {
                // Draft deletion is available to authenticated User and Admin.
            } elseif (in_array($oldStatus, ['Posted', 'Reversed'], true)) {
                if (!$user->isAdmin()) {
                    throw new \RuntimeException(
                        'Only Admin can delete Posted or Reversed allocation documents.'
                    );
                }

                if ($reason === '') {
                    throw new \InvalidArgumentException(
                        'Deletion reason is required for Posted or Reversed allocations.'
                    );
                }
            } else {
                throw new \RuntimeException('Unsupported allocation status for deletion.');
            }

            if ($oldStatus === 'Posted') {
                $poDetailIds = $lockedDocument->details()
                    ->orderBy('purchase_order_detail_id')
                    ->pluck('purchase_order_detail_id')
                    ->unique()
                    ->values()
                    ->all();

                $receiptDetailIds = DB::table('allocation_sources as current_sources')
                    ->join(
                        'allocation_details as current_details',
                        'current_sources.allocation_detail_id',
                        '=',
                        'current_details.id'
                    )
                    ->where('current_details.allocation_document_id', $lockedDocument->id)
                    ->pluck('current_sources.production_receipt_detail_id')
                    ->unique()
                    ->values()
                    ->all();

                // Lock PO detail rows in a stable order before checking dependencies.
                if (!empty($poDetailIds)) {
                    $lockedPoDetails = PurchaseOrderDetail::query()
                        ->whereIn('id', $poDetailIds)
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get();

                    if ($lockedPoDetails->count() !== count($poDetailIds)) {
                        throw new \RuntimeException(
                            'One or more Purchase Order Details no longer exist.'
                        );
                    }

                    $hasNewerPostedPoAllocation = DB::table('allocation_details as current_details')
                        ->join(
                            'allocation_documents as current_documents',
                            'current_details.allocation_document_id',
                            '=',
                            'current_documents.id'
                        )
                        ->join(
                            'allocation_details as newer_details',
                            'current_details.purchase_order_detail_id',
                            '=',
                            'newer_details.purchase_order_detail_id'
                        )
                        ->join(
                            'allocation_documents as newer_documents',
                            'newer_details.allocation_document_id',
                            '=',
                            'newer_documents.id'
                        )
                        ->where('current_documents.id', $lockedDocument->id)
                        ->where('newer_documents.status', 'Posted')
                        ->where('newer_documents.id', '!=', $lockedDocument->id)
                        ->where(function ($query) use ($lockedDocument) {
                            $query->where(
                                'newer_documents.posted_at',
                                '>',
                                $lockedDocument->posted_at
                            )->orWhere(function ($subQuery) use ($lockedDocument) {
                                $subQuery->where(
                                    'newer_documents.posted_at',
                                    '=',
                                    $lockedDocument->posted_at
                                )->where(
                                    'newer_documents.id',
                                    '>',
                                    $lockedDocument->id
                                );
                            });
                        })
                        ->exists();

                    if ($hasNewerPostedPoAllocation) {
                        throw new \RuntimeException(
                            'Cannot delete this Posted allocation. A newer Posted allocation for the same PO Detail must be reversed or deleted first.'
                        );
                    }
                }

                // Also protect later transactions that consumed any of the same production source rows.
                if (!empty($receiptDetailIds)) {
                    $hasNewerPostedSourceAllocation = DB::table('allocation_sources as current_sources')
                        ->join(
                            'allocation_details as current_details',
                            'current_sources.allocation_detail_id',
                            '=',
                            'current_details.id'
                        )
                        ->join(
                            'allocation_documents as current_documents',
                            'current_details.allocation_document_id',
                            '=',
                            'current_documents.id'
                        )
                        ->join(
                            'allocation_sources as newer_sources',
                            'current_sources.production_receipt_detail_id',
                            '=',
                            'newer_sources.production_receipt_detail_id'
                        )
                        ->join(
                            'allocation_details as newer_details',
                            'newer_sources.allocation_detail_id',
                            '=',
                            'newer_details.id'
                        )
                        ->join(
                            'allocation_documents as newer_documents',
                            'newer_details.allocation_document_id',
                            '=',
                            'newer_documents.id'
                        )
                        ->where('current_documents.id', $lockedDocument->id)
                        ->where('newer_documents.status', 'Posted')
                        ->where('newer_documents.id', '!=', $lockedDocument->id)
                        ->whereIn('current_sources.production_receipt_detail_id', $receiptDetailIds)
                        ->where(function ($query) use ($lockedDocument) {
                            $query->where(
                                'newer_documents.posted_at',
                                '>',
                                $lockedDocument->posted_at
                            )->orWhere(function ($subQuery) use ($lockedDocument) {
                                $subQuery->where(
                                    'newer_documents.posted_at',
                                    '=',
                                    $lockedDocument->posted_at
                                )->where(
                                    'newer_documents.id',
                                    '>',
                                    $lockedDocument->id
                                );
                            });
                        })
                        ->exists();

                    if ($hasNewerPostedSourceAllocation) {
                        throw new \RuntimeException(
                            'Cannot delete this Posted allocation. A newer Posted allocation using the same production source must be reversed or deleted first.'
                        );
                    }
                }
            }

            $lockedDocument->update([
                'status' => 'Deleted',
                'deleted_by' => $user->id,
                'deleted_at' => now(),
                'deletion_reason' => $reason !== '' ? $reason : null,
            ]);

            DB::table('allocation_audits')->insert([
                'allocation_document_id' => $lockedDocument->id,
                'action' => 'Deleted',
                'old_value' => $oldStatus,
                'new_value' => 'Deleted',
                'reason' => $reason !== '' ? $reason : null,
                'user_id' => $user->id,
                'created_at' => now(),
            ]);

            return $lockedDocument->fresh([
                'details.sources',
                'rules',
                'selectedPurchaseOrders',
                'createdBy',
                'postedBy',
                'reversedBy',
                'deletedBy',
            ]);
        });
    }
    public function permanentlyDeleteAllocation(
        AllocationDocument $document
    ): void {
        $user = auth()->user();

        if(!$user || !$user->isAdmin()) {
            throw new \RuntimeException('Only Admin can permanently delete allocation documents.');
        }
        DB::transaction(function () use ($document) {
            $lockedDocument = AllocationDocument::query()
                ->whereKey($document->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedDocument->status !== 'Deleted') {
                throw new \RuntimeException("Allocation {$lockedDocument->allocation_number} must have Deleted status before permanent deletion.");
            }

            $details = $lockedDocument->details()
                ->orderBy('id')
                ->lockForUpdate()
                ->get();
            
            foreach ($details as $detail) {
                $detail->sources()->delete();
                $detail->delete();
            }
            $lockedDocument->rules()->delete();
            $lockedDocument->audits()->delete();
            $lockedDocument->selectedPurchaseOrders()->detach();
            $lockedDocument->delete();
        });       
    }   
}

