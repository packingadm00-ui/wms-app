<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class ArticleTemplateExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function array(): array
    {
        return [];
    }

    public function headings(): array
    {
        return [
            'Article No',
            'Article Name',
            'Brand',
            'Gender',
            'FOB',
            'HPP',
            'INC PPN',
            'First Registration Month',
            'First Registration Year',
            'Is Active',
        ];
    }
    
    public function title(): string
    {
        return 'Articles';
    }
}
