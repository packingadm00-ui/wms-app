<?php

namespace App\Filament\Pages;

use App\Exports\DeliveryNoteReportExport;
use Filament\Pages\Page;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class DeliveryNoteReport extends Page
{
    use WithPagination;

    protected string $view = 'filament.pages.delivery-note-report';
    protected static ?string $navigationLabel = 'Delivery Note Report';
    protected static ?string $title = 'Delivery Note Report';
    protected static string|\UnitEnum|null $navigationGroup = 'Reports';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';
    protected static ?int $navigationSort = 6;
    protected static ?string $slug = 'delivery-note-report';

    public string $search = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public string $status = 'Posted';

    private function reportQuery(): Builder
    {
        $query = DB::table('delivery_note_details as dnd')
            ->join('delivery_notes as dn', 'dn.id', '=', 'dnd.delivery_note_id')
            ->join('delivery_details as dd', 'dd.id', '=', 'dnd.delivery_detail_id')
            ->join('delivery_documents as doc', 'doc.id', '=', 'dn.delivery_document_id')
            ->join('purchase_order_details as pod', 'pod.id', '=', 'dd.purchase_order_detail_id')
            ->join('purchase_orders as po', 'po.id', '=', 'pod.purchase_order_id')
            ->join('items as i', 'i.id', '=', 'dd.item_id')
            ->leftJoin('customers as c', 'c.id', '=', 'dn.customer_id')
            ->leftJoin('vehicles as v', 'v.id', '=', 'dn.vehicle_id')
            ->leftJoin('articles as a', 'a.id', '=', 'i.article_id')
            ->leftJoin('article_names as an', 'an.id', '=', 'a.article_name_id')
            ->leftJoin('article_colours as ac', 'ac.id', '=', 'i.article_colour_id')
            ->select([
                'dn.id as delivery_note_id',
                'dn.note_number',
                'dn.note_date',
                'dn.status',
                'dn.delivery_document_id',
                'doc.delivery_number',
                'dn.customer_name',
                'c.customer_name as master_customer_name',
                'dn.recipient_name',
                'dn.recipient_phone',
                'dn.delivery_address',
                'dn.delivery_city',
                'dn.delivery_province',
                'v.plate_number',
                'dn.batch',
                'dn.driver_name',
                'po.po_number',
                'a.article_no',
                'an.article_name',
                'ac.colour_name',
                'i.size',
                'dnd.quantity',
            ]);

        if ($this->status !== '') {
            $query->where('dn.status', $this->status);
        }

        if ($this->dateFrom !== '') {
            $query->whereDate('dn.note_date', '>=', $this->dateFrom);
        }

        if ($this->dateTo !== '') {
            $query->whereDate('dn.note_date', '<=', $this->dateTo);
        }

        $term = trim($this->search);

        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $query->where(function (Builder $where) use ($like) {
                $where->where('dn.note_number', 'like', $like)
                    ->orWhere('doc.delivery_number', 'like', $like)
                    ->orWhere('dn.customer_name', 'like', $like)
                    ->orWhere('c.customer_name', 'like', $like)
                    ->orWhere('po.po_number', 'like', $like)
                    ->orWhere('a.article_no', 'like', $like)
                    ->orWhere('an.article_name', 'like', $like)
                    ->orWhere('ac.colour_name', 'like', $like);
            });
        }

        return $query->orderByDesc('dn.note_date')
            ->orderBy('dn.note_number')
            ->orderBy('po.po_number')
            ->orderBy('a.article_no')
            ->orderBy('i.size');
    }

    public function getRowsProperty()
    {
        return $this->reportQuery()->paginate(50);
    }

    public function getTotalsProperty(): array
    {
        $row = DB::query()
            ->fromSub($this->reportQuery()->reorder(), 'report_rows')
            ->selectRaw('COUNT(DISTINCT delivery_note_id) as documents')
            ->selectRaw('COALESCE(SUM(quantity), 0) as quantity')
            ->first();

        return [
            'documents' => (int) ($row->documents ?? 0),
            'quantity' => (int) ($row->quantity ?? 0),
        ];
    }

    public function exportExcel()
    {
        $rows = [[
            'NOTE DATE', 'DELIVERY NOTE NUMBER', 'STATUS', 'DELIVERY NUMBER',
            'CUSTOMER', 'RECIPIENT', 'PHONE', 'DELIVERY ADDRESS', 'CITY',
            'PROVINCE', 'VEHICLE', 'BATCH', 'DRIVER', 'PO NUMBER',
            'ARTICLE NUMBER', 'ARTICLE NAME', 'COLOUR', 'SIZE', 'QUANTITY',
        ]];

        foreach ($this->reportQuery()->get() as $row) {
            $rows[] = [
                $row->note_date ? \Carbon\Carbon::parse($row->note_date)->format('d/m/Y') : '-',
                $row->note_number,
                $row->status,
                $row->delivery_number,
                $row->customer_name ?: ($row->master_customer_name ?? '-'),
                $row->recipient_name ?? '-',
                $row->recipient_phone ?? '-',
                $row->delivery_address ?? '-',
                $row->delivery_city ?? '-',
                $row->delivery_province ?? '-',
                $row->plate_number ?? '-',
                $row->batch ?? '-',
                $row->driver_name ?? '-',
                $row->po_number,
                $row->article_no ?? '-',
                $row->article_name ?? '-',
                $row->colour_name ?? '-',
                $row->size,
                (int) $row->quantity,
            ];
        }

        return Excel::download(
            new DeliveryNoteReportExport($rows),
            'Delivery_Note_Report_' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'dateFrom', 'dateTo']);
        $this->status = 'Posted';
        $this->resetPage();
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedDateFrom(): void { $this->resetPage(); }
    public function updatedDateTo(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }
}
