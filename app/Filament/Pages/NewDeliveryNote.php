<?php

namespace App\Filament\Pages;

use App\Models\DeliveryDocument;
use App\Models\Vehicle;
use App\Services\DeliveryDocumentService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class NewDeliveryNote extends Page
{
    protected string $view = 'filament.pages.new-delivery-note';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Create Delivery Note';
    protected static ?string $slug = 'delivery-note/create';

    public ?int $deliveryId = null;
    public string $noteDate = '';
    public ?string $vehicleId = null;
    public ?string $batch = null;
    public string $driverName = '';
    public string $notes = '';
    public string $signatureExpedition = '';
    public string $signatureCreatedBy = '';
    public string $signatureReleasedBy = '';
    public string $signatureReceivedBy = '';
    public string $articleSearch = '';
    public array $quantities = [];
    public array $selectedGroups = [];

    public function mount(): void
    {
        $this->noteDate = now()->toDateString();
        $requested = request()->query('delivery');
        if ($requested && DeliveryDocument::where('status', 'Posted')->whereKey($requested)->exists()) {
            $this->deliveryId = (int) $requested;
        }
    }

    public function getDeliveriesProperty()
    {
        return DeliveryDocument::query()->where('status', 'Posted')
            ->with('customer')->latest('delivery_date')->get();
    }

    public function getDeliveryProperty(): ?DeliveryDocument
    {
        if (! $this->deliveryId) return null;
        return DeliveryDocument::query()->with(['customer', 'customerAddress', 'details.purchaseOrderDetail.purchaseOrder', 'details.item.article.articleName', 'details.item.articleColour'])
            ->where('status', 'Posted')->find($this->deliveryId);
    }

    public function getAvailableLinesProperty(): Collection
    {
        if (! $this->delivery) return collect();

        return $this->delivery->details->map(function ($detail) {
            $used = (int) DB::table('delivery_note_details as dnd')
                ->join('delivery_notes as dn', 'dn.id', '=', 'dnd.delivery_note_id')
                ->where('dnd.delivery_detail_id', $detail->id)
                ->where('dn.status', '!=', 'Void')
                ->sum('dnd.quantity');
            $detail->note_available = max(0, (int) $detail->quantity - $used);
            return $detail;
        })->filter(fn ($detail) => $detail->note_available > 0)->values();
    }

    public function getSearchResultsProperty(): Collection
    {
        $term = mb_strtolower(trim($this->articleSearch));
        if (! $this->delivery || $term === '') return collect();

        return $this->availableLines
            ->filter(fn ($line) =>
                in_array(
                    (int) $line->item->size,
                    $this->sizeRange,
                    true
                )
            )
            ->filter(fn ($line) => str_contains(mb_strtolower((string) $line->item->article->article_no), $term))
            ->groupBy(fn ($line) => implode('|', [
                $line->purchaseOrderDetail->purchaseOrder->po_number,
                $line->item->article->article_no,
                $line->item->articleColour->colour_name,
            ]))
            ->map(function (Collection $lines, string $key) {
                $first = $lines->first();
                return [
                    'key' => $key,
                    'line_ids' => $lines->pluck('id')->map(fn ($id) => (int) $id)->all(),
                    'first' => $first,
                    'available_total' => (int) $lines->sum('note_available'),
                    'sizes' => $lines->pluck('item.size')->map(fn ($size) => (int) $size)->sort()->values()->all(),
                ];
            })->values();
    }

    public function addArticle(array $lineIds): void
    {
        $available = $this->availableLines->keyBy('id');
        $added = 0;
        foreach ($lineIds as $lineId) {
            $line = $available->get((int) $lineId);
            if (! $line) continue;
            $this->selectedGroups[(string) $line->id] = true;
            $this->quantities[(string) $line->id] ??= 0;
            $added++;
        }

        if ($added) {
            Notification::make()->title('Article ditambahkan')->body('Semua size yang masih tersedia sudah ditambahkan.')->success()->send();
        }
    }

    public function removeArticle(array $lineIds): void
    {
        foreach ($lineIds as $lineId) {
            unset($this->selectedGroups[(string) $lineId], $this->quantities[(string) $lineId]);
        }
    }

    public function updatedDeliveryId(): void
    {
        $this->articleSearch = '';
        $this->selectedGroups = [];
        $this->quantities = [];
    }

    public function getSelectedLinesProperty(): Collection
    {
        if (! $this->delivery || empty($this->selectedGroups)) return collect();
        return $this->availableLines->filter(fn ($line) => isset($this->selectedGroups[(string) $line->id]))->values();
    }

    public function getVehiclesProperty()
    {
        return Vehicle::query()->where('is_active', true)->orderBy('plate_number')->get();
    }

    public function saveDraft()
    {
        try {
            $safeQuantities = collect($this->quantities)
                ->filter(fn ($qty, $id) => isset($this->selectedGroups[(string) $id]))
                ->all();

            $note = app(DeliveryDocumentService::class)->createDeliveryNoteDraft([
                'delivery_document_id' => $this->deliveryId,
                'note_date' => $this->noteDate,
                'vehicle_id' => $this->vehicleId,
                'batch' => $this->batch,
                'driver_name' => $this->driverName,
                'size_code' => $this->sizeCode,
                'notes' => $this->notes,
                'signature_expedition' => $this->signatureExpedition,
                'signature_created_by' => $this->signatureCreatedBy,
                'signature_released_by' => $this->signatureReleasedBy,
                'signature_received_by' => $this->signatureReceivedBy,
            ], $safeQuantities);

            Notification::make()->title('Draft Delivery Note tersimpan')->body($note->note_number)->success()->send();
            return redirect()->to(DeliveryNoteList::getUrl());
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            Notification::make()->title('Gagal membuat Delivery Note')->body($e->getMessage())->danger()->send();
        }
    }
    public string $sizeCode = 'A';

    public function getSizeRangeProperty(): array
    {
        return $this->sizeCode === 'B'
            ? range(36, 46)
            : range(28, 38);
    }

    public function updatedSizeCode(): void 
    {
        $this->selectedGroups = [];
        $this->quantities = [];
        $this->articleSearch = '';
    }
}
