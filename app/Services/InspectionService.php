<?php

namespace App\Services;

use App\Models\AllocationDocument;
use App\Models\InspectionDocument;
use App\Services\StockLedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InspectionService
{
    /**
     * Create the single Inspection Document for a Posted Allocation.
     * All Allocation Details are preloaded as zero-result rows.
     */
    public function getOrCreateForAllocation(
        int $allocationDocumentId,
        ?int $userId = null
    ): InspectionDocument {
        return DB::transaction(function () use ($allocationDocumentId, $userId) {
            $allocation = AllocationDocument::query()
                ->with('details')
                ->lockForUpdate()
                ->findOrFail($allocationDocumentId);

            if ($allocation->status !== 'Posted') {
                throw ValidationException::withMessages([
                    'allocation_document_id' => 'Inspection hanya dapat dibuat untuk Allocation berstatus Posted.',
                ]);
            }

            $document = InspectionDocument::query()
                ->where('allocation_document_id', $allocation->id)
                ->lockForUpdate()
                ->first();

            if (! $document) {
                $document = InspectionDocument::create([
                    'allocation_document_id' => $allocation->id,
                    'inspection_date' => now()->toDateString(),
                    'status' => 'Draft',
                    'inspected_by' => $userId,
                ]);
            }

            foreach ($allocation->details as $detail) {
                $document->details()->firstOrCreate(
                    ['allocation_detail_id' => $detail->id],
                    [
                        'bongkar_qty' => 0,
                        'b_grade_qty' => 0,
                        'inspect_100_qty' => 0,
                    ]
                );
            }

            return $document->load([
                'allocationDocument.details.purchaseOrderDetail.purchaseOrder',
                'allocationDocument.details.item.article',
                'allocationDocument.details.item.articleColour',
                'details.allocationDetail.purchaseOrderDetail.purchaseOrder',
                'details.allocationDetail.item.article',
                'details.allocationDetail.item.articleColour',
            ]);
        });
    }

    /**
     * Save Inspection quantities. Completed documents remain editable:
     * edits update the same detail rows and do not create correction documents.
     *
     * $rows format:
     * [
     *   allocation_detail_id => [
     *     'bongkar_qty' => 0,
     *     'b_grade_qty' => 0,
     *     'inspect_100_qty' => 0,
     *     'remark' => null,
     *   ],
     * ]
     */
    public function saveResults(
        int $inspectionDocumentId,
        array $rows,
        ?string $inspectionDate = null,
        ?int $userId = null,
        ?string $notes = null
    ): InspectionDocument {
        return DB::transaction(function () use (
            $inspectionDocumentId,
            $rows,
            $inspectionDate,
            $userId,
            $notes
        ) {
            $document = InspectionDocument::query()
                ->with('allocationDocument.details')
                ->lockForUpdate()
                ->findOrFail($inspectionDocumentId);
            
            if ($document->status === 'Cancelled') {
                throw ValidationException::withMessages([
                    'inspection' => 'Inspection berstatus Cancelled tidak dapat diubah.',
                ]);
            }

            if ($document->allocationDocument?->status !== 'Posted') {
                throw ValidationException::withMessages([
                    'inspection' => 'Allocation asal tidak lagi berstatus Posted. Hasil Inspection tidak dapat disimpan.',
                ]);
            }

            $allocationDetails = $document->allocationDocument->details->keyBy('id');
            $submittedIds = collect(array_keys($rows))->map(fn ($id) => (int) $id);

            $unknownIds = $submittedIds->diff($allocationDetails->keys());
            if ($unknownIds->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'inspection' => 'Terdapat Allocation Detail yang bukan bagian dari Allocation Document ini.',
                ]);
            }

            foreach ($rows as $allocationDetailId => $values) {
                $allocationDetailId = (int) $allocationDetailId;
                $allocationDetail = $allocationDetails->get($allocationDetailId);

                $bongkar = $this->quantity($values['bongkar_qty'] ?? 0, 'BONGKAR');
                $bGrade = $this->quantity($values['b_grade_qty'] ?? 0, 'B-GRADE');
                $inspect100 = $this->quantity($values['inspect_100_qty'] ?? 0, 'INSPECT 100%');

                $repairTotal = $bongkar + $bGrade + $inspect100;
                if ($repairTotal > (int) $allocationDetail->quantity) {
                    throw ValidationException::withMessages([
                        "rows.{$allocationDetailId}" =>
                            "Total BONGKAR, B-GRADE, dan INSPECT 100% melebihi Allocation Quantity untuk Allocation Detail #{$allocationDetailId}.",
                    ]);
                }

                $document->details()->updateOrCreate(
                    ['allocation_detail_id' => $allocationDetailId],
                    [
                        'bongkar_qty' => $bongkar,
                        'b_grade_qty' => $bGrade,
                        'inspect_100_qty' => $inspect100,
                        'remark' => $values['remark'] ?? null,
                    ]
                );
            }

            $document->update([
                'inspection_date' => $inspectionDate ?: $document->inspection_date,
                'inspected_by' => $userId ?: $document->inspected_by,
                'notes' => $notes,
            ]);

            $freshDocument = $document->fresh([
                'allocationDocument.details.purchaseOrderDetail',
                'details.allocationDetail.purchaseOrderDetail',
            ]);

            // Completed Inspection may be edited. Re-sync its existing ledger
            // contributions so changed results adjust stock without duplication.
            if ($freshDocument->status === 'Completed') {
                app(StockLedgerService::class)->syncCompletedInspection($freshDocument);
            }

            return $freshDocument;
        });
    }

    /**
     * Complete the Inspection only when every Allocation Detail has a result.
     * The same document can still be edited later through saveResults().
     */
    public function complete(
        int $inspectionDocumentId,
        ?int $userId = null
    ): InspectionDocument {
        return DB::transaction(function () use ($inspectionDocumentId, $userId) {
            $document = InspectionDocument::query()
                ->with(['allocationDocument.details', 'details'])
                ->lockForUpdate()
                ->findOrFail($inspectionDocumentId);
            
            if ($document->status === 'Cancelled') {
                throw ValidationException::withMessages([
                    'inspection' => 'Inspection yang sudah dibatalkan tidak dapat diselesaikan kembali.',
                ]);
            }   

            if ($document->allocationDocument?->status !== 'Posted') {
                throw ValidationException::withMessages([
                    'inspection' => 'Hanya Allocation berstatus Posted yang dapat menyelesaikan Inspection.',
                ]);
            }

            $expectedIds = $document->allocationDocument->details
                ->pluck('id')->map(fn ($id) => (int) $id)->sort()->values();

            $actualIds = $document->details
                ->pluck('allocation_detail_id')->map(fn ($id) => (int) $id)->sort()->values();

            if ($expectedIds->isEmpty() || $expectedIds->diff($actualIds)->isNotEmpty()) {
                throw ValidationException::withMessages([
                    'inspection' => 'Inspection belum mencakup seluruh Allocation Detail. Lengkapi seluruh baris sebelum menyelesaikan Inspection.',
                ]);
            }

            foreach ($document->details as $detail) {
                $allocationQty = (int) $document->allocationDocument->details
                    ->firstWhere('id', $detail->allocation_detail_id)?->quantity;

                $repairQty = (int) $detail->bongkar_qty
                    + (int) $detail->b_grade_qty
                    + (int) $detail->inspect_100_qty;

                if ($repairQty > $allocationQty) {
                    throw ValidationException::withMessages([
                        'inspection' => "Hasil Inspection melebihi Allocation Quantity pada detail #{$detail->allocation_detail_id}.",
                    ]);
                }
            }

            $document->update([
                'status' => 'Completed',
                'completed_by' => $userId,
                'completed_at' => now(),
            ]);

            $completedDocument = $document->fresh([
                'allocationDocument.details.purchaseOrderDetail',
                'details.allocationDetail.purchaseOrderDetail',
            ]);

            app(StockLedgerService::class)->syncCompletedInspection($completedDocument);

            return $completedDocument;
        });
    }

    
    public function cancelCompleted(
        int $inspectionDocumentId,
        ?int $userId = null
    ): InspectionDocument {
        return DB::transaction(function () use ($inspectionDocumentId, $userId) {
            $document = InspectionDocument::query()
                ->with('allocationDocument.details')
                ->lockForUpdate()
                ->findOrFail($inspectionDocumentId);

            // Hanya Inspection Completed yang dapat dibatalkan.
            if ($document->status !== 'Completed') {
                throw ValidationException::withMessages([
                    'inspection' => 'Hanya Inspection berstatus Completed yang dapat dibatalkan.',
                ]);
            }

            $allocationDetails = $document->allocationDocument?->details;

            if (! $allocationDetails || $allocationDetails->isEmpty()) {
                throw ValidationException::withMessages([
                    'inspection' => 'Allocation Detail tidak ditemukan.',
                ]);
            }

            $allocationDetailIds = $allocationDetails
                ->pluck('id')
                ->map(fn ($id) => (int) $id)
                ->all();

            // Kunci Allocation Detail agar pengajuan Re-Inspection
            // tidak berjalan bersamaan dengan proses pembatalan.
            DB::table('allocation_details')
                ->whereIn('id', $allocationDetailIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // Periksa apakah ada Re-Inspection yang menggunakan
            // Allocation Detail dari Inspection ini.
            $dependentReinspection = DB::table('reinspection_documents as rd')
                ->join(
                    'reinspection_details as rdt',
                    'rdt.reinspection_document_id',
                    '=',
                    'rd.id'
                )
                ->whereIn('rdt.allocation_detail_id', $allocationDetailIds)
                ->whereIn('rd.status', ['Draft', 'Completed'])
                ->lockForUpdate()
                ->select('rd.id', 'rd.reinspection_no', 'rd.status')
                ->first();

            if ($dependentReinspection) {
                throw ValidationException::withMessages([
                    'inspection' =>
                        "Inspection tidak dapat dibatalkan karena masih memiliki Re-Inspection {$dependentReinspection->reinspection_no} dengan status {$dependentReinspection->status}.",
                ]);
            }

            // Ambil kontribusi ledger asli dari Inspection.
            $originalEntries = DB::table('stock_ledger_entries')
                ->where('source_type', 'inspection')
                ->where('source_id', $document->id)
                ->orderBy('allocation_detail_id')
                ->orderBy('bucket')
                ->lockForUpdate()
                ->get();

            if ($originalEntries->isEmpty()) {
                throw ValidationException::withMessages([
                    'inspection' => 'Transaksi Stock Ledger Inspection tidak ditemukan. Pembatalan dihentikan.',
                ]);
            }

            // Buat reversal terpisah. Ledger asli tidak dihapus.
            foreach ($originalEntries as $entry) {
                DB::table('stock_ledger_entries')->updateOrInsert(
                    [
                        'source_type' => 'inspection_reversal',
                        'source_id' => $document->id,
                        'allocation_detail_id' => $entry->allocation_detail_id,
                        'bucket' => $entry->bucket,
                    ],
                    [
                        'purchase_order_detail_id' => $entry->purchase_order_detail_id,
                        'item_id' => $entry->item_id,
                        'quantity' => -((int) $entry->quantity),
                        'notes' => 'Inspection Cancelled: reversal of original Inspection ledger',
                        'created_by' => $userId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            // Status diubah setelah semua reversal berhasil dibuat.
            $document->update([
                'status' => 'Cancelled',
            ]);

            return $document->fresh([
                'allocationDocument.details',
                'details',
            ]);
        });
    }


    public function deleteDraft(int $inspectionDocumentId): void 
    {
        DB::transaction(function () use ($inspectionDocumentId) {
            $document = InspectionDocument::query()
                ->lockForUpdate()
                ->findOrFail($inspectionDocumentId);
            
            if ($document->status !== 'Draft') {
                throw ValidationException::withMessages([
                    'inspection' => 'Hanya Inspection berstatus Draft yang dapat dihapus.',
                ]);
        }
        
            $document->details()->delete();
            $document->delete();
        });
    }

    

    private function quantity(mixed $value, string $label): int
    {
        if (filter_var($value, FILTER_VALIDATE_INT) === false || (int) $value < 0) {
            throw ValidationException::withMessages([
                'inspection' => "Quantity {$label} harus berupa bilangan bulat >= 0.",
            ]);
        }

        return (int) $value;
    }    
}
