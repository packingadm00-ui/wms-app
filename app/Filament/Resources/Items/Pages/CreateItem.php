<?php

namespace App\Filament\Resources\Items\Pages;

use App\Filament\Resources\Items\ItemResource;
use App\Models\Article;
use App\Models\ArticleColour;
use App\Models\Item;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CreateItem extends CreateRecord
{
    protected static string $resource = ItemResource::class;

    protected function handleRecordCreation(array $data): Model
    {
        return DB::transaction(function () use ($data) {
            $article = Article::findOrFail($data['article_id']);

            $colour = ArticleColour::findOrFail(
                $data['article_colour_id']
            );

            if ($colour->article_name_id != $article->article_name_id) {
                throw ValidationException::withMessages([
                    'data.article_colour_id' =>
                        'Colour yang dipilih tidak sesuai dengan Article.',
                ]);
            }

            $sizeRanges = [
                'Men' => range(37, 46),
                'Women' => range(36, 41),
                'kids' => range(28, 36),
            ];

            $allowedSizes = $sizeRanges[$article->gender] ?? [];

            if (empty($allowedSizes)) {
                throw ValidationException::withMessages([
                    'data.article_id' => 'Gender artikel tidak valid.',
                ]);
            }

            $selectedSizes = array_map(
                'strval',
                $data['sizes'] ?? []
            );

            if (empty($selectedSizes)) {
                throw ValidationException::withMessages([
                    'data.sizes' => 'Pilih minimal satu ukuran.',
                ]);
            }

            foreach ($selectedSizes as $size) {
                if (! in_array((int) $size, $allowedSizes, true)) {
                    throw ValidationException::withMessages([
                        'data.sizes' => 'Terdapat ukuran yang tidak sesuai dengan Gender.',
                    ]);
                }
            }

            $firstItem = null;

            foreach ($selectedSizes as $size) {
                $itemCode = $article->article_no
                    . '-'
                    . $colour->colour_code
                    . '-'
                    . $size;

                $barcode = strtoupper($article->article_no)
                    . $size
                    . '0';

                $item = Item::firstOrCreate(
                    [
                        'article_id' => $article->id,
                        'article_colour_id' => $colour->id,
                        'size' => $size,
                    ],
                    [
                        'item_code' => $itemCode,
                        'barcode' => $barcode,
                        'is_active' => true,
                    ]
                );

                if (! $firstItem) {
                    $firstItem = $item;
                }
            }

            return $firstItem;
        });
    }
}
