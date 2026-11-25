<?php

namespace App\Exports\PurchaseOrder;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class PurchaseOrderImportTemplateExport implements Export, WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new PurchaseOrderHeaderTemplateSheet(),
            new PurchaseOrderDetailTemplateSheet(),
        ];
    }
}
