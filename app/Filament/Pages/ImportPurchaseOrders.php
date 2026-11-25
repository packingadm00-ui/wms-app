<?php

namespace App\Filament\Pages;

use App\Imports\PurchaseOrderImport;
use App\Models\PurchaseOrder;
use App\Models\PurchaseOrderDetail;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Livewire\WithFileUploads;
use Maatwebsite\Excel\Facades\Excel;
use Throwable;

class ImportPurchaseOrders extends Page
{
    use WithFileUploads;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-up-tray';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.import-purchase-orders';

    public $file = null;

    public array $previewHeaders = [];

    public array $previewDetails = [];

    public array $previewErrors = [];

    public bool $hasPreview = false;

    public string $duplicateHandling = 'skip';

    public array $results = [];

    public bool $importCompleted = false;

    public function previewImport(): void
    {
        $this->validate([
            'file' => 'required|file|mimes:xlsx,xls|max:10240',
        ]);

        try {
            $import = new PurchaseOrderImport();

            Excel::import($import, $this->file->getRealPath());

            $import->validateAll();

            $this->previewHeaders = array_values($import->headers);
            $this->previewDetails = array_values($import->details);
            $this->previewErrors = $import->errors;

            $this->hasPreview = true;
            $this->importCompleted = false;
            $this->results = [];

            Notification::make()
                ->title('Preview berhasil dibuat')
                ->success()
                ->send();

        } catch (Throwable $e) {
            Log::error('Purchase Order Preview Error: ' . $e->getMessage());

            Notification::make()
                ->title('Gagal membaca file Excel')
                ->body('Periksa format file dan nama kedua sheet. Detail error tersimpan di Laravel log.')
                ->danger()
                ->send();
        }
    }

    public function confirmImport(): void
    {
        if (!$this->hasPreview || !$this->file) {
            Notification::make()
                ->title('Preview belum tersedia')
                ->body('Upload file dan lakukan Preview terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        if (!in_array($this->duplicateHandling, ['skip', 'update'], true)) {
            Notification::make()
                ->title('Pilihan duplicate handling tidak valid.')
                ->danger()
                ->send();

            return;
        }

        try {
            // Baca ulang file agar data yang disimpan selalu berasal
            // dari file yang sedang di-upload.
            $import = new PurchaseOrderImport();

            Excel::import($import, $this->file->getRealPath());

            $import->validateAll();

            $headers = $import->headers;
            $details = $import->details;
            $errors = $import->errors;

            $counts = [
                'headers_inserted' => 0,
                'headers_updated' => 0,
                'headers_skipped' => 0,
                'details_inserted' => 0,
                'details_updated' => 0,
                'details_skipped' => 0,
                'failed' => count($errors),
            ];

            DB::transaction(function () use ($headers, $details, &$counts) {

                foreach ($headers as $poNumber => $header) {

                    $existingPO = PurchaseOrder::where(
                        'po_number',
                        $poNumber
                    )->first();

                    // Skip seluruh PO jika sudah ada.
                    if ($existingPO && $this->duplicateHandling === 'skip') {
                        $counts['headers_skipped']++;

                        foreach ($details as $detail) {
                            if ($detail['po_number'] === $poNumber) {
                                $counts['details_skipped']++;
                            }
                        }

                        continue;
                    }

                    // Buat PO baru atau update header PO lama.
                    if ($existingPO) {
                        $existingPO->update([
                            'customer_address_id' => $header['customer_address_id'],
                            'po_date' => $header['po_date'],
                            'etd' => $header['etd'],
                            'po_category' => $existingPO->po_category ?? $header['po_category'],
                            'status' => $header['status'],
                            'notes' => $header['notes'],
                        ]);

                        $purchaseOrder = $existingPO;
                        $counts['headers_updated']++;

                    } else {
                        $purchaseOrder = PurchaseOrder::create([
                            'po_number' => $header['po_number'],
                            'customer_id' => $header['customer_id'],
                            'order_month' => $header['order_month'],
                            'order_year' => $header['order_year'],
                            'po_date' => $header['po_date'],
                            'etd' => $header['etd'],
                            'po_category' => $header['po_category'],
                            'customer_address_id' => $header['customer_address_id'],
                            'status' => $header['status'],
                            'notes' => $header['notes'],
                        ]);

                        $counts['headers_inserted']++;
                    }

                    // Proses detail untuk PO tersebut.
                    foreach ($details as $detail) {

                        if ($detail['po_number'] !== $poNumber) {
                            continue;
                        }

                        $existingDetail = PurchaseOrderDetail::where(
                            'purchase_order_id',
                            $purchaseOrder->id
                        )
                        ->where('item_id', $detail['item_id'])
                        ->first();

                        $detailData = [
                            'quantity' => $detail['quantity'],
                            'unit_price' => $detail['HPP'],
                            'FOB' => $detail['FOB'],
                            'HPP' => $detail['HPP'],
                            'INC_PPN' => $detail['INC_PPN'],
                        ];

                        if ($existingDetail) {
                            // Update quantity dan snapshot harga terbaru.
                            $existingDetail->update($detailData);

                            $counts['details_updated']++;

                        } else {
                            // Tambahkan detail baru.
                            $purchaseOrder->details()->create([
                                'item_id' => $detail['item_id'],
                                ...$detailData,
                            ]);

                            $counts['details_inserted']++;
                        }
                    }
                }
            });

            $this->results = $counts;
            $this->importCompleted = true;

            Notification::make()
                ->title('Import Purchase Order berhasil')
                ->body('Data PO berhasil diproses ke database.')
                ->success()
                ->send();

        } catch (Throwable $e) {
            Log::error('Purchase Order Confirm Import Error: ' . $e->getMessage());

            Notification::make()
                ->title('Import gagal')
                ->body('Tidak ada perubahan transaksi yang disimpan. Periksa Laravel log untuk detail error.')
                ->danger()
                ->send();
        }
    }
}
