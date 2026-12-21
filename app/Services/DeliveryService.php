<?php

namespace App\Services;

use App\Models\DeliveryDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DeliveryService
{
    /** Search positive net Release Inspection stock, grouped at PO Detail + Item (size). */
    public function searchAvailable(string $term = '', int $limit = 250, bool $articleOnly = false)
    {
        $query = DB::table('stock_ledger_entries as ledger')
            ->join('purchase_order_details as pod', 'pod.id', '=', 'ledger.purchase_order_detail_id')
            ->join('purchase_orders as po', 'po.id', '=', 'pod.purchase_order_id')
            ->join('customers as c', 'c.id', '=', 'po.customer_id')
            ->leftJoin('customer_addresses as ca', 'ca.id', '=', 'po.customer_address_id')
            ->join('items as i', 'i.id', '=', 'ledger.item_id')
            ->leftJoin('articles as a', 'a.id', '=', 'i.article_id')
            ->leftJoin('article_names as an', 'an.id', '=', 'a.article_name_id')
            ->leftJoin('article_colours as ac', 'ac.id', '=', 'i.article_colour_id')
            ->where('ledger.bucket', StockLedgerService::RELEASE)
            ->select([
                'pod.id as purchase_order_detail_id', 'pod.item_id', 'pod.hpp',
                'pod.ppn_percentage', 'pod.inc_ppn',
                'po.id as purchase_order_id', 'po.po_number', 'po.customer_id',
                'po.customer_address_id', 'c.customer_name',
                'ca.address_name', 'ca.recipient_name', 'ca.address', 'ca.city',
                'i.size', 'i.item_code', 'a.article_no', 'an.article_name',
                'ac.colour_name',
            ])
            ->selectRaw('SUM(ledger.quantity) as available_qty')
            ->groupBy(
                'pod.id', 'pod.item_id', 'pod.hpp', 'pod.ppn_percentage', 'pod.inc_ppn',
                'po.id', 'po.po_number', 'po.customer_id', 'po.customer_address_id',
                'c.customer_name', 'ca.address_name', 'ca.recipient_name', 'ca.address', 'ca.city',
                'i.size', 'i.item_code', 'a.article_no', 'an.article_name', 'ac.colour_name'
            )
            ->havingRaw('SUM(ledger.quantity) > 0');

        $term = trim($term);
        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            if ($articleOnly) {
                $query->where('a.article_no', 'like', $like);
            } else {
                $query->where(function ($where) use ($like) {
                    $where->where('po.po_number', 'like', $like)
                        ->orWhere('a.article_no', 'like', $like)
                        ->orWhere('an.article_name', 'like', $like)
                        ->orWhere('ac.colour_name', 'like', $like)
                        ->orWhere('i.item_code', 'like', $like)
                        ->orWhere('c.customer_name', 'like', $like);
                });
            }
        }

        return $query->orderBy('po.po_number')
            ->orderBy('a.article_no')
            ->orderBy('ac.colour_name')
            ->orderBy('i.size')
            ->limit($limit)
            ->get();
    }

    /** Load and verify one selectable PO Detail + Item against current positive release balance. */
    public function findAvailableItem(int $purchaseOrderDetailId, int $itemId): ?object
    {
        return DB::table('stock_ledger_entries as ledger')
            ->join('purchase_order_details as pod', 'pod.id', '=', 'ledger.purchase_order_detail_id')
            ->join('purchase_orders as po', 'po.id', '=', 'pod.purchase_order_id')
            ->join('customers as c', 'c.id', '=', 'po.customer_id')
            ->leftJoin('customer_addresses as ca', 'ca.id', '=', 'po.customer_address_id')
            ->join('items as i', 'i.id', '=', 'ledger.item_id')
            ->leftJoin('articles as a', 'a.id', '=', 'i.article_id')
            ->leftJoin('article_names as an', 'an.id', '=', 'a.article_name_id')
            ->leftJoin('article_colours as ac', 'ac.id', '=', 'i.article_colour_id')
            ->where('ledger.bucket', StockLedgerService::RELEASE)
            ->where('pod.id', $purchaseOrderDetailId)
            ->where('i.id', $itemId)
            ->select([
                'pod.id as purchase_order_detail_id', 'pod.item_id', 'pod.hpp', 'pod.ppn_percentage', 'pod.inc_ppn',
                'po.id as purchase_order_id', 'po.po_number', 'po.customer_id', 'po.customer_address_id',
                'c.customer_name', 'ca.address_name', 'ca.recipient_name', 'ca.address', 'ca.city',
                'i.size', 'i.item_code', 'a.article_no', 'an.article_name', 'ac.colour_name',
            ])
            ->selectRaw('SUM(ledger.quantity) as available_qty')
            ->groupBy(
                'pod.id', 'pod.item_id', 'pod.hpp', 'pod.ppn_percentage', 'pod.inc_ppn',
                'po.id', 'po.po_number', 'po.customer_id', 'po.customer_address_id',
                'c.customer_name', 'ca.address_name', 'ca.recipient_name', 'ca.address', 'ca.city',
                'i.size', 'i.item_code', 'a.article_no', 'an.article_name', 'ac.colour_name'
            )
            ->havingRaw('SUM(ledger.quantity) > 0')
            ->first();
    }

    /** Create a Draft. Stock is deliberately not reserved or deducted at this stage. */
    public function createDraft(array $header, array $selectedItems): DeliveryDocument
    {
        return DB::transaction(function () use ($header, $selectedItems) {
            $lines = collect($selectedItems)
                ->filter(fn ($line) => (int) ($line['quantity'] ?? 0) > 0)
                ->values();

            if ($lines->isEmpty()) {
                throw ValidationException::withMessages(['selectedItems' => 'Masukkan quantity Delivery minimal pada satu size.']);
            }

            $podIds = $lines->pluck('purchase_order_detail_id')->map(fn ($id) => (int) $id)->unique()->values();
            $podRows = DB::table('purchase_order_details as pod')
                ->join('purchase_orders as po', 'po.id', '=', 'pod.purchase_order_id')
                ->whereIn('pod.id', $podIds)
                ->select('pod.*', 'po.customer_id', 'po.customer_address_id')
                ->get()
                ->keyBy('id');

            if ($podRows->count() !== $podIds->count()) {
                throw ValidationException::withMessages(['selectedItems' => 'Ada PO Detail yang tidak lagi tersedia. Muat ulang pencarian stok.']);
            }

            $customerIds = $podRows->pluck('customer_id')->unique();
            $addressIds = $podRows->pluck('customer_address_id')->unique();
            if ($customerIds->count() !== 1) {
                throw ValidationException::withMessages([
                    'selectedItems' => 'Satu dokumen Delivery hanya dapat memuat PO dari satu Customer. Alamat Ship To boleh berbeda.',
                ]);
            }

            $firstPod = $podRows->first();
            $document = DeliveryDocument::create([
                'delivery_number' => 'TMP-' . Str::uuid(),
                'delivery_date' => $header['delivery_date'] ?? now()->toDateString(),
                'customer_id' => $firstPod->customer_id,
                'customer_address_id' => $addressIds->count() === 1 ? $firstPod->customer_address_id : null,
                'vehicle_id' => $header['vehicle_id'] ?: null,
                'driver_name' => $header['driver_name'] ?? null,
                'notes' => $header['notes'] ?? null,
                'status' => 'Draft',
                'created_by' => auth()->id(),
            ]);

            foreach ($lines as $line) {
                $podId = (int) $line['purchase_order_detail_id'];
                $itemId = (int) $line['item_id'];
                $quantity = (int) $line['quantity'];
                $pod = $podRows->get($podId);

                if ((int) $pod->item_id !== $itemId || $quantity < 1) {
                    throw ValidationException::withMessages(['selectedItems' => 'Detail item Delivery tidak valid.']);
                }

                $available = (int) DB::table('stock_ledger_entries')
                    ->where('purchase_order_detail_id', $podId)
                    ->where('item_id', $itemId)
                    ->where('bucket', StockLedgerService::RELEASE)
                    ->sum('quantity');

                if ($quantity > $available) {
                    throw ValidationException::withMessages([
                        'selectedItems' => "Qty Draft untuk PO Detail #{$podId}, Item #{$itemId} melebihi saldo Release saat ini ({$available}).",
                    ]);
                }

                $document->details()->create([
                    'purchase_order_detail_id' => $podId,
                    'item_id' => $itemId,
                    'quantity' => $quantity,
                    'hpp' => $pod->hpp,
                    'ppn_percentage' => $pod->ppn_percentage,
                    'inc_ppn' => $pod->inc_ppn,
                ]);
            }

            $document->update([
                'delivery_number' => 'DLV-' . date('Y', strtotime($header['delivery_date'] ?? now()->toDateString())) . '-' . str_pad((string) $document->id, 6, '0', STR_PAD_LEFT),
            ]);

            return $document->fresh(['details']);
        });
    }

    /** Update quantities on an existing Draft without reserving stock. */
    public function updateDraftQuantities(DeliveryDocument $document, array $quantities): void
    {
        DB::transaction(function () use ($document, $quantities) {
            $document = DeliveryDocument::query()->lockForUpdate()->with('details')->findOrFail($document->id);
            if ($document->status !== 'Draft') {
                throw ValidationException::withMessages(['delivery' => 'Hanya Delivery Draft yang dapat diubah.']);
            }

            foreach ($document->details as $detail) {
                $quantity = max(0, (int) ($quantities[$detail->id] ?? $detail->quantity));
                $available = (int) DB::table('stock_ledger_entries')
                    ->where('purchase_order_detail_id', $detail->purchase_order_detail_id)
                    ->where('item_id', $detail->item_id)
                    ->where('bucket', StockLedgerService::RELEASE)
                    ->sum('quantity');

                if ($quantity > $available) {
                    throw ValidationException::withMessages([
                        'draftQuantities.' . $detail->id => "Qty Delivery melebihi saldo Release saat ini ({$available}).",
                    ]);
                }

                if ($quantity === 0) {
                    $detail->delete();
                } else {
                    $detail->update(['quantity' => $quantity]);
                }
            }
        }, 3);
    }

    /** Post atomically, consuming positive Release Inspection contributions by their source allocation detail. */
    public function post(DeliveryDocument $document): void
    {
        DB::transaction(function () use ($document) {
            $document = DeliveryDocument::query()->lockForUpdate()->with('details')->findOrFail($document->id);
            if ($document->status !== 'Draft') {
                throw ValidationException::withMessages(['delivery' => 'Hanya Delivery Draft yang dapat di-Post.']);
            }
            if ($document->details->isEmpty()) {
                throw ValidationException::withMessages(['delivery' => 'Dokumen Delivery belum memiliki item.']);
            }

            $details = $document->details->sortBy(fn ($d) => sprintf('%012d:%012d', $d->purchase_order_detail_id, $d->item_id));
            foreach ($details as $detail) {
                $ledgerRows = DB::table('stock_ledger_entries')
                    ->where('purchase_order_detail_id', $detail->purchase_order_detail_id)
                    ->where('item_id', $detail->item_id)
                    ->where('bucket', StockLedgerService::RELEASE)
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get(['allocation_detail_id', 'quantity']);

                $balances = $ledgerRows->groupBy('allocation_detail_id')
                    ->map(fn ($rows) => (int) $rows->sum('quantity'))
                    ->filter(fn ($qty) => $qty > 0)
                    ->sortKeys();
                $available = (int) $balances->sum();
                $needed = (int) $detail->quantity;

                if ($needed > $available) {
                    throw ValidationException::withMessages([
                        'delivery' => "Stok Release tidak cukup untuk PO Detail #{$detail->purchase_order_detail_id}, Item #{$detail->item_id}. Tersedia {$available}, diminta {$needed}.",
                    ]);
                }

                foreach ($balances as $allocationDetailId => $sourceBalance) {
                    if ($needed <= 0) break;
                    $take = min($needed, (int) $sourceBalance);

                    $detail->sources()->create([
                        'allocation_detail_id' => (int) $allocationDetailId,
                        'quantity' => $take,
                    ]);

                    DB::table('stock_ledger_entries')->insert([
                        'allocation_detail_id' => (int) $allocationDetailId,
                        'purchase_order_detail_id' => $detail->purchase_order_detail_id,
                        'item_id' => $detail->item_id,
                        'bucket' => StockLedgerService::RELEASE,
                        'source_type' => 'delivery',
                        'source_id' => $document->id,
                        'quantity' => -$take,
                        'notes' => 'Delivery Posted ' . $document->delivery_number,
                        'created_by' => auth()->id(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);

                    $needed -= $take;
                }
            }

            $document->update([
                'status' => 'Posted',
                'posted_by' => auth()->id(),
                'posted_at' => now(),
            ]);
        }, 3);
    }

    /** Permanently delete a Draft document and its detail rows. Drafts have no stock ledger movements. */
    public function deleteDraftDocument(DeliveryDocument $document): void
    {
        DB::transaction(function () use ($document) {
            $document = DeliveryDocument::query()->lockForUpdate()->findOrFail($document->id);

            if ($document->status !== 'Draft') {
                throw ValidationException::withMessages(['delivery' => 'Hanya Delivery Draft yang dapat dihapus permanen.']);
            }

            $document->details()->delete();
            $document->delete();
        }, 3);
    }

    /** Reverse a posted delivery by writing positive ledger entries; never edit/delete original movements. */
    public function reverse(DeliveryDocument $document, string $reason): void
    {
        DB::transaction(function () use ($document, $reason) {
            $document = DeliveryDocument::query()->lockForUpdate()->with('details.sources')->findOrFail($document->id);
            if ($document->status !== 'Posted') {
                throw ValidationException::withMessages(['delivery' => 'Hanya Delivery Posted yang dapat di-Reverse.']);
            }
            if (trim($reason) === '') {
                throw ValidationException::withMessages(['reason' => 'Alasan reversal wajib diisi.']);
            }

            // Downstream documents must be voided before reversing the source Delivery.
            $hasActiveDeliveryNote = DB::table('delivery_notes')
                ->where('delivery_document_id', $document->id)
                ->where('status', '!=', 'Void')
                ->exists();

            $hasActiveInvoice = DB::table('invoice_deliveries as idv')
                ->join('invoices as inv', 'inv.id', '=', 'idv.invoice_id')
                ->where('idv.delivery_document_id', $document->id)
                ->where('inv.status', '!=', 'Void')
                ->exists();

            if ($hasActiveDeliveryNote || $hasActiveInvoice) {
                throw ValidationException::withMessages([
                    'delivery' => 'Delivery tidak dapat di-Reverse selama masih memiliki Delivery Note atau Invoice aktif. Void dokumen turunannya terlebih dahulu.',
                ]);
            }

            foreach ($document->details as $detail) {
                foreach ($detail->sources as $source) {
                    // Serialize reversal against concurrent Delivery posting for the same stock identity.
                    DB::table('stock_ledger_entries')
                        ->where('purchase_order_detail_id', $detail->purchase_order_detail_id)
                        ->where('item_id', $detail->item_id)
                        ->where('bucket', StockLedgerService::RELEASE)
                        ->orderBy('id')
                        ->lockForUpdate()
                        ->get(['id']);

                    DB::table('stock_ledger_entries')->insert([
                        'allocation_detail_id' => $source->allocation_detail_id,
                        'purchase_order_detail_id' => $detail->purchase_order_detail_id,
                        'item_id' => $detail->item_id,
                        'bucket' => StockLedgerService::RELEASE,
                        'source_type' => 'delivery_reversal',
                        'source_id' => $document->id,
                        'quantity' => (int) $source->quantity,
                        'notes' => 'Delivery Reversal ' . $document->delivery_number . ': ' . trim($reason),
                        'created_by' => auth()->id(),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $document->update([
                'status' => 'Reversed',
                'reversed_by' => auth()->id(),
                'reversed_at' => now(),
                'reversal_reason' => trim($reason),
            ]);
        }, 3);
    }
}
