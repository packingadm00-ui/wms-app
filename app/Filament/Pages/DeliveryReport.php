<?php

namespace App\Filament\Pages;

use App\Exports\DeliveryReportExport;
use Filament\Pages\Page;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Livewire\WithPagination;
use Maatwebsite\Excel\Facades\Excel;

class DeliveryReport extends Page
{
    use WithPagination;

    protected string $view = 'filament.pages.delivery-report';
    protected static ?string $navigationLabel = 'Delivery Report';
    protected static ?string $title = 'Delivery Report';
    protected static string|\UnitEnum|null $navigationGroup = 'Reports';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-truck';
    protected static ?int $navigationSort = 5;
    protected static ?string $slug = 'delivery-report';

    public string $search = '';
    public string $dateFrom = '';
    public string $dateTo = '';
    public string $status = 'Posted';

    private function reportQuery(): Builder
    {
        $query = DB::table('delivery_details as dd')
            ->join('delivery_documents as doc', 'doc.id', '=', 'dd.delivery_document_id')
            ->join('purchase_order_details as pod', 'pod.id', '=', 'dd.purchase_order_detail_id')
            ->join('purchase_orders as po', 'po.id', '=', 'pod.purchase_order_id')
            ->join('customers as c', 'c.id', '=', 'doc.customer_id')
            ->join('items as i', 'i.id', '=', 'dd.item_id')
            ->leftJoin('articles as a', 'a.id', '=', 'i.article_id')
            ->leftJoin('article_names as an', 'an.id', '=', 'a.article_name_id')
            ->leftJoin('article_colours as ac', 'ac.id', '=', 'i.article_colour_id')
            ->select([
                'doc.id as delivery_id',
                'doc.delivery_number',
                'doc.delivery_date',
                'doc.status',
                'c.customer_name',
                'po.po_number',
                'a.article_no',
                'an.article_name',
                'ac.colour_name',
                'i.size',
                'dd.quantity',
                'dd.hpp',
                'dd.ppn_percentage',
                'dd.inc_ppn',
            ])
            ->selectRaw('(dd.quantity * dd.hpp) as amount_hpp')
            ->selectRaw('(dd.quantity * dd.inc_ppn) as amount_inc_ppn');

        if ($this->status !== '') {
            $query->where('doc.status', $this->status);
        }

        if ($this->dateFrom !== '') {
            $query->whereDate('doc.delivery_date', '>=', $this->dateFrom);
        }

        if ($this->dateTo !== '') {
            $query->whereDate('doc.delivery_date', '<=', $this->dateTo);
        }

        $term = trim($this->search);

        if ($term !== '') {
            $like = '%' . addcslashes($term, '%_\\') . '%';
            $query->where(function (Builder $where) use ($like) {
                $where->where('doc.delivery_number', 'like', $like)
                    ->orWhere('po.po_number', 'like', $like)
                    ->orWhere('c.customer_name', 'like', $like)
                    ->orWhere('a.article_no', 'like', $like)
                    ->orWhere('an.article_name', 'like', $like)
                    ->orWhere('ac.colour_name', 'like', $like);
            });
        }

        return $query->orderByDesc('doc.delivery_date')
            ->orderBy('doc.delivery_number')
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
            ->selectRaw('COALESCE(SUM(quantity), 0) as quantity')
            ->selectRaw('COALESCE(SUM(amount_hpp), 0) as amount_hpp')
            ->selectRaw('COALESCE(SUM(amount_inc_ppn), 0) as amount_inc_ppn')
            ->first();

        return [
            'quantity' => (int) ($row->quantity ?? 0),
            'hpp' => (float) ($row->amount_hpp ?? 0),
            'inc_ppn' => (float) ($row->amount_inc_ppn ?? 0),
            'ppn' => (float) (($row->amount_inc_ppn ?? 0) - ($row->amount_hpp ?? 0)),
        ];
    }

    public function exportExcel()
    {
        $rows = [[
            'DELIVERY DATE', 'DELIVERY NUMBER', 'STATUS', 'CUSTOMER',
            'PO NUMBER', 'ARTICLE NUMBER', 'ARTICLE NAME', 'COLOUR',
            'SIZE', 'QUANTITY', 'HPP / PAIR', 'PPN %', 'INC PPN / PAIR',
            'AMOUNT HPP', 'AMOUNT INC PPN',
        ]];

        foreach ($this->reportQuery()->get() as $row) {
            $rows[] = [
                $row->delivery_date ? \Carbon\Carbon::parse($row->delivery_date)->format('d/m/Y') : '-',
                $row->delivery_number,
                $row->status,
                $row->customer_name,
                $row->po_number,
                $row->article_no ?? '-',
                $row->article_name ?? '-',
                $row->colour_name ?? '-',
                $row->size,
                (int) $row->quantity,
                (float) $row->hpp,
                (float) $row->ppn_percentage,
                (float) $row->inc_ppn,
                (float) $row->amount_hpp,
                (float) $row->amount_inc_ppn,
            ];
        }

        return Excel::download(
            new DeliveryReportExport($rows),
            'Delivery_Report_' . now()->format('Ymd_His') . '.xlsx'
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
