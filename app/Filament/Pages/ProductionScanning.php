<?php

namespace App\Filament\Pages;

use App\Models\Location;
use App\Models\ProductionReceipt;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PhpParser\Node\Expr\BinaryOp\NotIdentical;
use Throwable;
use App\Models\Item;
use App\Models\ProductionReceiptDetail;
use App\Models\ProductionScanLog;
use Illuminate\Support\Facades\DB;
use App\Exports\ProductionReceivingExport;
use Maatwebsite\Excel\Facades\Excel;
use Filament\Actions\Action;


class ProductionScanning extends Page 
{
    
    
    protected static ?string $navigationLabel = 'Production Receiving';

    protected static ?string $title = 'Production Receiving';
    
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-qr-code';

    protected static string|\UnitEnum|null $navigationGroup = 'Production';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.production-scanning';

    public array $locations = [];

    public $production_date = null;

    public $hour_period = null;

    public $line_name = '';

    public $lori_number = '';

    public $location_id = null;

    public $receipt_id = null;

    public $receipt_number = null;

    public $barcode = '';

    public $manual_quantity = 1;

    public $input_method = 'Scan';

    
    public function mount(): void
    {
        $this->production_date = now()->toDateString();

        $this->hour_period = now()->format('H:00');

        $location = Location::where('location_code', 'PRD-001')
            ->where('is_active', true)
            ->first();

        if ($location) {
            $this->location_id = $location->id;
        }

        $this->locations = Location::where('location_code', 'PRD-001')
            ->where('is_active', true)
            ->get(['id', 'location_code', 'location_name'])
            ->map(fn ($location) => [
                'id' => $location->id,
                'label' => $location->location_code . ' - ' . $location->location_name,
            ])
            ->toArray();

        // Open existing receipt when accessed from Receiving History
        $receiptId = request()->query('receipt');

        if ($receiptId && is_numeric($receiptId)) {
            $this->openReceipt((int) $receiptId);
        }
    }

    public function createReceipt(): void
    {
        $validated = $this->validate([
            'production_date' => ['required', 'date'],
            'hour_period' => ['required', 'date_format:H:i'],
            'line_name' => ['required', 'string', 'max:50'],
            'lori_number' => ['required', 'string', 'max:50'],
            'location_id' => [
            'required',
                Rule::exists('locations', 'id')
                    ->where('is_active', true)
                    ->where('location_code', 'PRD-001')
            ],
        ]);

            try {
                $receipt = ProductionReceipt::create([
                    'receipt_number' => 'PR-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(4)),
                    'production_date' => $validated['production_date'],
                    'hour_period' => $validated['hour_period'] . ':00',
                    'line_name' => trim($validated['line_name']),
                    'lori_number' => trim($validated['lori_number']),
                    'location_id' => $validated['location_id'],
                    'received_by' => auth()->id(),
                    'status' => 'Draft',
                ]);

                $this->receipt_id = $receipt->id;
                $this->receipt_number = $receipt->receipt_number;

                Notification::make()
                    ->title('Production Receipt berhasil dibuat')
                    ->body('Receipt Number: ' . $receipt->receipt_number)
                    ->success()
                    ->send();

            } catch (Throwable $e) {
                report($e);

                Notification::make()
                    ->title('Gagal membuat Production Receipt')
                    ->body('Periksa apakah kombinasi tanggal, jam, Line, dan Lori sudah pernah digunakan.')
                    ->danger()
                    ->send();
            }
        }
        public function scanItem() : void 
        {
            $this->input_method = 'Scan';

            $this->processItem(1, 'Scan');
        }

    public function addManualItem(): void
    {
            $this->validate([
                'manual_quantity' => ['required', 'integer', 'min:1'],
            ]);

            $this->input_method = 'Manual';

            $this->processItem((int) $this->manual_quantity, 'Manual');
    }

