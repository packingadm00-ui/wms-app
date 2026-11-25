<?php

namespace App\Exports\PurchaseOrder;

use DateTimeImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Enumerable;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;

class PurchaseOrderSummarySheet implements
    FromCollection,
    WithHeadings,
    WithTitle,
    ShouldAutoSize
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function collection(): Enumerable
    {
        $startMonth = $this->filters['start_month'] ?? 'January';
        $startYear = (int) ($this->filters['start_year'] ?? date('Y'));
        $periodMonths = (int) ($this->filters['period_months'] ?? 1);

        $periodMonths = max(1, min(2, $periodMonths));

        $periods = [];

        $date = DateTimeImmutable::createFromFormat(
            '!F Y',
            $startMonth . ' ' . $startYear
        );

        if (!$date) {
            throw new \InvalidArgumentException('Invalid Month Period');
        }

        for ($i = 0; $i < $periodMonths; $i++) {
            $periods[] = [
                'month' => $date->format('F'),
                'year' => (int) $date->format('Y'),
            ];

            $date = $date->modify('+1 month');
        }

        $query = DB::table('purchase_order_details as pod')
            ->join('purchase_orders as po', 'po.id', '=', 'pod.purchase_order_id')
            ->join('items as i', 'i.id', '=', 'pod.item_id')
            ->join('articles as a', 'a.id', '=', 'i.article_id')
            ->join('article_names as an', 'an.id', '=', 'a.article_name_id')
            ->select(
                'an.article_name',
                'a.article_no',
                DB::raw('SUM(pod.quantity) as total_quantity'),
                DB::raw('SUM(pod.quantity * pod.fob) as total_FOB'),
                DB::raw('SUM(pod.quantity * pod.hpp) as total_HPP'),
                DB::raw('SUM(pod.quantity * pod.inc_ppn) as total_INC_PPN')
            )
            ->where(function ($q) use ($periods) {
                foreach ($periods as $period) {
                    $q->orWhere(function ($subQuery) use ($period) {
                        $subQuery
                            ->where('po.order_month', $period['month'])
                            ->where('po.order_year', $period['year']);
                    });
                }
            })
            ->groupBy('an.article_name', 'a.article_no')
            ->orderBy('an.article_name')
            ->orderBy('a.article_no');

        if (!empty($this->filters['customer_id'])) {
            $query->where('po.customer_id', $this->filters['customer_id']);
        }

        if (!empty($this->filters['article_name_id'])) {
            $query->where('a.article_name_id', $this->filters['article_name_id']);
        }

        return $query->get();
    }

    public function headings(): array
    {
        return [
            'Article Name',
            'Article No.',
            'Total Quantity',
            'Total FOB',
            'Total HPP',
            'Total INC PPN',
        ];
    }

    public function title(): string
    {
        return 'Summary';
    }
}
