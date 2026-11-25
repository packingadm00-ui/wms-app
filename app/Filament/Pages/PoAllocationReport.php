<?php

namespace App\Filament\Pages;

use App\Models\AllocationDocument;
use App\Exports\PoAllocationReportExport;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;

class PoAllocationReport extends Page
{
    protected static string|\BackedEnum|null $navigationIcon =
        Heroicon::OutlinedChartBar;

    protected static ?string $navigationLabel = 'PO Allocation Report';

    protected static ?string $title = 'PO Allocation Report';

    protected static string|\UnitEnum|null $navigationGroup = 'Reports';

    protected static ?int $navigationSort = 3;

    protected string $view =
        'filament.resources.allocation-documents.pages.po-allocation-report';

    public array $selectedDocumentIds = [];

    public array $reportGroups = [];

    public array $sizes = [];

    public int $grandTotal = 0;

    public bool $hasGenerated = false;

    public function mount(): void
    {
        $this->sizes = range(30, 46);
    }

    
    public function getPostedDocuments()
    {
        return AllocationDocument::query()
            ->where('status', 'Posted')
            ->orderByDesc('posted_at')
            ->get([
                'id',
                'allocation_number',
                'allocation_date',
                'posted_at',
                'report_generated_at',
            ]);
    }


    public function generateReport(): void
    {
        $this->reportGroups = [];
        $this->grandTotal = 0;
        $this->hasGenerated = false;

        $documentIds = collect($this->selectedDocumentIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($documentIds->isEmpty()) {
            Notification::make()
                ->title('Pilih Allocation Document terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        $validDocumentIds = AllocationDocument::query()
            ->whereIn('id', $documentIds)
            ->where('status', 'Posted')
            ->pluck('id');

        if ($validDocumentIds->isEmpty()) {
            Notification::make()
                ->title('Tidak ada Allocation Document Posted yang dipilih.')
                ->warning()
                ->send();

            return;
        }

        $records = DB::table('allocation_details as ad')
            ->join(
                'allocation_documents as doc',
                'ad.allocation_document_id',
                '=',
                'doc.id'
            )
            ->join(
                'purchase_order_details as pod',
                'ad.purchase_order_detail_id',
                '=',
                'pod.id'
            )
            ->join('purchase_orders as po', 'pod.purchase_order_id', '=', 'po.id')
            ->join('items as i', 'ad.item_id', '=', 'i.id')
            ->join('articles as a', 'i.article_id', '=', 'a.id')
            ->leftJoin('article_names as an', 'a.article_name_id', '=', 'an.id')
            ->leftJoin('brands as b', 'a.brand_id', '=', 'b.id')
            ->leftJoin('article_colours as ac', 'i.article_colour_id', '=', 'ac.id')
            ->where('doc.status', 'Posted')
            ->whereIn('doc.id', $validDocumentIds)
            ->whereIn('i.size', $this->sizes)
            ->select([
                'b.id as brand_id',
                'b.brand_code',
                'b.brand_name',
                'a.article_no',
                'an.article_name',
                'ac.colour_name',
                'po.po_number',
                'i.size',
            ])
            ->selectRaw('SUM(ad.quantity) as allocated_quantity')
            ->groupBy([
                'b.id',
                'b.brand_code',
                'b.brand_name',
                'a.article_no',
                'an.article_name',
                'ac.colour_name',
                'po.po_number',
                'i.size',
            ])
            ->orderBy('b.brand_name')
            ->orderBy('a.article_no')
            ->orderBy('ac.colour_name')
            ->orderBy('po.po_number')
            ->orderBy('i.size')
            ->get();

        if ($records->isEmpty()) {
            Notification::make()
                ->title('Tidak ada data alokasi untuk dokumen yang dipilih.')
                ->info()
                ->send();

            return;
        }

        $rows = [];

        foreach ($records as $record) {
            $key = implode('|', [
                $record->brand_id ?? 0,
                $record->article_no ?? '',
                $record->colour_name ?? '',
                $record->po_number ?? '',
            ]);

            if (! isset($rows[$key])) {
                $rows[$key] = [
                    'brand_id' => $record->brand_id,
                    'brand_code' => $record->brand_code ?? '-',
                    'brand_name' => $record->brand_name ?? 'No Brand',
                    'article_no' => $record->article_no ?? '-',
                    'article_name' => $record->article_name ?? '-',
                    'colour_name' => $record->colour_name ?? '-',
                    'po_number' => $record->po_number ?? '-',
                    'sizes' => array_fill_keys($this->sizes, 0),
                    'total' => 0,
                ];
            }

            $size = (int) $record->size;
            $quantity = (int) $record->allocated_quantity;

            if (array_key_exists($size, $rows[$key]['sizes'])) {
                $rows[$key]['sizes'][$size] += $quantity;
            }

            $rows[$key]['total'] += $quantity;
        }

        foreach ($rows as $row) {
            $brandKey = $row['brand_id'] ?? 0;

            if (! isset($this->reportGroups[$brandKey])) {
                $this->reportGroups[$brandKey] = [
                    'brand_code' => $row['brand_code'],
                    'brand_name' => $row['brand_name'],
                    'rows' => [],
                    'size_totals' => array_fill_keys($this->sizes, 0),
                    'total' => 0,
                ];
            }

            $this->reportGroups[$brandKey]['rows'][] = $row;

            foreach ($this->sizes as $size) {
                $this->reportGroups[$brandKey]['size_totals'][$size]
                    += $row['sizes'][$size];
            }

            $this->reportGroups[$brandKey]['total'] += $row['total'];
            $this->grandTotal += $row['total'];
        }

        
            // Simpan waktu generate untuk seluruh dokumen terpilih.
            AllocationDocument::query()
                ->whereIn('id', $validDocumentIds)
                ->where('status', 'Posted')
                ->update([
                    'report_generated_at' => now(),
                ]);

            $this->hasGenerated = true;

            Notification::make()
                ->title('PO Allocation Report berhasil dibuat.')
                ->success()
                ->send();
                }
    

    public function resetReportStatus(): void
    {
        $documentIds = collect($this->selectedDocumentIds)
            ->map(fn ($id) => (int) $id)
            ->filter()
            ->unique()
            ->values();

        if ($documentIds->isEmpty()) {
            Notification::make()
                ->title('Pilih Allocation Document terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        $updated = AllocationDocument::query()
            ->whereIn('id', $documentIds)
            ->where('status', 'Posted')
            ->whereNotNull('report_generated_at')
            ->update([
                'report_generated_at' => null,
            ]);

        if ($updated === 0) {
            Notification::make()
                ->title('Tidak ada status Generated yang perlu di-reset.')
                ->info()
                ->send();

            return;
        }

        Notification::make()
            ->title("Berhasil reset status {$updated} dokumen.")
            ->body('Status sekarang menjadi Not Generated.')
            ->success()
            ->send();
    }


    public function exportExcel()
    {
        if (! $this->hasGenerated || empty($this->reportGroups)) {
            Notification::make()
                ->title('Generate Report terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        $filename = 'PO_Allocation_Report_' . now()->format('Ymd_His') . '.xlsx';

        return Excel::download(
            new PoAllocationReportExport(
                $this->reportGroups,
                $this->sizes,
                $this->grandTotal
            ),
            $filename
        );
    }
}
