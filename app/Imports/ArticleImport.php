<?php

namespace App\Imports;

use App\Models\Article;
use App\Models\ArticleName;
use App\Models\Brand;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;

class ArticleImport implements ToCollection, WithHeadingRow, SkipsEmptyRows
{
    public array $rows = [];

    public array $errors = [];

    public function collection(Collection $collection): void
    {
        $seenArticles = [];

        foreach ($collection as $index => $row) {
            
            $excelRow = $index + 2;

            // Membaca template baru dan tetap mendukung template lama.
            $fob = $row['fob'] ?? $row['cost_cbd'] ?? 0;
            $hpp = $row['hpp'] ?? $row['price_tag'] ?? 0;
            $incPpn = $row['inc_ppn'] ?? 0;

            $hppValue = is_numeric($hpp) ? (float) $hpp : 0;
            $incPpnValue = is_numeric($incPpn) ? (float) $incPpn : 0;

            // Hitung persentase PPN dari HPP dan INC PPN.
            $ppn = $hppValue > 0
                ? round((($incPpnValue / $hppValue) - 1) * 100, 2)
                : 0;

            $data = [
                'article_no' => trim((string) ($row['article_no'] ?? '')),
                'article_name' => trim((string) ($row['article_name'] ?? '')),
                'brand' => trim((string) ($row['brand'] ?? '')),
                'gender' => trim((string) ($row['gender'] ?? '')),

                'fob' => $fob,
                'hpp' => $hpp,
                'ppn_percentage' => $ppn,
                'inc_ppn' => $incPpn,

                'first_registration_month' => trim(
                    (string) ($row['first_registration_month'] ?? '')
                ),

                'first_registration_year' => $row['first_registration_year'] ?? null,

                'is_active' => strtolower(
                    trim((string) ($row['is_active'] ?? 'yes'))
                ),
            ];

            $validator = Validator::make($data, [
                'article_no' => ['required', 'string', 'max:50'],
                'article_name' => ['required', 'string', 'max:150'],
                'brand' => ['required', 'string'],
                'gender' => ['required', 'in:Men,Women,Kids'],

                'fob' => ['nullable', 'numeric', 'min:0'],
                'hpp' => ['nullable', 'numeric', 'min:0'],
                'inc_ppn' => ['nullable', 'numeric', 'min:0'],

                'ppn_percentage' => ['numeric', 'min:0', 'max:100'],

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

                'is_active' => ['required', 'in:yes,no'],
            ]);

            if ($validator->fails()) {
                $this->errors[] = [
                    'row' => $excelRow,
                    'article_no' => $data['article_no'],
                    'messages' => $validator->errors()->all(),
                ];

                continue;
            }

            // Tolak INC PPN yang lebih kecil dari HPP.
            if ($incPpnValue < $hppValue) {
                $this->errors[] = [
                    'row' => $excelRow,
                    'article_no' => $data['article_no'],
                    'messages' => [
                        'INC PPN tidak boleh lebih kecil daripada HPP.',
                    ],
                ];

                continue;
            }

            $normalizedArticleNO = mb_strtolower($data['article_no']);

            if (isset($seenArticles[$normalizedArticleNO])) {
                $this->errors[] = [
                    'row' => $excelRow,
                    'article_no' => $data['article_no'],
                    'messages' => [
                        'Article No duplikat dalam file Excel.',
                    ],
                ];

                continue;
            }

            $seenArticles[$normalizedArticleNO] = true;

            $articleName = ArticleName::query()
                ->where('article_name', $data['article_name'])
                ->first();

            if (! $articleName) {
                $this->errors[] = [
                    'row' => $excelRow,
                    'article_no' => $data['article_no'],
                    'messages' => [
                        'Article Name tidak ditemukan di Master Article Names',
                    ],
                ];

                continue;
            }

            $brand = Brand::query()
                ->where('brand_name', $data['brand'])
                ->first();

            if (! $brand) {
                $this->errors[] = [
                    'row' => $excelRow,
                    'article_no' => $data['article_no'],
                    'messages' => [
                        'Brand tidak ditemukan di Master Brands',
                    ],
                ];

                continue;
            }

            $exists = Article::query()
                ->where('article_no', $data['article_no'])
                ->exists();

            $this->rows[] = [
                'row' => $excelRow,
                'article_no' => $data['article_no'],
                'article_name' => $data['article_name'],
                'article_name_id' => $articleName->id,
                'brand' => $data['brand'],
                'brand_id' => $brand->id,
                'gender' => $data['gender'],

                // Harga baru
                'fob' => $data['fob'],
                'hpp' => $data['hpp'],
                'ppn_percentage' => $data['ppn_percentage'],
                'inc_ppn' => $data['inc_ppn'],

                // Kompatibilitas kolom lama
                'cost_cbd' => $data['fob'],
                'price_tag' => $data['hpp'],

                'first_registration_month' => $data['first_registration_month'],
                'first_registration_year' => $data['first_registration_year'],
                'is_active' => $data['is_active'] === 'yes',
                'exists' => $exists,
            ];
        }
    }
}
