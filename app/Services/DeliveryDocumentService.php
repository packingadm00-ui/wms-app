<?php

namespace App\Services;

use App\Models\DeliveryDocument;
use App\Models\DeliveryNote;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DeliveryDocumentService
{
    public function createDeliveryNoteDraft(array $header, array $quantities): DeliveryNote
    {
        return DB::transaction(function () use ($header, $quantities) {
            $delivery = DeliveryDocument::query()->lockForUpdate()->with(['details', 'customer', 'customerAddress'])->findOrFail((int) $header['delivery_document_id']);
            if ($delivery->status !== 'Posted') {
                throw ValidationException::withMessages(['delivery_document_id' => 'Delivery Note hanya dapat dibuat dari Delivery berstatus Posted.']);
            }

            $requested = collect($quantities)->map(fn ($qty) => max(0, (int) $qty))->filter(fn ($qty) => $qty > 0);
            if ($requested->isEmpty()) {
                throw ValidationException::withMessages(['quantities' => 'Masukkan quantity minimal pada satu size.']);
            }

            // Delivery can contain several Ship To addresses. A single Delivery Note cannot.
            $selectedAddressRows = DB::table('delivery_details as dd')
                ->join('purchase_order_details as pod', 'pod.id', '=', 'dd.purchase_order_detail_id')
                ->join('purchase_orders as po', 'po.id', '=', 'pod.purchase_order_id')
                ->leftJoin('customer_addresses as ca', 'ca.id', '=', 'po.customer_address_id')
                ->where('dd.delivery_document_id', $delivery->id)
                ->whereIn('dd.id', $requested->keys()->map(fn ($id) => (int) $id)->all())
                ->select([
                    'po.customer_id', 'po.customer_address_id',
                    'ca.recipient_name', 'ca.phone', 'ca.address', 'ca.city', 'ca.province', 'ca.postal_code',
                ])
                ->get();

            if ($selectedAddressRows->count() !== $requested->count()) {
                throw ValidationException::withMessages(['quantities' => 'Ada detail yang tidak valid untuk Delivery Note ini.']);
            }

            $selectedCustomerIds = $selectedAddressRows->pluck('customer_id')->unique();
            $selectedAddressIds = $selectedAddressRows->pluck('customer_address_id')->unique();
            if ($selectedCustomerIds->count() !== 1 || $selectedAddressIds->count() !== 1) {
                throw ValidationException::withMessages([
                    'quantities' => 'Satu Delivery Note hanya boleh memuat satu Customer dan satu alamat Ship To. Pisahkan alamat berbeda ke Delivery Note lain.',
                ]);
            }
            $noteAddress = $selectedAddressRows->first();

            $note = DeliveryNote::create([
                'note_number' => 'TMP-' . Str::uuid(),
                'delivery_document_id' => $delivery->id,
                'note_date' => $header['note_date'] ?? now()->toDateString(),
                'customer_id' => $delivery->customer_id,
                'customer_address_id' => $noteAddress->customer_address_id,
                'customer_name' => $delivery->customer?->customer_name,
                'recipient_name' => $noteAddress->recipient_name,
                'recipient_phone' => $noteAddress->phone,
                'delivery_address' => $noteAddress->address,
                'delivery_city' => $noteAddress->city,
                'delivery_province' => $noteAddress->province,
                'delivery_postal_code' => $noteAddress->postal_code,
                'vehicle_id' => $header['vehicle_id'] ?: $delivery->vehicle_id,
                'driver_name' => $header['driver_name'] ?? $delivery->driver_name,
                'notes' => $header['notes'] ?? null,
                'signature_expedition' => $header['signature_expedition'] ?? null,
                'signature_created_by' => $header['signature_created_by'] ?? null,
                'signature_released_by' => $header['signature_released_by'] ?? null,
                'signature_received_by' => $header['signature_received_by'] ?? null,
                'size_code' => $header['size_code'] ?? 'A',
                'status' => 'Draft',
                'created_by' => auth()->id(),
            ]);

            $details = $delivery->details->keyBy('id');
            foreach ($requested as $deliveryDetailId => $qty) {
                $source = $details->get((int) $deliveryDetailId);
                if (! $source) {
                    throw ValidationException::withMessages(['quantities' => 'Detail yang dipilih bukan bagian dari Delivery sumber.']);
                }

                $alreadyAllocated = (int) DB::table('delivery_note_details as dnd')
                    ->join('delivery_notes as dn', 'dn.id', '=', 'dnd.delivery_note_id')
                    ->where('dnd.delivery_detail_id', $source->id)
                    ->where('dn.status', '!=', 'Void')
                    ->sum('dnd.quantity');

                $remaining = (int) $source->quantity - $alreadyAllocated;
                if ($qty > $remaining) {
                    throw ValidationException::withMessages([
                        'quantities.' . $deliveryDetailId => "Quantity Delivery Note melebihi sisa Delivery. Tersisa {$remaining}.",
                    ]);
                }

                $note->details()->create(['delivery_detail_id' => $source->id, 'quantity' => $qty]);
            }

            $note->update([
                'note_number' => $this->nextDeliveryNoteNumber((int) date('Y', strtotime($note->note_date))),
            ]);

            return $note->fresh(['details']);
        }, 3);
    }

    public function deleteDeliveryNote(DeliveryNote $note): void
    {
        DB::transaction(function () use ($note) {
            $note = DeliveryNote::query()
                ->lockForUpdate()
                ->findOrFail($note->id);

            // Draft dan Posted boleh dihapus selama periode belum ditutup.
            // Void bersifat final dan tidak boleh dihapus.
            if ($note->status === 'Void') {
                throw ValidationException::withMessages([
                    'delivery_note' => 'Delivery Note berstatus Void tidak dapat dihapus.',
                ]);
            }

            $noteDate = \Illuminate\Support\Carbon::parse($note->note_date);
            $closing = DB::table('delivery_note_monthly_closings')
                ->where('period_year', $noteDate->year)
                ->where('period_month', $noteDate->month)
                ->lockForUpdate()
                ->first();

            if ($closing && $closing->status === 'Closed') {
                throw ValidationException::withMessages([
                    'delivery_note' => 'Delivery Note tidak dapat dihapus karena periodenya sudah ditutup.',
                ]);
            }

            // Menghapus detail akan melepaskan alokasi quantity ke Delivery.
            // Delivery sumber tetap dipertahankan.
            $note->details()->delete();
            $note->delete();
        }, 3);
    }

    /**
     * Ambil nomor SJ terkecil yang belum digunakan pada tahun tersebut.
     * Jika SJ dihapus, nomor yang kosong dapat dipakai kembali.
     */
    private function nextDeliveryNoteNumber(int $year): string
    {
        $sequence = 1;

        do {
            $number = 'SJ-' . $year . '-' . str_pad((string) $sequence, 6, '0', STR_PAD_LEFT);
            $exists = DeliveryNote::query()->where('note_number', $number)->exists();
            $sequence++;
        } while ($exists);

        return $number;
    }

    public function issueDeliveryNote(DeliveryNote $note): void
    {
        DB::transaction(function () use ($note) {
            $note = DeliveryNote::query()->lockForUpdate()->with('details.deliveryDetail')->findOrFail($note->id);
            if ($note->status !== 'Draft' || $note->details->isEmpty()) {
                throw ValidationException::withMessages(['delivery_note' => 'Hanya Delivery Note Draft yang memiliki detail dapat diterbitkan.']);
            }

            foreach ($note->details as $line) {
                $source = $line->deliveryDetail;
                if (! $source || $source->document()->value('status') !== 'Posted') {
                    throw ValidationException::withMessages(['delivery_note' => 'Delivery sumber tidak lagi berstatus Posted.']);
                }

                $otherQty = (int) DB::table('delivery_note_details as dnd')
                    ->join('delivery_notes as dn', 'dn.id', '=', 'dnd.delivery_note_id')
                    ->where('dnd.delivery_detail_id', $source->id)
                    ->where('dn.status', '!=', 'Void')
                    ->where('dn.id', '!=', $note->id)
                    ->sum('dnd.quantity');

                if ($otherQty + (int) $line->quantity > (int) $source->quantity) {
                    throw ValidationException::withMessages(['delivery_note' => 'Akumulasi Delivery Note melebihi quantity Delivery sumber.']);
                }
            }

            $note->update(['status' => 'Posted', 'issued_by' => auth()->id(), 'issued_at' => now()]);
        }, 3);
    }

    public function voidDeliveryNote(DeliveryNote $note, string $reason): void
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan Void wajib diisi.']);
        }
        DB::transaction(function () use ($note, $reason) {
            $note = DeliveryNote::query()->lockForUpdate()->findOrFail($note->id);
            if ($note->status === 'Void') {
                throw ValidationException::withMessages(['delivery_note' => 'Delivery Note sudah Void.']);
            }
            $note->update(['status' => 'Void', 'voided_by' => auth()->id(), 'voided_at' => now(), 'void_reason' => trim($reason)]);
        }, 3);
    }

    public function createInvoiceDraft(array $header, array $deliveryIds): Invoice
    {
        return DB::transaction(function () use ($header, $deliveryIds) {
            $ids = collect($deliveryIds)->map(fn ($id) => (int) $id)->unique()->values();
            if ($ids->isEmpty()) {
                throw ValidationException::withMessages(['deliveryIds' => 'Pilih minimal satu Delivery.']);
            }

            $deliveries = DeliveryDocument::query()
                ->whereIn('id', $ids)
                ->orderBy('id')
                ->lockForUpdate()
                ->with('details')
                ->get();

            if ($deliveries->count() !== $ids->count() || $deliveries->contains(fn ($d) => $d->status !== 'Posted')) {
                throw ValidationException::withMessages(['deliveryIds' => 'Semua Delivery harus tersedia dan berstatus Posted.']);
            }

            if ($deliveries->pluck('customer_id')->unique()->count() !== 1) {
                throw ValidationException::withMessages(['deliveryIds' => 'Satu Invoice hanya dapat menggabungkan Delivery dari Customer yang sama.']);
            }

            $customerId = (int) $deliveries->first()->customer_id;
            $customer = \App\Models\Customer::with('addresses')->findOrFail($customerId);
            $billingAddress = $customer->addresses->firstWhere('is_default', true) ?? $customer->addresses->first();

            $invoice = Invoice::create([
                'invoice_number' => 'TMP-' . Str::uuid(),
                'invoice_date' => $header['invoice_date'] ?? now()->toDateString(),
                'due_date' => $header['due_date'] ?: null,
                'customer_id' => $customerId,
                'customer_address_id' => $billingAddress?->id,
                'customer_name' => $customer->customer_name,
                'customer_npwp' => $customer->npwp,
                'billing_address' => $billingAddress?->address,
                'billing_city' => $billingAddress?->city,
                'billing_postal_code' => $billingAddress?->postal_code,
                'payment_terms' => $header['payment_terms'] ?? null,
                'notes' => $header['notes'] ?? null,
                'signature_expedition' => $header['signature_expedition'] ?? null,
                'signature_created_by' => $header['signature_created_by'] ?? null,
                'signature_released_by' => $header['signature_released_by'] ?? null,
                'signature_received_by' => $header['signature_received_by'] ?? null,
                'status' => 'Draft',
                'created_by' => auth()->id(),
            ]);

            foreach ($deliveries as $delivery) {
                $invoice->deliveries()->attach($delivery->id);

                foreach ($delivery->details as $detail) {
                    $alreadyInvoiced = (int) DB::table('invoice_details as idt')
                        ->join('invoices as inv', 'inv.id', '=', 'idt.invoice_id')
                        ->where('idt.delivery_detail_id', $detail->id)
                        ->where('inv.status', '!=', 'Void')
                        ->sum('idt.quantity');

                    $remaining = (int) $detail->quantity - $alreadyInvoiced;
                    if ($remaining <= 0) {
                        continue;
                    }

                    $invoice->details()->create([
                        'delivery_detail_id' => $detail->id,
                        'quantity' => $remaining,
                        'hpp' => $detail->hpp,
                        'ppn_percentage' => $detail->ppn_percentage,
                        'inc_ppn' => $detail->inc_ppn,
                    ]);
                }
            }

            if ($invoice->details()->count() === 0) {
                throw ValidationException::withMessages(['deliveryIds' => 'Delivery yang dipilih sudah seluruhnya ditagihkan pada Invoice lain.']);
            }

            $this->recalculateInvoice($invoice);
            $invoice->update([
                'invoice_number' => 'INV-' . date('Y', strtotime($invoice->invoice_date)) . '-' . str_pad((string) $invoice->id, 6, '0', STR_PAD_LEFT),
            ]);

            return $invoice->fresh(['details', 'deliveries']);
        }, 3);
    }

    public function issueInvoice(Invoice $invoice): void
    {
        DB::transaction(function () use ($invoice) {
            $invoice = Invoice::query()->lockForUpdate()->with(['details.deliveryDetail.document', 'deliveries'])->findOrFail($invoice->id);
            if ($invoice->status !== 'Draft' || $invoice->details->isEmpty()) {
                throw ValidationException::withMessages(['invoice' => 'Hanya Invoice Draft yang memiliki detail dapat diterbitkan.']);
            }

            if ($invoice->deliveries->contains(fn ($d) => $d->status !== 'Posted' || (int) $d->customer_id !== (int) $invoice->customer_id)) {
                throw ValidationException::withMessages(['invoice' => 'Delivery sumber harus Posted dan berasal dari Customer yang sama.']);
            }

            foreach ($invoice->details as $line) {
                $source = $line->deliveryDetail;
                if (! $source || $source->document->status !== 'Posted') {
                    throw ValidationException::withMessages(['invoice' => 'Delivery Detail sumber tidak valid.']);
                }

                $otherQty = (int) DB::table('invoice_details as idt')
                    ->join('invoices as inv', 'inv.id', '=', 'idt.invoice_id')
                    ->where('idt.delivery_detail_id', $source->id)
                    ->where('inv.status', '!=', 'Void')
                    ->where('inv.id', '!=', $invoice->id)
                    ->sum('idt.quantity');

                if ($otherQty + (int) $line->quantity > (int) $source->quantity) {
                    throw ValidationException::withMessages(['invoice' => 'Akumulasi Invoice melebihi quantity Delivery sumber.']);
                }
            }

            $this->recalculateInvoice($invoice);
            $invoice->update(['status' => 'Issued', 'issued_by' => auth()->id(), 'issued_at' => now()]);
        }, 3);
    }

    public function voidInvoice(Invoice $invoice, string $reason): void
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reason' => 'Alasan Void wajib diisi.']);
        }
        DB::transaction(function () use ($invoice, $reason) {
            $invoice = Invoice::query()->lockForUpdate()->findOrFail($invoice->id);
            if ($invoice->status === 'Void') {
                throw ValidationException::withMessages(['invoice' => 'Invoice sudah Void.']);
            }
            $invoice->update(['status' => 'Void', 'voided_by' => auth()->id(), 'voided_at' => now(), 'void_reason' => trim($reason)]);
        }, 3);
    }

    private function recalculateInvoice(Invoice $invoice): void
    {
        $details = $invoice->details()->get();
        $hpp = (float) $details->sum(fn ($d) => (int) $d->quantity * (float) $d->hpp);
        $inc = (float) $details->sum(fn ($d) => (int) $d->quantity * (float) $d->inc_ppn);
        $invoice->update([
            'total_hpp' => $hpp,
            'total_ppn' => $inc - $hpp,
            'total_inc_ppn' => $inc,
        ]);
    }
}
