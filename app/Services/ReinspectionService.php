<?php

namespace App\Services;

use App\Models\ReinspectionDocument;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReinspectionService
{
    public function submitBatch(array $lines, ?string $notes = null, ?int $userId = null): ReinspectionDocument
    {
        return DB::transaction(function () use ($lines, $notes, $userId) {
            $validTypes = ['bongkar' => 'bongkar_qty', 'b_grade' => 'b_grade_qty', 'inspect_100' => 'inspect_100_qty'];
            $requested = collect($lines)->map(function ($line) use ($validTypes) {
                $type = $line['repair_type'] ?? '';
                $id = (int) ($line['allocation_detail_id'] ?? 0);
                $qty = (int) ($line['requested_qty'] ?? 0);
                if (!isset($validTypes[$type]) || $id < 1 || $qty < 1) {
                    throw ValidationException::withMessages(['request' => 'Detail pengajuan tidak valid.']);
                }
                return ['allocation_detail_id' => $id, 'requested_qty' => $qty, 'repair_type' => $type];
            })->groupBy(fn ($line) => $line['repair_type'] . '|' . $line['allocation_detail_id'])
              ->map(fn ($rows) => [
                  'allocation_detail_id' => $rows->first()['allocation_detail_id'],
                  'requested_qty' => (int) $rows->sum('requested_qty'),
                  'repair_type' => $rows->first()['repair_type'],
              ])->values();

            if ($requested->isEmpty()) {
                throw ValidationException::withMessages(['request' => 'Masukkan minimal satu quantity.']);
            }

            $ids = $requested->pluck('allocation_detail_id')->unique()->all();
            DB::table('allocation_details')->whereIn('id', $ids)->lockForUpdate()->get();

            foreach ($requested as $line) {
                $column = $validTypes[$line['repair_type']];
                $repair = (int) DB::table('inspection_details as idt')
                    ->join('inspection_documents as idoc', 'idoc.id', '=', 'idt.inspection_document_id')
                    ->where('idoc.status', 'Completed')
                    ->where('idt.allocation_detail_id', $line['allocation_detail_id'])
                    ->sum('idt.' . $column);

                $reserved = (int) DB::table('reinspection_details as rd')
                    ->join('reinspection_documents as doc', 'doc.id', '=', 'rd.reinspection_document_id')
                    ->where('doc.status', 'Draft')
                    ->where('rd.repair_type', $line['repair_type'])
                    ->where('rd.allocation_detail_id', $line['allocation_detail_id'])
                    ->sum('rd.requested_qty');

                $available = max(0, $repair - $reserved);
                if ($line['requested_qty'] > $available) {
                    throw ValidationException::withMessages([
                        'request' => "Qty pengajuan {$line['repair_type']} untuk Allocation Detail #{$line['allocation_detail_id']} melebihi Available ({$available}).",
                    ]);
                }
            }

            $document = ReinspectionDocument::create([
                'request_date' => now()->toDateString(),
                'status' => 'Draft',
                'requested_by' => $userId,
                'notes' => $notes,
            ]);

            foreach ($requested as $line) {
                $document->details()->create($line);
            }

            $document->update([
                'reinspection_no' => 'RI-' . now()->format('Ymd') . '-' . str_pad((string) $document->id, 5, '0', STR_PAD_LEFT),
            ]);

            return $document->load('details.allocationDetail.item');
        });
    }

    /** Backward-compatible single-type entry point. */
    public function submit(array $quantities, string $repairType, ?string $notes = null, ?int $userId = null): ReinspectionDocument
    {
        $lines = [];
        foreach ($quantities as $id => $qty) {
            if ((int) $qty > 0) $lines[] = [
                'allocation_detail_id' => (int) $id,
                'requested_qty' => (int) $qty,
                'repair_type' => $repairType,
            ];
        }
        return $this->submitBatch($lines, $notes, $userId);
    }

    /**
     * Complete a Draft Re-Inspection document.
     * $nonPassByDetail is keyed by reinspection_details.id, not allocation_detail_id.
     * PASS is derived as requested_qty - non_pass_qty.
     */
    public function completeBatch(int $documentId, array $nonPassByDetail, ?int $userId = null): ReinspectionDocument
    {
        return DB::transaction(function () use ($documentId, $nonPassByDetail, $userId) {
            $document = ReinspectionDocument::query()->lockForUpdate()->findOrFail($documentId);

            if ($document->status !== 'Draft') {
                throw ValidationException::withMessages([
                    'result' => 'Dokumen ini bukan Draft dan tidak dapat diselesaikan kembali.',
                ]);
            }

            $details = $document->details()->lockForUpdate()->get();
            if ($details->isEmpty()) {
                throw ValidationException::withMessages(['result' => 'Dokumen tidak memiliki detail pengajuan.']);
            }

            $nonPassByDetail = collect($nonPassByDetail);
            $ledgerTotals = [];

            foreach ($details as $detail) {
                $rawNonPass = $nonPassByDetail->get((string) $detail->id, $nonPassByDetail->get($detail->id, 0));
                $nonPass = filter_var($rawNonPass, FILTER_VALIDATE_INT);
                $requested = (int) $detail->requested_qty;

                if ($nonPass === false || $nonPass < 0 || $nonPass > $requested) {
                    throw ValidationException::withMessages([
                        'result' => "Qty NON-PASS untuk detail #{$detail->id} harus antara 0 dan {$requested}.",
                    ]);
                }

                $pass = $requested - (int) $nonPass;
                $detail->update(['pass_qty' => $pass]);

                $allocationDetailId = (int) $detail->allocation_detail_id;
                $ledgerTotals[$allocationDetailId] = ($ledgerTotals[$allocationDetailId] ?? 0) + $pass;
            }

            $allocationIds = array_keys($ledgerTotals);
            $allocationDetails = DB::table('allocation_details as ad')
                ->join('purchase_order_details as pod', 'pod.id', '=', 'ad.purchase_order_detail_id')
                ->whereIn('ad.id', $allocationIds)
                ->select('ad.id', 'ad.purchase_order_detail_id', 'ad.item_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($ledgerTotals as $allocationDetailId => $passQty) {
                $allocation = $allocationDetails->get($allocationDetailId);
                if (! $allocation) {
                    throw ValidationException::withMessages([
                        'result' => "Allocation Detail #{$allocationDetailId} tidak ditemukan.",
                    ]);
                }

                $repairBalance = (int) DB::table('stock_ledger_entries')
                    ->where('allocation_detail_id', $allocationDetailId)
                    ->where('bucket', 'repair')
                    ->sum('quantity');

                if ($passQty > $repairBalance) {
                    throw ValidationException::withMessages([
                        'result' => "PASS untuk Allocation Detail #{$allocationDetailId} melebihi saldo Repair Stock ({$repairBalance}).",
                    ]);
                }
            }

            // One ledger contribution per document + allocation detail + bucket.
            // If one allocation detail appears under multiple repair types, PASS is combined.
            foreach ($ledgerTotals as $allocationDetailId => $passQty) {
                $allocation = $allocationDetails->get($allocationDetailId);
                foreach ([
                    'repair' => -$passQty,
                    'release_inspection' => $passQty,
                ] as $bucket => $quantity) {
                    DB::table('stock_ledger_entries')->updateOrInsert(
                        [
                            'source_type' => 'reinspection',
                            'source_id' => $document->id,
                            'allocation_detail_id' => $allocationDetailId,
                            'bucket' => $bucket,
                        ],
                        [
                            'purchase_order_detail_id' => $allocation->purchase_order_detail_id,
                            'item_id' => $allocation->item_id,
                            'quantity' => $quantity,
                            'notes' => $bucket === 'repair'
                                ? 'Re-Inspection PASS: keluar dari Repair Stock'
                                : 'Re-Inspection PASS: masuk Release Inspection',
                            'created_by' => $userId,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]
                    );
                }
            }

            $document->update([
                'status' => 'Completed',
                'completed_by' => $userId,
                'completed_at' => now(),
            ]);

            return $document->load('details.allocationDetail.item');
        });
    }

    
    public function cancel(int $documentId, ?int $userId = null): ReinspectionDocument
    {
        return DB::transaction(function () use ($documentId, $userId) {
            $document = ReinspectionDocument::query()
                ->lockForUpdate()
                ->findOrFail($documentId);

            if (! in_array($document->status, ['Draft', 'Completed'], true)) {
                throw ValidationException::withMessages([
                    'cancel' => 'Hanya dokumen Draft atau Completed yang dapat dibatalkan.',
                ]);
            }

            $details = $document->details()
                ->lockForUpdate()
                ->get();

            if ($details->isEmpty()) {
                throw ValidationException::withMessages([
                    'cancel' => 'Dokumen tidak memiliki detail pengajuan.',
                ]);
            }

            // Draft hanya perlu dibatalkan agar reservasinya dilepaskan.
            if ($document->status === 'Draft') {
                $document->update(['status' => 'Cancelled']);

                return $document->fresh('details');
            }

            // Hitung total PASS per Allocation Detail.
            $passTotals = [];
            foreach ($details as $detail) {
                $passQty = (int) $detail->pass_qty;

                if ($passQty < 0 || $passQty > (int) $detail->requested_qty) {
                    throw ValidationException::withMessages([
                        'cancel' => "Data PASS pada detail #{$detail->id} tidak valid.",
                    ]);
                }

                $allocationDetailId = (int) $detail->allocation_detail_id;
                $passTotals[$allocationDetailId] =
                    ($passTotals[$allocationDetailId] ?? 0) + $passQty;
            }

            $allocationIds = array_keys($passTotals);

            $allocations = DB::table('allocation_details')
                ->whereIn('id', $allocationIds)
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($passTotals as $allocationDetailId => $passQty) {
                $allocation = $allocations->get($allocationDetailId);

                if (! $allocation) {
                    throw ValidationException::withMessages([
                        'cancel' => "Allocation Detail #{$allocationDetailId} tidak ditemukan.",
                    ]);
                }

                // Pastikan kontribusi asli Re-Inspection tersedia.
                $originalRows = DB::table('stock_ledger_entries')
                    ->where('source_type', 'reinspection')
                    ->where('source_id', $document->id)
                    ->where('allocation_detail_id', $allocationDetailId)
                    ->whereIn('bucket', ['repair', 'release_inspection'])
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('bucket');

                if (
                    ! $originalRows->has('repair') ||
                    ! $originalRows->has('release_inspection') ||
                    (int) $originalRows['repair']->quantity !== -$passQty ||
                    (int) $originalRows['release_inspection']->quantity !== $passQty
                ) {
                    throw ValidationException::withMessages([
                        'cancel' => "Kontribusi Stock Ledger Re-Inspection untuk Allocation Detail #{$allocationDetailId} tidak sesuai. Pembatalan dihentikan.",
                    ]);
                }

                // Tolak jika ada pengeluaran dari Release Inspection.
                $hasConsumption = DB::table('stock_ledger_entries')
                    ->where('allocation_detail_id', $allocationDetailId)
                    ->where('bucket', 'release_inspection')
                    ->where('quantity', '<', 0)
                    ->exists();

                if ($hasConsumption) {
                    throw ValidationException::withMessages([
                        'cancel' => "Allocation Detail #{$allocationDetailId} memiliki transaksi pengeluaran Release Inspection. Pembatalan tidak dapat dilakukan.",
                    ]);
                }

                $releaseBalance = (int) DB::table('stock_ledger_entries')
                    ->where('allocation_detail_id', $allocationDetailId)
                    ->where('bucket', 'release_inspection')
                    ->sum('quantity');

                if ($releaseBalance < $passQty) {
                    throw ValidationException::withMessages([
                        'cancel' => "Saldo Release Inspection untuk Allocation Detail #{$allocationDetailId} tidak mencukupi untuk reversal.",
                    ]);
                }
            }

            // Catat reversal tanpa mengubah atau menghapus ledger asli.
            foreach ($passTotals as $allocationDetailId => $passQty) {
                $allocation = $allocations->get($allocationDetailId);

                foreach ([
                    'repair' => $passQty,
                    'release_inspection' => -$passQty,
                ] as $bucket => $quantity) {
                    DB::table('stock_ledger_entries')->insert([
                        'source_type' => 'reinspection_reversal',
                        'source_id' => $document->id,
                        'allocation_detail_id' => $allocationDetailId,
                        'purchase_order_detail_id' => $allocation->purchase_order_detail_id,
                        'item_id' => $allocation->item_id,
                        'bucket' => $bucket,
                        'quantity' => $quantity,
                        'notes' => 'Cancel Re-Inspection: reversal PASS',
                        'created_by' => $userId,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
            }

            $document->update(['status' => 'Cancelled']);

            return $document->fresh('details');
        });
    }


}
