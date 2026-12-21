<?php

namespace App\Filament\Pages;

use App\Models\DeliveryDocument;
use App\Models\Invoice;
use App\Services\DeliveryDocumentService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NewInvoice extends Page
{
    protected string $view = 'filament.pages.new-invoice';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Create Invoice';
    protected static ?string $slug = 'invoices/create';

    public string $search = '';
    public array $selectedDeliveryIds = [];
    public string $invoiceDate = '';
    public string $dueDate = '';
    public string $paymentTerms = '';
    public string $notes = '';

    public function mount(): void
    {
        $this->invoiceDate = now()->toDateString();
        $deliveryId = request()->query('delivery');
        if ($deliveryId && DeliveryDocument::where('status', 'Posted')->whereKey($deliveryId)->exists()) {
            $this->selectedDeliveryIds = [(int) $deliveryId];
        }
    }

    public function toggleDelivery(int $deliveryId): void
    {
        $delivery = DeliveryDocument::query()->where('status', 'Posted')->find($deliveryId);
        if (! $delivery) return;

        $currentIds = collect($this->selectedDeliveryIds)->map(fn ($id) => (int) $id)->unique();
        if ($currentIds->contains($deliveryId)) {
            $this->selectedDeliveryIds = $currentIds->reject(fn ($id) => $id === $deliveryId)->values()->all();
            return;
        }

        if ($currentIds->isNotEmpty()) {
            $customerIds = DeliveryDocument::whereIn('id', $currentIds)->pluck('customer_id')->unique();
            if ($customerIds->count() !== 1 || (int) $customerIds->first() !== (int) $delivery->customer_id) {
                Notification::make()->title('Customer berbeda')->body('Satu Invoice hanya dapat menggabungkan Delivery dari Customer yang sama.')->warning()->send();
                return;
            }
        }

        $this->selectedDeliveryIds = $currentIds->push($deliveryId)->values()->all();
    }

    public function getDeliveriesProperty()
    {
        $selectedIds = collect($this->selectedDeliveryIds)->map(fn ($id) => (int) $id)->unique();
        $selectedCustomerId = $selectedIds->isEmpty() ? null : DeliveryDocument::whereIn('id', $selectedIds)->value('customer_id');

        return DeliveryDocument::query()->where('status', 'Posted')->with('customer')
            ->when($selectedCustomerId, fn ($q) => $q->where('customer_id', $selectedCustomerId))
            ->when(trim($this->search) !== '', function ($q) {
                $term = '%' . addcslashes(trim($this->search), '%_\\') . '%';
                $q->where(fn ($w) => $w->where('delivery_number', 'like', $term)
                    ->orWhereHas('customer', fn ($c) => $c->where('customer_name', 'like', $term)));
            })
            ->latest('delivery_date')->limit(200)->get()
            ->filter(function ($delivery) {
                $available = DB::table('delivery_details as dd')
                    ->leftJoin('invoice_details as idt', 'idt.delivery_detail_id', '=', 'dd.id')
                    ->leftJoin('invoices as inv', function ($join) {
                        $join->on('inv.id', '=', 'idt.invoice_id')->where('inv.status', '!=', 'Void');
                    })
                    ->where('dd.delivery_document_id', $delivery->id)
                    ->select('dd.id', 'dd.quantity')
                    ->groupBy('dd.id', 'dd.quantity')
                    ->havingRaw('dd.quantity - COALESCE(SUM(CASE WHEN inv.id IS NOT NULL THEN idt.quantity ELSE 0 END),0) > 0')
                    ->count();
                return $available > 0;
            })->values();
    }

    public function getSelectedCustomerProperty(): ?string
    {
        $ids = collect($this->selectedDeliveryIds)->map(fn ($id) => (int) $id)->unique();
        if ($ids->isEmpty()) return null;
        $deliveries = DeliveryDocument::whereIn('id', $ids)->get(['id', 'customer_id']);
        if ($deliveries->count() !== $ids->count() || $deliveries->pluck('customer_id')->unique()->count() !== 1) return null;
        return optional($deliveries->first()->customer)->customer_name
            ?? \App\Models\Customer::whereKey($deliveries->first()->customer_id)->value('customer_name');
    }

    public function getSelectedSummaryProperty(): array
    {
        $ids = collect($this->selectedDeliveryIds)->map(fn ($id) => (int) $id)->unique();
        if ($ids->isEmpty()) return ['count' => 0, 'qty' => 0, 'hpp' => 0, 'inc' => 0];
        $rows = DB::table('delivery_details as dd')
            ->join('delivery_documents as doc', 'doc.id', '=', 'dd.delivery_document_id')
            ->leftJoin('invoice_details as idt', 'idt.delivery_detail_id', '=', 'dd.id')
            ->leftJoin('invoices as inv', function ($join) {
                $join->on('inv.id', '=', 'idt.invoice_id')->where('inv.status', '!=', 'Void');
            })
            ->whereIn('doc.id', $ids)->where('doc.status', 'Posted')
            ->groupBy('dd.id', 'dd.quantity', 'dd.hpp', 'dd.inc_ppn')
            ->selectRaw('GREATEST(dd.quantity - COALESCE(SUM(CASE WHEN inv.id IS NOT NULL THEN idt.quantity ELSE 0 END),0),0) as remaining')
            ->selectRaw('dd.hpp, dd.inc_ppn')->get();
        return [
            'count' => $ids->count(),
            'qty' => (int) $rows->sum('remaining'),
            'hpp' => (float) $rows->sum(fn ($r) => $r->remaining * $r->hpp),
            'inc' => (float) $rows->sum(fn ($r) => $r->remaining * $r->inc_ppn),
        ];
    }

    public function getSelectedPreviewProperty()
    {
        $ids = collect($this->selectedDeliveryIds)->map(fn ($id) => (int) $id)->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        $deliveries = DeliveryDocument::query()
            ->whereIn('id', $ids)
            ->where('status', 'Posted')
            ->with([
                'details.item.article.articleName',
                'details.item.articleColour',
                'details.purchaseOrderDetail.purchaseOrder',
            ])
            ->get();

        $detailIds = $deliveries->flatMap(fn ($delivery) => $delivery->details->pluck('id'))->unique();
        $invoicedQuantities = DB::table('invoice_details as idt')
            ->join('invoices as inv', 'inv.id', '=', 'idt.invoice_id')
            ->whereIn('idt.delivery_detail_id', $detailIds)
            ->where('inv.status', '!=', 'Void')
            ->groupBy('idt.delivery_detail_id')
            ->selectRaw('idt.delivery_detail_id, SUM(idt.quantity) as quantity')
            ->pluck('quantity', 'delivery_detail_id');

        return $deliveries->flatMap(function ($delivery) use ($invoicedQuantities) {
            return $delivery->details->map(function ($detail) use ($delivery, $invoicedQuantities) {
                $remaining = max(0, (int) $detail->quantity - (int) ($invoicedQuantities[$detail->id] ?? 0));
                if ($remaining < 1) {
                    return null;
                }

                $item = $detail->item;
                $article = $item?->article;

                return [
                    'delivery_number' => $delivery->delivery_number,
                    'po_number' => $detail->purchaseOrderDetail?->purchaseOrder?->po_number ?? '-',
                    'article_no' => $article?->article_no ?? '-',
                    'article_name' => $article?->articleName?->article_name ?? '-',
                    'colour' => $item?->articleColour?->colour_name ?? '-',
                    'size' => $item?->size ?? '-',
                    'quantity' => $remaining,
                ];
            })->filter();
        })->values();
    }

    public function createDraft()
    {
        try {
            $invoice = app(DeliveryDocumentService::class)->createInvoiceDraft([
                'invoice_date' => $this->invoiceDate,
                'due_date' => $this->dueDate,
                'payment_terms' => $this->paymentTerms,
                'notes' => $this->notes,
            ], $this->selectedDeliveryIds);

            Notification::make()->title('Invoice Draft berhasil dibuat')->body($invoice->invoice_number)->success()->send();
            return redirect()->to(InvoiceList::getUrl());
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->title('Gagal membuat Invoice')->body($e->getMessage())->danger()->send();
        }
    }
}
