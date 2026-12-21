<?php

namespace App\Filament\Pages;

use App\Models\DeliveryDocument;
use App\Services\DeliveryService;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Livewire\WithPagination;

class DeliveryList extends Page
{
    use WithPagination;
    protected string $view = 'filament.pages.delivery-list';
    protected static ?string $navigationLabel = 'Delivery List';
    protected static ?string $title = 'Delivery';
    protected static string|\UnitEnum|null $navigationGroup = 'Delivery';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';
    protected static ?int $navigationSort = 1;
    protected static ?string $slug = 'delivery';

    public string $search = '';
    public string $statusFilter = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public ?int $deleteDocumentId = null;
    public string $deleteDocumentNumber = '';
    public string $deleteDocumentStatus = '';
    public string $deleteReason = '';

    public function getDocumentsProperty()
    {
        return DeliveryDocument::query()
            ->with(['customer', 'details.purchaseOrderDetail.purchaseOrder', 'details.item.article'])
            ->when($this->statusFilter !== '', fn (Builder $q) => $q->where('status', $this->statusFilter))
            ->when($this->dateFrom !== '', fn (Builder $q) => $q->whereDate('delivery_date', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn (Builder $q) => $q->whereDate('delivery_date', '<=', $this->dateTo))
            ->when(trim($this->search) !== '', function (Builder $q) {
                $term = '%' . addcslashes(trim($this->search), '%_\\') . '%';
                $q->where(function (Builder $where) use ($term) {
                    $where->where('delivery_number', 'like', $term)
                        ->orWhereHas('customer', fn (Builder $c) => $c->where('customer_name', 'like', $term))
                        ->orWhereHas('details.purchaseOrderDetail.purchaseOrder', fn (Builder $po) => $po->where('po_number', 'like', $term))
                        ->orWhereHas('details.item.article', fn (Builder $a) => $a->where('article_no', 'like', $term));
                });
            })
            ->latest('delivery_date')->latest('id')->paginate(15);
    }

    public function getSummaryProperty(): array
    {
        $base = DeliveryDocument::query();
        return [
            'total' => (clone $base)->count(),
            'draft' => (clone $base)->where('status', 'Draft')->count(),
            'posted' => (clone $base)->where('status', 'Posted')->count(),
            'quantity' => (int) \Illuminate\Support\Facades\DB::table('delivery_details as dd')
                ->join('delivery_documents as doc', 'doc.id', '=', 'dd.delivery_document_id')
                ->where('doc.status', 'Posted')->sum('dd.quantity'),
        ];
    }

    public function openDeleteDocumentModal(int $documentId): void
    {
        $document = DeliveryDocument::query()->findOrFail($documentId);

        if (! in_array($document->status, ['Draft', 'Posted'], true)) {
            throw ValidationException::withMessages(['delivery' => 'Delivery berstatus Reversed tidak dapat dihapus.']);
        }

        $this->deleteDocumentId = $document->id;
        $this->deleteDocumentNumber = $document->delivery_number;
        $this->deleteDocumentStatus = $document->status;
        $this->deleteReason = '';
    }

    public function cancelDeleteDocument(): void
    {
        $this->reset(['deleteDocumentId', 'deleteDocumentNumber', 'deleteDocumentStatus', 'deleteReason']);
    }

    public function deleteDocument(): void
    {
        if (! $this->deleteDocumentId) {
            return;
        }

        try {
            $document = DeliveryDocument::query()->findOrFail($this->deleteDocumentId);

            if ($document->status === 'Draft') {
                app(DeliveryService::class)->deleteDraftDocument($document);
                Notification::make()->title('Delivery Draft berhasil dihapus')->success()->send();
            } elseif ($document->status === 'Posted') {
                app(DeliveryService::class)->reverse($document, $this->deleteReason);
                Notification::make()->title('Delivery berhasil di-Reverse')->body('Dokumen tetap tersimpan dengan status Reversed.')->success()->send();
            } else {
                throw ValidationException::withMessages(['delivery' => 'Delivery berstatus Reversed tidak dapat dihapus.']);
            }

            $this->cancelDeleteDocument();
            $this->resetPage();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            Notification::make()->title('Gagal memproses penghapusan Delivery')->body($exception->getMessage())->danger()->send();
        }
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatusFilter(): void { $this->resetPage(); }
    public function updatedDateFrom(): void { $this->resetPage(); }
    public function updatedDateTo(): void { $this->resetPage(); }

    public function resetFilters(): void
    {
        $this->reset(['search', 'statusFilter', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }
}