    private function processItem(int $quantity, string $method): void
    {
            if (!$this->receipt_id) {
                Notification::make()
                    ->title('Production Receipt belum dibuat')
                    ->warning()
                    ->send();

            return;
            }

            $this->validate([
            'barcode' => ['required', 'string'],
        ]);

        $receipt = ProductionReceipt::find($this->receipt_id);

        if (!$receipt || $receipt->status !== 'Draft') {
            Notification::make()
                ->title('Receipt tidak tersedia atau sudah dikunci')
                ->danger()
                ->send();

            return;
        }

        $item = Item::with(['article.brand', 'article.articleName', 'articleColour'])
            ->where('barcode', trim($this->barcode))
            ->where('is_active', true)
            ->first();

        if (!$item) {
            Notification::make()
                ->title('Barcode tidak ditemukan')
                ->body('Periksa barcode pada Master Item.')
                ->danger()
                ->send();

            $this->reset('barcode');

            return;
        }

        try {
            DB::transaction(function () use ($receipt, $item, $quantity, $method) {

                $detail = ProductionReceiptDetail::firstOrCreate(
                    [
                        'production_receipt_id' => $receipt->id,
                        'item_id' => $item->id,
                    ],
                    [
                        'quantity' => 0,
                        'input_method' => $method,
                    ]
                );

                $detail->increment('quantity', $quantity);

                if ($detail->input_method !== $method) {
                    $detail->update([
                        'input_method' => 'Mixed',
                    ]);
                }

                ProductionScanLog::create([
                    'production_receipt_id' => $receipt->id,
                    'item_id' => $item->id,
                    'barcode' => trim($this->barcode),
                    'quantity' => $quantity,
                    'input_method' => $method,
                    'input_by' => auth()->id(),
                    'scanned_at' => now(),
                ]);
            });

            Notification::make()
                ->title('Item berhasil ditambahkan')
                ->body(
                    $item->item_code . ' | +' . $quantity . ' pairs'
                )
                ->success()
                ->send();

            $this->reset('barcode');
            $this->manual_quantity = 1;

        } catch (Throwable $e) {
            report($e);

            Notification::make()
                ->title('Gagal menyimpan hasil produksi')
                ->danger()
                ->send();

        }
    
    }
    public function getProductionMatrix(): array
    {
        if (!$this->receipt_id) {
            return [];
        }

        $details = ProductionReceiptDetail::with([
            'item.article.brand',
            'item.article.articleName',
            'item.articleColour',
        ])
            ->where('production_receipt_id', $this->receipt_id)
            ->get();

        $matrix = [];

        foreach ($details as $detail) {
            $item = $detail->item;
            $article = $item->article;
            $colour = $item->articleColour;

            $key = $article->id . '-' . $colour->id;

            if (!isset($matrix[$key])) {
                $matrix[$key] = [
                    'brand' => $article->brand->brand_name ?? '-',
                    'item' => $article->articleName->article_name ?? '-',
                    'color' => $colour->colour_name ?? '-',
                    'article' => $article->article_no,
                    'sizes' => [],
                    'total' => 0,
                ];
            }

            $size = (string) $item->size;
            $quantity = (int) $detail->quantity;

            if (!isset($matrix[$key]['sizes'][$size])) {
                $matrix[$key]['sizes'][$size] = 0;
            }

            $matrix[$key]['sizes'][$size] += $quantity;
            $matrix[$key]['total'] += $quantity;
        }

        return array_values($matrix);
    }
        public function getScanHistory()
    {
        if (!$this->receipt_id) {
            return collect();
        }

        return ProductionScanLog::with([
            'item.article.brand',
            'item.article.articleName',
            'item.articleColour',
            'inputBy',
        ])
            ->where('production_receipt_id', $this->receipt_id)
            ->orderBy('scanned_at')
            ->orderBy('id')
            ->get();
    }
        
    public function openReceipt(int $id): void
    {
        $receipt = ProductionReceipt::find($id);

        if (!$receipt) {
            Notification::make()
                ->title('Production Receipt tidak ditemukan')
                ->danger()
                ->send();

            return;
        }

        $this->receipt_id = $receipt->id;
        $this->receipt_number = $receipt->receipt_number;

    $this->production_date = \Illuminate\Support\Carbon::parse($receipt->production_date)->format('Y-m-d');
        $this->hour_period = substr($receipt->hour_period, 0, 5);
        $this->line_name = $receipt->line_name;
        $this->lori_number = $receipt->lori_number;
        $this->location_id = $receipt->location_id;

        $this->reset('barcode');
        $this->manual_quantity = 1;

        Notification::make()
            ->title('Production Receipt berhasil dibuka')
            ->body('Receipt Number: ' . $receipt->receipt_number)
            ->success()
            ->send();
    }



    public function postReceipt(): void
    {
        if (!$this->receipt_id) {
            return;
        }

        $receipt = ProductionReceipt::find($this->receipt_id);

        if (!$receipt || $receipt->status !== 'Draft') {
            Notification::make()
                ->title('Receipt tidak dapat di-Post')
                ->body('Hanya Receipt berstatus Draft yang dapat di-Post.')
                ->danger()
                ->send();

            return;
        }

        $hasDetails = ProductionReceiptDetail::where(
            'production_receipt_id',
            $receipt->id
        )->exists();

        if (!$hasDetails) {
            Notification::make()
                ->title('Receipt masih kosong')
                ->body('Tambahkan hasil produksi sebelum melakukan Post.')
                ->warning()
                ->send();

            return;
        }

        $receipt->update([
            'status' => 'Posted',
        ]);

        Notification::make()
            ->title('Production Receipt berhasil di-Post')
            ->body('Receipt sudah dikonfirmasi dan dikunci.')
            ->success()
            ->send();
    }


