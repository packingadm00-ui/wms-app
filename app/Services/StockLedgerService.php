<?php

namespace App\Services;

use App\Models\AllocationDocument;
use App\Models\InspectionDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Stock is tracked per PO Detail + Item (Article/Colour/Size).
 * Ledger rows are source contributions, keyed uniquely so sync operations
 * are idempotent. Signed quantities are summed to obtain each stock bucket.
 */
class StockLedgerService
{
    public const READY = 'ready_inspection';
    public const RELEASE = 'release_inspection';
    public const REPAIR = 'repair';

    public function syncPostedAllocation(AllocationDocument $allocation): void
    {
        $allocation = AllocationDocument::query()
            ->with('details.purchaseOrderDetail')
            ->lockForUpdate()
            ->findOrFail($allocation->id);

        if ($allocation->status !== 'Posted') {
            throw ValidationException::withMessages([
                'allocation' => 'Hanya Allocation Posted yang dapat menambah stok.',
            ]);
        }

        foreach ($allocation->details as $detail) {
            $this->upsertContribution(
                'allocation', (int) $allocation->id, $detail,
                self::READY, (int) $detail->quantity,
                'Allocation Posted'
            );
        }
    }


    /**
     * Backfill idempotent Ready-to-Inspection contributions for all currently
     * Posted allocations. Repairs allocations posted before ledger integration.
     */
    public function reconcilePostedAllocations(): int
    {
        $allocations = AllocationDocument::query()
            ->where('status', 'Posted')
            ->orderBy('id')
            ->get(['id']);

        foreach ($allocations as $allocation) {
            $this->syncPostedAllocation($allocation);
        }

        return $allocations->count();
    }

    /**
     * Synchronize the stock effect of a completed Inspection.
     * Re-running after edits replaces the same source contributions.
     */
    public function syncCompletedInspection(InspectionDocument $inspection): void
    {
        $inspection = InspectionDocument::query()
            ->with(['allocationDocument.details.purchaseOrderDetail', 'details'])
            ->lockForUpdate()
            ->findOrFail($inspection->id);

        if ($inspection->status !== 'Completed') {
            return;
        }

        $allocation = $inspection->allocationDocument;
        if (! $allocation || $allocation->status !== 'Posted') {
            throw ValidationException::withMessages([
                'inspection' => 'Allocation asal harus tetap berstatus Posted.',
            ]);
        }

        $results = $inspection->details->keyBy('allocation_detail_id');
        foreach ($allocation->details as $allocationDetail) {
            $result = $results->get($allocationDetail->id);
            if (! $result) {
                throw ValidationException::withMessages([
                    'inspection' => "Hasil Inspection untuk Allocation Detail #{$allocationDetail->id} belum tersedia.",
                ]);
            }

            $allocationQty = (int) $allocationDetail->quantity;
            $repairQty = (int) $result->bongkar_qty
                + (int) $result->b_grade_qty
                + (int) $result->inspect_100_qty;
            if ($repairQty > $allocationQty) {
                throw ValidationException::withMessages([
                    'inspection' => "Hasil Inspection melebihi Allocation pada detail #{$allocationDetail->id}.",
                ]);
            }
            $passQty = $allocationQty - $repairQty;

            // Remove the whole Allocation quantity from Ready to Inspection.
            $this->upsertContribution(
                'inspection', (int) $inspection->id, $allocationDetail,
                self::READY, -$allocationQty, 'Inspection Completed: release from Ready'
            );
            $this->upsertContribution(
                'inspection', (int) $inspection->id, $allocationDetail,
                self::RELEASE, $passQty, 'Inspection PASS'
            );
            $this->upsertContribution(
                'inspection', (int) $inspection->id, $allocationDetail,
                self::REPAIR, $repairQty, 'Inspection Non-PASS'
            );
        }
    }

    /** Return grouped balances for one PO detail/item. */
    public function balances(?int $purchaseOrderDetailId = null): array
    {
        $query = DB::table('stock_ledger_entries')
            ->select('purchase_order_detail_id', 'item_id', 'bucket')
            ->selectRaw('SUM(quantity) as quantity')
            ->groupBy('purchase_order_detail_id', 'item_id', 'bucket');

        if ($purchaseOrderDetailId !== null) {
            $query->where('purchase_order_detail_id', $purchaseOrderDetailId);
        }

        $rows = $query->get();
        $result = [];
        foreach ($rows as $row) {
            $key = $row->purchase_order_detail_id . ':' . $row->item_id;
            $result[$key][$row->bucket] = (int) $row->quantity;
        }

        foreach ($result as &$balance) {
            $balance[self::READY] = $balance[self::READY] ?? 0;
            $balance[self::RELEASE] = $balance[self::RELEASE] ?? 0;
            $balance[self::REPAIR] = $balance[self::REPAIR] ?? 0;
            $balance['stock_total'] = $balance[self::READY]
                + $balance[self::RELEASE]
                + $balance[self::REPAIR];
        }
        unset($balance);

        return $result;
    }

    private function upsertContribution(
        string $sourceType,
        int $sourceId,
        $allocationDetail,
        string $bucket,
        int $quantity,
        string $notes
    ): void {
        $poDetail = $allocationDetail->purchaseOrderDetail;
        if (! $poDetail) {
            throw ValidationException::withMessages([
                'stock' => "PO Detail tidak ditemukan untuk Allocation Detail #{$allocationDetail->id}.",
            ]);
        }

        DB::table('stock_ledger_entries')->updateOrInsert(
            [
                'source_type' => $sourceType,
                'source_id' => $sourceId,
                'allocation_detail_id' => $allocationDetail->id,
                'bucket' => $bucket,
            ],
            [
                'purchase_order_detail_id' => $allocationDetail->purchase_order_detail_id,
                'item_id' => $allocationDetail->item_id,
                'quantity' => $quantity,
                'notes' => $notes,
                'created_by' => auth()->id(),
                'updated_at' => now(),
                'created_at' => now(),
            ]
        );
    }
}
