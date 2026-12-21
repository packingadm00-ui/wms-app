<?php

namespace App\Filament\Pages;

use App\Models\DeliveryNote;
use App\Services\DeliveryDocumentService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;
use App\Models\Vehicle;
use App\Filament\Pages\DeliveryNoteList;

class DeliveryNoteDetail extends Page
{
    protected string $view = 'filament.pages.delivery-note-detail';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Delivery Note Detail';
    protected static ?string $slug = 'delivery-note/detail/{record}';
    public int $record;
    public string $voidReason = '';
    public string $signatureExpedition = '';
    public string $signatureCreatedBy = '';
    public string $signatureReleasedBy = '';
    public string $signatureReceivedBy = '';

    public string $signatureApprovedBy = '';

    public bool $isEditing = false;

    public string $editNoteDate = '';

    public $editVehicleId = null;

    public ?string $editBatch = null;

    public string $editDriverName = '';

    public string $editNotes = '';
    public string $editSizeCode = 'A';

    public array $editQuantities = [];

    public function mount(int $record): void
    {
        $this->record = $record;
        $note = DeliveryNote::findOrFail($record);
        $this->signatureExpedition = (string) ($note->signature_expedition ?? '');
        $this->signatureCreatedBy = (string) ($note->signature_created_by ?? '');
        $this->signatureReleasedBy = (string) ($note->signature_released_by ?? '');
        $this->signatureReceivedBy = (string) ($note->signature_received_by ?? '');
        $this->signatureApprovedBy = (string) ($note->signature_approved_by ?? '');
    }

    public function saveSignatures(): void
    {
        $note = DeliveryNote::findOrFail($this->record);
        if ($note->status !== 'Draft') {
            Notification::make()->title('Paraf hanya dapat diubah saat Delivery Note masih Draft')->warning()->send();
            return;
        }
        $note->update([
            'signature_expedition' => trim($this->signatureExpedition) ?: null,
            'signature_created_by' => trim($this->signatureCreatedBy) ?: null,
            'signature_released_by' => trim($this->signatureReleasedBy) ?: null,
            'signature_received_by' => trim($this->signatureReceivedBy) ?: null,
            'signature_approved_by' => trim($this->signatureApprovedBy) ?: null,
        ]);
        unset($this->note);
        Notification::make()->title('Nama paraf berhasil disimpan')->success()->send();
    }

    public function getNoteProperty(): DeliveryNote
    {
        return DeliveryNote::with([
            'delivery',
            'delivery.details.purchaseOrderDetail.purchaseOrder',
            'delivery.details.item.article.articleName',
            'delivery.details.item.article.brand',
            'delivery.details.item.articleColour',

            'customer',
            'customerAddress',
            'vehicle',

            'details.deliveryDetail.purchaseOrderDetail.purchaseOrder',
            'details.deliveryDetail.item.article.articleName',
            'details.deliveryDetail.item.article.brand',
            'details.deliveryDetail.item.articleColour',
        ])->findOrFail($this->record);
    }
    public function issue(): void
    {
        try {
            app(DeliveryDocumentService::class)->issueDeliveryNote($this->note);
            unset($this->note);
            Notification::make()->title('Delivery Note berhasil diterbitkan')->success()->send();
        } catch (ValidationException $e) { throw $e; }
        catch (\Throwable $e) { report($e); Notification::make()->title('Gagal menerbitkan Delivery Note')->body($e->getMessage())->danger()->send(); }
    }

    public function void(): void
    {
        try {
            app(DeliveryDocumentService::class)->voidDeliveryNote($this->note, $this->voidReason);
            $this->voidReason = '';
            unset($this->note);
            Notification::make()->title('Delivery Note berhasil di-Void')->success()->send();
        } catch (ValidationException $e) { throw $e; }
        catch (\Throwable $e) { report($e); Notification::make()->title('Gagal Void Delivery Note')->body($e->getMessage())->danger()->send(); }
    }


