<?php

namespace App\Exports\PurchaseOrder;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PurchaseOrderReportExport implements Export, WithMultipleSheets
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function sheets(): array
    {
        return [
            new PurchaseOrderSummarySheet($this->filters),
            new PurchaseOrderDetailSheet($this->filters),
        ];
    }
}
