<?php

namespace App\Imports;

use App\Models\ArticleName;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;

class ArticleNameImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    public array $rows = [];

    public array $errors = [];

    public function collection(Collection $collection): void
    {
        $seenNames = [];

        foreach ($collection as $index => $row) {

            // Nomor baris Excel dimulai dari baris 2
            $excelRow = $index + 2;

            $data = [
                'article_name' => trim((string) ($row['article_name'] ?? '')),
                'first_registration_month' => trim((string) ($row['first_registration_month'] ?? '')),
                'first_registration_year' => $row['first_registration_year'] ?? null,
                'description' => $row['description'] ?? null,
                'is_active' => strtolower(trim((string) ($row['is_active'] ?? 'yes'))),
            ];

            // Validasi data
            $validator = Validator::make($data, [
                'article_name' => ['required', 'string', 'max:150'],
                'first_registration_month' => [
                    'required',
                    'in:January,February,March,April,May,June,July,August,September,October,November,December',
                ],
                'first_registration_year' => [
                    'required',
                    'integer',
                    'min:2000',
                    'max:2100',
                ],
                'description' => ['nullable', 'string', 'max:1000'],
                'is_active' => ['required', 'in:yes,no'],
            ]);

            if ($validator->fails()) {
                $this->errors[] = [
                    'row' => $excelRow,
                    'article_name' => $data['article_name'],
                    'messages' => $validator->errors()->all(),
                ];

                continue;
            }

            $normalizedName = mb_strtolower($data['article_name']);

            // Cek duplikasi dalam file Excel
            if (isset($seenNames[$normalizedName])) {
                $this->errors[] = [
                    'row' => $excelRow,
                    'article_name' => $data['article_name'],
                    'messages' => ['Article Name duplikat dalam file Excel.'],
                ];

                continue;
            }

            $seenNames[$normalizedName] = true;

            // Cek apakah Article Name sudah ada di database
            $exists = ArticleName::where(
                'article_name',
                $data['article_name']
            )->exists();

            $this->rows[] = [
                'row' => $excelRow,
                'article_name' => $data['article_name'],
                'first_registration_month' => $data['first_registration_month'] ?: null,
                'first_registration_year' => $data['first_registration_year'] ?: null,
                'description' => $data['description'],
                'is_active' => $data['is_active'] === 'yes',
                'exists' => $exists,
            ];
        }
    }
}