        public function updateReceipt(): void
    {
        if (!$this->receipt_id) {
            Notification::make()
                ->title('Pilih Receipt terlebih dahulu')
                ->warning()
                ->send();

            return;
        }

        $receipt = ProductionReceipt::find($this->receipt_id);

        if (!$receipt || $receipt->status !== 'Draft') {
            Notification::make()
                ->title('Receipt tidak dapat diedit')
                ->body('Hanya Receipt berstatus Draft yang dapat diubah.')
                ->danger()
                ->send();

            return;
        }

        $validated = $this->validate([
            'production_date' => ['required', 'date'],
            'hour_period' => ['required', 'date_format:H:i'],
            'line_name' => ['required', 'string', 'max:50'],
            'lori_number' => ['required', 'string', 'max:50'],
            'location_id' => [
                'required',
                Rule::exists('locations', 'id')
                    ->where('is_active', true)
                    ->where('location_code', 'PRD-001'),
            ],
        ]);

        try {
            $receipt->update([
                'production_date' => $validated['production_date'],
                'hour_period' => $validated['hour_period'] . ':00',
                'line_name' => trim($validated['line_name']),
                'lori_number' => trim($validated['lori_number']),
                'location_id' => $validated['location_id'],
            ]);

            Notification::make()
                ->title('Production Receipt berhasil diperbarui')
                ->success()
                ->send();

        } catch (Throwable $e) {
            report($e);

            Notification::make()
                ->title('Gagal memperbarui Receipt')
                ->body('Kombinasi tanggal, jam, Line, dan Lori mungkin sudah digunakan.')
                ->danger()
                ->send();
        }
    }
        public function newReceipt(): void
    {
        $this->reset([
            'receipt_id',
            'receipt_number',
            'barcode',
            'line_name',
            'lori_number',
        ]);

        $this->production_date = now()->toDateString();
        $this->hour_period = now()->format('H:00');
        $this->manual_quantity = 1;
        $this->input_method = 'Scan';

        $location = Location::where('location_code', 'PRD-001')
            ->where('is_active', true)
            ->first();

        $this->location_id = $location?->id;

        Notification::make()
            ->title('Form Receipt baru siap digunakan')
            ->success()
            ->send();
    }
        public function deleteReceipt(): void
        {
            if (!$this->receipt_id) {
                return;
            }

            $receipt = ProductionReceipt::find($this->receipt_id);

            if (!$receipt) {
                Notification::make()
                    ->title('Receipt tidak ditemukan')
                    ->danger()
                    ->send();

                return;
            }

            if (!in_array($receipt->status, ['Draft', 'Posted'], true)) {
                Notification::make()
                    ->title('Receipt tidak dapat dihapus')
                    ->body('Hanya Receipt Draft atau Posted yang boleh dihapus.')
                    ->danger()
                    ->send();

                return;
            }
            
            // Prevent deletion if production receipt is already used in allocation.
            if ($receipt->status === 'Posted') {
                $hasAllocation = DB::table('allocation_sources')
                    ->join(
                        'production_receipt_details',
                        'allocation_sources.production_receipt_detail_id',
                        '=',
                        'production_receipt_details.id'
                    )
                    ->where(
                        'production_receipt_details.production_receipt_id',
                        $receipt->id
                    )
                    ->exists();

                if ($hasAllocation) {
                    Notification::make()
                        ->title('Receipt tidak dapat dihapus')
                        ->body('Receipt ini sudah digunakan dalam Allocation.')
                        ->danger()
                        ->send();

                    return;
                }
            }

            try {
                $receipt->delete();

                $this->newReceipt();

                Notification::make()
                    ->title('Receipt berhasil dihapus')
                    ->success()
                    ->send();

            } 
            
            catch (Throwable $e) {
                report($e);

                Notification::make()
                    ->title('Gagal menghapus Receipt')
                    ->body('Terjadi kesalahan saat menghapus data.')
                    ->danger()
                    ->send();
            }
        }
        public function exportExcel()
        {
            if (!$this->receipt_id) {
                Notification::make()
                    ->title('Receipt belum dipilih')
                    ->warning()
                    ->send();
                return;
            }

            $receipt = ProductionReceipt::find($this->receipt_id);

            if(!$receipt) {
                Notification::make()
                    ->title('Receipt tidak ditemukan')
                    ->danger()
                    ->send();

                return;    
            }

            $fileName = 'Production_Receiving_'.
                $receipt->receipt_number . '.xlsx';

            return Excel::download(
                new ProductionReceivingExport($receipt->id),
                $fileName
            );
        }
}