    public function delete(): void
    {
        try {
            $deletedNumber = app(DeliveryDocumentService::class)
                ->deleteDeliveryNote($this->note);

            Notification::make()
                ->title('Surat Jalan berhasil dihapus')
                ->body("Nomor {$deletedNumber} sudah tidak digunakan.")
                ->success()
                ->send();

            $this->redirect(DeliveryNoteList::getUrl());

        } catch (ValidationException $e) {
            throw $e;

        } catch (\Throwable $e) {
            report($e);

            Notification::make()
                ->title('Gagal menghapus Surat Jalan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }


    public function startEdit(): void
    {
        $note = $this->note;

        if (! in_array($note->status, ['Draft', 'Posted'], true)) {
            Notification::make()
                ->title('Surat Jalan tidak dapat diedit')
                ->warning()
                ->send();

            return;
        }

        $this->editNoteDate = $note->note_date->format('Y-m-d');
        $this->editVehicleId = $note->vehicle_id;
        $this->editBatch = (string) ($note->batch ?? '');
        $this->editDriverName = (string) ($note->driver_name ?? '');
        $this->editNotes = (string) ($note->notes ?? '');
        $this->editSizeCode = strtoupper($note->size_code ?? 'A');

        $this->editQuantities = [];

        foreach ($note->details as $detail) {
            $this->editQuantities[$detail->delivery_detail_id] =
                (int) $detail->quantity;
        }

        $this->signatureExpedition = (string) ($note->signature_expedition ?? '');
        $this->signatureCreatedBy = (string) ($note->signature_created_by ?? '');
        $this->signatureReleasedBy = (string) ($note->signature_released_by ?? '');
        $this->signatureReceivedBy = (string) ($note->signature_received_by ?? '');
        $this->signatureApprovedBy = (string) ($note->signature_approved_by ?? '');

        $this->isEditing = true;
    }


    public function cancelEdit(): void
    {
        $this->isEditing = false;
        $this->editQuantities = [];

        unset($this->note);

        Notification::make()
            ->title('Perubahan dibatalkan')
            ->info()
            ->send();
    }


    public function saveEdit(): void
    {
        $this->validate([
            'editNoteDate' => ['required', 'date'],
            'editSizeCode' => ['required', 'in:A,B'],
            'editQuantities' => ['required', 'array'],
            'editVehicleId' => ['nullable', 'integer'],
            'editDriverName' => ['nullable', 'string', 'max:255'],
            'editNotes' => ['nullable', 'string'],
            'editBatch' => ['nullable', 'string', 'max:50'],
        ]);

        try {
            $note = $this->note;

            if (! in_array($note->status, ['Draft', 'Posted'], true)) {
                throw ValidationException::withMessages([
                    'editNoteDate' => 'Status Surat Jalan tidak mengizinkan perubahan.',
                ]);
            }

            app(DeliveryDocumentService::class)->updateDeliveryNote(
                $note,
                [
                    'note_date' => $this->editNoteDate,
                    'vehicle_id' => $this->editVehicleId,
                    'batch' => $this->editBatch,
                    'driver_name' => $this->editDriverName,
                    'notes' => $this->editNotes,
                    'size_code' => $this->editSizeCode,

                    'signature_expedition' => $this->signatureExpedition,
                    'signature_created_by' => $this->signatureCreatedBy,
                    'signature_released_by' => $this->signatureReleasedBy,
                    'signature_received_by' => $this->signatureReceivedBy,
                    'signature_approved_by' => $this->signatureApprovedBy,
                ],
                $this->editQuantities
            );

            $this->isEditing = false;
            $this->editQuantities = [];

            unset($this->note);

            Notification::make()
                ->title('Surat Jalan berhasil diperbarui')
                ->success()
                ->send();

        } catch (ValidationException $e) {
            throw $e;

        } catch (\Throwable $e) {
            report($e);

            Notification::make()
                ->title('Gagal memperbarui Surat Jalan')
                ->body($e->getMessage())
                ->danger()
                ->send();
        }
    }


    public function getEditSizesProperty(): array
    {
        return $this->editSizeCode === 'B'
            ? range(36, 46)
            : range(28, 38);
    }

    public function updatedEditSizeCode(): void
    {
        $allowedSizes = $this->getEditSizesProperty();

        foreach ($this->note->delivery->details as $line) {
            $size = (int) $line->item->size;

            // Hapus Qty ukuran yang tidak termasuk Size Code terpilih.
            if (! in_array($size, $allowedSizes, true)) {
                unset($this->editQuantities[$line->id]);
            }
        }
    }

    public function getEditGroupsProperty()
    {
        $note = $this->note;

        $lines = $note->delivery->details;
        $sizes = $this->getEditSizesProperty();

        $detailIds = $lines->pluck('id')->all();

        // Hitung alokasi dari SJ lain yang belum Void.
        $otherAllocations = DB::table('delivery_note_details as dnd')
            ->join('delivery_notes as dn', 'dn.id', '=', 'dnd.delivery_note_id')
            ->whereIn('dnd.delivery_detail_id', $detailIds)
            ->where('dn.id', '<>', $note->id)
            ->where('dn.status', '<>', 'Void')
            ->groupBy('dnd.delivery_detail_id')
            ->selectRaw('dnd.delivery_detail_id, SUM(dnd.quantity) as allocated')
            ->pluck('allocated', 'delivery_detail_id');

        // Sisakan hanya ukuran yang sesuai Size Code.
        $lines = $lines->filter(function ($line) use ($sizes) {
            return in_array((int) $line->item->size, $sizes, true);
        });

        // Tempelkan total alokasi SJ lain ke setiap baris.
        foreach ($lines as $line) {
            $line->setAttribute(
                'other_allocated',
                (int) ($otherAllocations[$line->id] ?? 0)
            );
        }

        // Kelompokkan berdasarkan PO, Article, dan Colour.
        return $lines->groupBy(function ($line) {
            return implode('|', [
                $line->purchaseOrderDetail->purchaseOrder->po_number,
                $line->item->article->article_no,
                $line->item->articleColour->colour_name,
            ]);
        });
    }



    public function getVehiclesProperty()
    {
        return Vehicle::query()
            ->where('is_active', true)
            ->orderBy('plate_number')
            ->get();
    }
}
