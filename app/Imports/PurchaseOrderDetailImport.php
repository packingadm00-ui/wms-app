<?php

namespace App\Imports;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class PurchaseOrderDetailImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    protected PurchaseOrderImport $parent;

    public function __construct(PurchaseOrderImport $parent)
    {
        $this->parent = $parent;
    }

    public function collection(Collection $collection): void
    {
        foreach ($collection as $index => $row) {
            $excelRow = $index + 2;

            $data = [
                'po_number' => trim((string) ($row['po_number'] ?? '')),
                'article_no' => trim((string) ($row['article_no'] ?? '')),
                'colour_code' => strtoupper(trim((string) ($row['colour_code'] ?? ''))),
                'size' => $row['size'] ?? null,
                'quantity' => $row['quantity'] ?? null,
            ];

            $validator = Validator::make($data, [
                'po_number' => ['required', 'string', 'max:100'],
                'article_no' => ['required', 'string', 'max:50'],
                'colour_code' => ['required', 'string', 'max:30'],
                'size' => ['required', 'integer', 'between:28,46'],
                'quantity' => ['required', 'integer', 'min:1'],
            ]);

            if ($validator->fails()) {
                $this->parent->errors[] = [
                    'sheet' => 'PO Details',
                    'row' => $excelRow,
                    'reference' => $data['po_number'],
                    'messages' => $validator->errors()->all(),
                ];

                continue;
            }

            $data['row'] = $excelRow;
            $data['size'] = (int) $data['size'];
            $data['quantity'] = (int) $data['quantity'];

            $this->parent->details[] = $data;
        }
    }
}
