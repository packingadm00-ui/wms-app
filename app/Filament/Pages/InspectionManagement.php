<?php

namespace App\Filament\Pages;

use App\Models\AllocationDocument;
use App\Models\InspectionDocument;
use App\Services\InspectionService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use Throwable;

class InspectionManagement extends Page
{
    protected static ?string $navigationLabel = 'Inspection Result';
    protected static ?string $title = 'Inspection Result';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clipboard-document-check';
    protected static string|\UnitEnum|null $navigationGroup = 'Stock';
    protected static ?int $navigationSort = 1;
    protected string $view = 'filament.pages.inspection-management';

    public ?int $inspectionDocumentId = null;
    public array $rows = [];
    public ?string $inspectionDate = null;
    public ?string $notes = null;

    public function mount(): void
    {
        $this->inspectionDate = now()->toDateString();

        $inspectionId = request()->query('inspection');
        if ($inspectionId && is_numeric($inspectionId)) {
            $this->loadInspection((int) $inspectionId);
        }
    }

    public function getPostedAllocationsProperty()
    {
        return AllocationDocument::query()
            ->where('status', 'Posted')
            ->with(['details.inspectionDetail'])
            ->withCount('details')
            ->orderByDesc('allocation_date')
            ->orderByDesc('id')
            ->get();
    }

    public function getInspectionDocumentProperty(): ?InspectionDocument
    {
        if (! $this->inspectionDocumentId) {
            return null;
        }

        return InspectionDocument::query()
            ->with([
                'allocationDocument.details.purchaseOrderDetail.purchaseOrder',
                'allocationDocument.details.item.article.articleName',
                'allocationDocument.details.item.articleColour',
                'details',
            ])
            ->find($this->inspectionDocumentId);
    }

    public function openInspection(int $allocationDocumentId): void
    {
        try {
            $document = app(InspectionService::class)->getOrCreateForAllocation(
                $allocationDocumentId,
                Auth::id()
            );

            $this->loadInspection($document->id);
            Notification::make()->title('Inspection dibuka')->success()->send();
        } catch (Throwable $e) {
            report($e);
            Notification::make()
                ->title('Tidak dapat membuka Inspection')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function loadInspection(int $inspectionDocumentId): void
    {
        $document = InspectionDocument::query()
            ->with(['allocationDocument.details', 'details'])
            ->findOrFail($inspectionDocumentId);

        abort_unless($document->allocationDocument?->status === 'Posted', 404);

        $this->inspectionDocumentId = $document->id;
        $this->inspectionDate = $document->inspection_date?->format('Y-m-d') ?? now()->toDateString();
        $this->notes = $document->notes;

        $this->rows = [];
        foreach ($document->allocationDocument->details as $allocationDetail) {
            $result = $document->details->firstWhere('allocation_detail_id', $allocationDetail->id);

            $this->rows[$allocationDetail->id] = [
                'bongkar_qty' => (int) ($result?->bongkar_qty ?? 0),
                'b_grade_qty' => (int) ($result?->b_grade_qty ?? 0),
                'inspect_100_qty' => (int) ($result?->inspect_100_qty ?? 0),
                'remark' => $result?->remark,
            ];
        }
    }

    public function saveInspection(): void
    {
        if (! $this->inspectionDocumentId) {
            return;
        }

        try {
            app(InspectionService::class)->saveResults(
                $this->inspectionDocumentId,
                $this->rows,
                $this->inspectionDate,
                Auth::id(),
                $this->notes
            );

            Notification::make()
                ->title('Inspection berhasil disimpan')
                ->success()
                ->send();
        } catch (Throwable $e) {
            report($e);
            Notification::make()
                ->title('Gagal menyimpan Inspection')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function completeInspection(): void
    {
        if (! $this->inspectionDocumentId) {
            return;
        }

        try {
            app(InspectionService::class)->saveResults(
                $this->inspectionDocumentId,
                $this->rows,
                $this->inspectionDate,
                Auth::id(),
                $this->notes
            );

            app(InspectionService::class)->complete($this->inspectionDocumentId, Auth::id());
            Notification::make()
                ->title('Inspection berhasil diselesaikan')
                ->body('Hasil Inspection tetap dapat diedit sesuai aturan operasional.')
                ->success()
                ->send();
        } catch (Throwable $e) {
            report($e);
            Notification::make()
                ->title('Inspection belum dapat diselesaikan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }

        $this->loadInspection($this->inspectionDocumentId);
    }

    public function cancelInspection(): void
    {
        if (! $this->inspectionDocumentId) {
            return;
        }

        try {
            $document = app(InspectionService::class)->cancelCompleted(
                $this->inspectionDocumentId,
                Auth::id()  
            );

            $this->loadInspection($document->id);
            Notification::make()
                ->title('Inspection berhasil dibatalkan')
                ->body('Stock Ledger telah dibuatkan transaksi reversal.')
                ->success()
                ->send();
        } catch (Throwable $e) {
            report($e);
            Notification::make()
                ->title('Inspection gagal dibatalkan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    public function deleteDraftInspection(): void
    {
        if (! $this->inspectionDocumentId) {
            return;
        }

        try {
            app(InspectionService::class)->deleteDraft($this->inspectionDocumentId);

            $this->inspectionDocumentId = null;
            $this->rows = [];
            $this->notes = null;
            $this->inspectionDate = now()->toDateString();

            Notification::make()
                ->title('Draft Inspection berhasil dihapus')
                ->body('Allocation tetap berstatus Posted, dan dapat dibuka kembali untuk membuat Draft Inspection baru.')
                ->success()
                ->send();
        } catch (Throwable $e) {
            report($e);
            Notification::make()
                ->title('Draft Inspection gagal dihapus')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }

    

    public function backToList(): void
    {
        $this->inspectionDocumentId = null;
        $this->rows = [];
    }

    protected function getViewData(): array
    {
        return [
            'postedAllocations' => $this->postedAllocations,
            'inspectionDocument' => $this->inspectionDocument,
        ];
    }
}
