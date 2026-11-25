<?php

namespace App\Imports;

use DateTimeInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class PurchaseOrderHeaderImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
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
                'customer_code' => trim((string) ($row['customer_code'] ?? '')),
                'address_name' => trim((string) ($row['address_name'] ?? '')),
                'order_month' => trim((string) ($row['order_month'] ?? '')),
                'order_year' => $row['order_year'] ?? null,
                'po_date' => $this->normalizeDate($row['po_date'] ?? ''),
                'etd' => $this->normalizeDate($row['etd'] ?? null),
                'po_category' => strtoupper(trim((string) ($row['po_category'] ?? ''))),
                'status' => trim((string) ($row['status'] ?? 'Draft')),
                'notes' => trim((string) ($row['notes'] ?? '')),
            ];

            $validator = Validator::make($data, [
                'po_number' => ['required', 'string', 'max:100'],
                'customer_code' => ['required', 'string', 'max:50'],
                'address_name' => ['required', 'string', 'max:150'],
                'order_month' => [
                    'required',
                    'in:January,February,March,April,May,June,July,August,September,October,November,December',
                ],
                'order_year' => ['required', 'integer', 'min:2000', 'max:2100'],
                'po_date' => ['date'],
                'etd' => ['nullable', 'date', 'after_or_equal:po_date'],
                'po_category' => ['required', 'in:PROMO,PRE-PACK,UMA,DM-MP,BUFFER'],
                'status' => ['required', 'in:Draft,Confirmed,Closed,Cancelled'],
                'notes' => ['nullable', 'string', 'max:1000'],
            ]);

            if ($validator->fails()) {
                $this->parent->errors[] = [
                    'sheet' => 'PO Header',
                    'row' => $excelRow,
                    'reference' => $data['po_number'],
                    'messages' => $validator->errors()->all(),
                ];

                continue;
            }

            $data['row'] = $excelRow;
            $data['order_year'] = (int) $data['order_year'];

            $this->parent->headers[$excelRow] = $data;
        }
    }

    private function normalizeDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        try {
            if ($value instanceof DateTimeInterface) {
                return $value->format('Y-m-d');
            }

            if (is_numeric($value)) {
                return ExcelDate::excelToDateTimeObject((float) $value)
                    ->format('Y-m-d');
            }

            return \Illuminate\Support\Carbon::parse($value)->format('Y-m-d');

        } catch (\Throwable $exception) {
            return (string) $value;
        }
    }
}
