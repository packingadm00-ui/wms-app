<?php

namespace App\Imports;

use App\Models\ArticleColour;
use App\Models\ArticleName;
use App\Services\ColourCodeGenerator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;


class ArticleColourImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    public array $rows = [];

    public array $errors = [];

    public function collection(Collection $collection): void
    {
        $seenColours = [];

        foreach ($collection as $index => $row) {
            $excelRow = $index + 2;

            $data = [
                'article_name' => trim((string) ($row['article_name'] ?? '')),
                'colour_name' => ColourCodeGenerator::normalizeName(
                    $row['colour_name'] ?? ''
                ),
                'is_active' => strtolower(trim((string) ($row['is_active'] ?? 'yes'))),
            ];

            $validator = Validator::make($data, [
                'article_name' => ['required', 'string', 'max:150'],
                'colour_name' => ['required', 'string', 'max:100'],
                'is_active' => ['required', 'in:yes,no'],
            ]);

            if ($validator->fails()) {
                $this->errors[] = [
                    'row' => $excelRow,
                    'article_name' => $data['article_name'],
                    'colour_name' => $data['colour_name'],
                    'messages' => $validator->errors()->all(),
                ];

                continue;
            }

            $articleName = ArticleName::query()
                ->where('article_name', $data['article_name'])
                ->first();

            if (! $articleName) {
                $this->errors[] = [
                    'row' => $excelRow,
                    'article_name' => $data['article_name'],
                    'colour_name' => $data['colour_name'],
                    'messages' => [
                        'Article Name tidak ditemukan di Master Article Names.',
                    ],
                ];

                continue;
            }

            // Cari warna yang sama berdasarkan Article Name + Colour Name.
            $existingByName = ArticleColour::query()
                ->where('article_name_id', $articleName->id)
                ->whereRaw('LOWER(TRIM(colour_name)) = ?', [
                    mb_strtolower($data['colour_name']),
                ])
                ->first();

            // Jika sudah ada, pertahankan Colour Code yang tersimpan.
            // Jika belum ada, generate dari Colour Name.
            $colourCode = $existingByName
                ? $existingByName->colour_code
                : ColourCodeGenerator::generate($data['colour_name']);

            if ($colourCode === '') {
                $this->errors[] = [
                    'row' => $excelRow,
                    'article_name' => $data['article_name'],
                    'colour_name' => $data['colour_name'],
                    'messages' => ['Colour Code gagal dibuat.'],
                ];

                continue;
            }

            $normalizedKey = $articleName->id . '|' . mb_strtolower($colourCode);

            if (isset($seenColours[$normalizedKey])) {
                $this->errors[] = [
                    'row' => $excelRow,
                    'article_name' => $data['article_name'],
                    'colour_name' => $data['colour_name'],
                    'colour_code' => $colourCode,
                    'messages' => [
                        'Kombinasi Article Name dan Colour Code duplikat dalam file Excel.',
                    ],
                ];

                continue;
            }

            $seenColours[$normalizedKey] = true;

            // Cek apakah kode tersebut sudah digunakan oleh warna lain.
            $existingByCode = ArticleColour::query()
                ->where('article_name_id', $articleName->id)
                ->where('colour_code', $colourCode)
                ->first();

            if (
                $existingByCode &&
                mb_strtolower(trim($existingByCode->colour_name)) !==
                mb_strtolower($data['colour_name'])
            ) {
                $this->errors[] = [
                    'row' => $excelRow,
                    'article_name' => $data['article_name'],
                    'colour_name' => $data['colour_name'],
                    'colour_code' => $colourCode,
                    'messages' => [
                        'Colour Code ' . $colourCode .
                        ' sudah digunakan oleh Colour Name lain.',
                    ],
                ];

                continue;
            }

            $this->rows[] = [
                'row' => $excelRow,
                'article_name' => $data['article_name'],
                'article_name_id' => $articleName->id,
                'colour_name' => $data['colour_name'],
                'colour_code' => $colourCode,
                'is_active' => $data['is_active'] === 'yes',
                'exists' => (bool) $existingByCode,
            ];
        }
    }
}
