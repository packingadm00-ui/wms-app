<?php

namespace App\Filament\Pages;

use App\Models\DeliveryDocument;
use App\Services\DeliveryService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

class DeliveryDetail extends Page
{
    protected string $view = 'filament.pages.delivery-detail';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Delivery Detail';
    protected static ?string $slug = 'delivery/{record}/view';

    public int $record;
    public string $reversalReason = '';
    public array $draftQuantities = [];
    public array $draftAvailable = [];

    public function mount(int $record): void
    {
        $this->record = $record;
        $document = $this->getDocumentProperty();
        if ($document->status === 'Draft') {
            $this->draftQuantities = $document->details->pluck('quantity', 'id')->map(fn ($qty) => (int) $qty)->all();
            foreach ($document->details as $detail) {
                $this->draftAvailable[$detail->id] = (int) DB::table('stock_ledger_entries')
                    ->where('purchase_order_detail_id', $detail->purchase_order_detail_id)
                    ->where('item_id', $detail->item_id)
                    ->where('bucket', \App\Services\StockLedgerService::RELEASE)
                    ->sum('quantity');
            }
        }
    }

    public function getDocumentProperty(): DeliveryDocument
    {
        return DeliveryDocument::query()
            ->with([
                'customer', 'customerAddress', 'vehicle', 'createdBy', 'postedBy', 'reversedBy',
                'details.purchaseOrderDetail.purchaseOrder',
                'details.item.article.articleName', 'details.item.articleColour',
                'details.sources.allocationDetail',
            ])
            ->findOrFail($this->record);
    }

    public function saveDraftChanges(): void
    {
        try {
            app(DeliveryService::class)->updateDraftQuantities($this->document, $this->draftQuantities);
            $fresh = $this->getDocumentProperty();
            $this->draftQuantities = $fresh->details->pluck('quantity', 'id')->map(fn ($qty) => (int) $qty)->all();
            $this->draftAvailable = [];
            foreach ($fresh->details as $detail) {
                $this->draftAvailable[$detail->id] = (int) DB::table('stock_ledger_entries')->where('purchase_order_detail_id', $detail->purchase_order_detail_id)->where('item_id', $detail->item_id)->where('bucket', \App\Services\StockLedgerService::RELEASE)->sum('quantity');
            }
            unset($this->document);
            Notification::make()->title('Perubahan Draft berhasil disimpan')->success()->send();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            Notification::make()->title('Gagal menyimpan Draft')->body($exception->getMessage())->danger()->send();
        }
    }

    public function postDelivery(): void
    {
        try {
            app(DeliveryService::class)->post($this->document);
            unset($this->document);
            Notification::make()->title('Delivery berhasil di-Post')->success()->send();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            Notification::make()->title('Gagal Post Delivery')->body($exception->getMessage())->danger()->send();
        }
    }

    public function reverseDelivery(): void
    {
        try {
            app(DeliveryService::class)->reverse($this->document, $this->reversalReason);
            unset($this->document);
            $this->reversalReason = '';
            Notification::make()->title('Delivery berhasil di-Reverse')->success()->send();
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            Notification::make()->title('Gagal Reverse Delivery')->body($exception->getMessage())->danger()->send();
        }
    }
}
