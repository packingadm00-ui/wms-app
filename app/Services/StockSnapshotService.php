<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class StockSnapshotService
{
    /**
     * Create a stock snapshot from current ledger balances.
     *
     * @param string $type automatic / manual
     * @param string|null $notes
     * @return int Snapshot ID
     */
    public function createSnapshot(
        string $type = 'manual',
        ?string $notes = null
    ): int {
        if (! in_array($type, ['automatic', 'manual'], true)) {
            throw ValidationException::withMessages([
                'type' => 'Snapshot type harus automatic atau manual.',
            ]);
        }

        return DB::transaction(function () use ($type, $notes) {

            $timestamp = now();

            // Prevent duplicate automatic snapshots on the same date.
            if ($type === 'automatic') {
                $existingSnapshot = DB::table('stock_snapshots')
                    ->whereDate('snapshot_date', $timestamp->toDateString())
                    ->where('type', 'automatic')
                    ->first();

                if ($existingSnapshot) {
                    return (int) $existingSnapshot->id;
                }
            }

            // Create snapshot header.
            $snapshotId = DB::table('stock_snapshots')
                ->insertGetId([
                    'snapshot_date' => $timestamp->toDateString(),
                    'snapshot_time' => $timestamp->format('H:i:s'),
                    'type' => $type,
                    'notes' => $notes,
                    'created_by' => Auth::id(),
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);

            // Calculate current balance per PO Detail, Item and Bucket.
            $balances = DB::table('stock_ledger_entries')
                ->select(
                    'purchase_order_detail_id',
                    'item_id',
                    'bucket'
                )
                ->selectRaw('SUM(quantity) AS quantity')
                ->groupBy(
                    'purchase_order_detail_id',
                    'item_id',
                    'bucket'
                )
                ->havingRaw('SUM(quantity) <> 0')
                ->orderBy('purchase_order_detail_id')
                ->orderBy('item_id')
                ->orderBy('bucket');

            // Save snapshot details in batches.
            $balances->chunk(1000, function ($rows) use (
                $snapshotId,
                $timestamp
            ) {
                $details = [];

                foreach ($rows as $row) {
                    $details[] = [
                        'stock_snapshot_id' => $snapshotId,
                        'purchase_order_detail_id' =>
                            $row->purchase_order_detail_id,
                        'item_id' => $row->item_id,
                        'bucket' => $row->bucket,
                        'quantity' => (int) $row->quantity,
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ];
                }

                if (! empty($details)) {
                    DB::table('stock_snapshot_details')
                        ->insert($details);
                }
            });

            return (int) $snapshotId;
        });
    }
}
