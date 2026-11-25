<?php

namespace App\Exports\PurchaseOrder;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class PurchaseOrderDetailTemplateSheet implements FromArray, WithHeadings, ShouldAutoSize, WithTitle
{
    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return [
            'PO Number',
            'Article No',
            'Colour Code',
            'Size',
            'Quantity',
        ];
    }

    public function title(): string
    {
        return 'PO Details';
    }
}
