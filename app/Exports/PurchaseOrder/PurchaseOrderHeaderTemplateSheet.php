<?php

namespace App\Exports\PurchaseOrder;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class PurchaseOrderHeaderTemplateSheet implements FromArray, WithHeadings, ShouldAutoSize, WithTitle
{
    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return [
            'PO Number',
            'Customer Code',
            'Address Name',
            'Order Month',
            'Order Year',
            'PO Date',
            'ETD',
            'PO Category',
            'Status',
            'Notes',
        ];
    }

    public function title(): string
    {
        return 'PO Header';
    }
}
