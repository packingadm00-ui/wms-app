<?php

namespace App\Imports;

use App\Models\Article;
use App\Models\ArticleColour;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Item;
use App\Models\PurchaseOrder;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\Import;


class PurchaseOrderImport implements Import, WithMultipleSheets
{
    public array $headers = [];

    public array $details = [];

    public array $errors = [];

    public function sheets(): array
    {
        return [
            'PO Header' => new PurchaseOrderHeaderImport($this),
            'PO Details' => new PurchaseOrderDetailImport($this),
        ];
    }

    public function validateAll(): void
    {
        $this->validateHeaders();
        $this->validateDetails();
    }

    private function validateHeaders(): void
    {
        $rawHeaders = $this->headers;

        $this->headers = [];

        $seen = [];

        foreach ($rawHeaders as $row) {
            $poNumber = trim($row['po_number']);

            $key = mb_strtolower($poNumber);

            if (isset($seen[$key])) {
                $this->addError(
                    'PO Header',
                    $row['row'],
                    $poNumber,
                    'PO Number duplikat dalam file Excel.'
                );

                continue;
            }

            $seen[$key] = true;

            $customer = Customer::query()
                ->where('customer_code', $row['customer_code'])
                ->where('is_active', true)
                ->first();

            if (! $customer) {
                $this->addError(
                    'PO Header',
                    $row['row'],
                    $poNumber,
                    'Customer Code tidak ditemukan atau tidak aktif.'
                );

                continue;
            }

            $address = CustomerAddress::query()
                ->where('customer_id', $customer->id)
                ->where('address_name', $row['address_name'])
                ->where('is_active', true)
                ->first();

            if (! $address) {
                $this->addError(
                    'PO Header',
                    $row['row'],
                    $poNumber,
                    'Address Name tidak ditemukan atau tidak aktif untuk Customer tersebut.'
                );

                continue;
            }

            $existing = PurchaseOrder::query()
                ->where('po_number', $poNumber)
                ->first();

            if ($existing) {
                if (
                    $existing->customer_id != $customer->id ||
                    $existing->order_month != $row['order_month'] ||
                    $existing->order_year != $row['order_year'] ||
                    (
                        $existing->po_category !== null &&
                        $existing->po_category !== $row['po_category']
                    )
                ) {
                    $this->addError(
                        'PO Header',
                        $row['row'],
                        $poNumber,
                        'Customer, Order Month, dan Order Year tidak boleh berubah untuk PO yang sudah ada.'
                    );

                    continue;
                }
            }

            $row['customer_id'] = $customer->id;
            $row['customer_address_id'] = $address->id;
            $row['exists'] = (bool) $existing;

            $this->headers[$poNumber] = $row;
        }
    }

    private function validateDetails(): void
    {
        $rawDetails = $this->details;

        $this->details = [];

        $seen = [];

        foreach ($rawDetails as $row) {
            $poNumber = trim($row['po_number']);

            if (! isset($this->headers[$poNumber])) {
                $this->addError(
                    'PO Details',
                    $row['row'],
                    $poNumber,
                    'PO Number tidak ditemukan pada PO Header yang valid.'
                );

                continue;
            }

            $article = Article::query()
                ->where('article_no', $row['article_no'])
                ->where('is_active', true)
                ->first();

            if (! $article) {
                $this->addError(
                    'PO Details',
                    $row['row'],
                    $poNumber,
                    'Article No tidak ditemukan atau tidak aktif.'
                );

                continue;
            }

            $colour = ArticleColour::query()
                ->where('article_name_id', $article->article_name_id)
                ->where('colour_code', $row['colour_code'])
                ->where('is_active', true)
                ->first();

            if (! $colour) {
                $this->addError(
                    'PO Details',
                    $row['row'],
                    $poNumber,
                    'Colour Code tidak ditemukan untuk Article Name tersebut.'
                );

                continue;
            }

            $item = Item::query()
                ->where('article_id', $article->id)
                ->where('article_colour_id', $colour->id)
                ->where('size', $row['size'])
                ->where('is_active', true)
                ->first();

            if (! $item) {
                $this->addError(
                    'PO Details',
                    $row['row'],
                    $poNumber,
                    'Item untuk kombinasi Article, Colour, dan Size belum tersedia atau tidak aktif.'
                );

                continue;
            }

            $key = mb_strtolower($poNumber . '|' . $item->id);

            if (isset($seen[$key])) {
                $this->addError(
                    'PO Details',
                    $row['row'],
                    $poNumber,
                    'Kombinasi PO Number dan Item duplikat dalam file Excel.'
                );

                continue;
            }

            $seen[$key] = true;

            $existingPo = PurchaseOrder::query()
                ->where('po_number', $poNumber)
                ->first();

            $existingDetail = $existingPo
                ? $existingPo->details()
                    ->where('item_id', $item->id)
                    ->exists()
                : false;

            $row['item_id'] = $item->id;
            $row['article_name'] = $article->articleName->article_name ?? '';
            $row['colour_name'] = $colour->colour_name;
            $row['cost_cbd'] = $article->cost_cbd;
            $row['price_tag'] = $article->price_tag;
            $row['exists'] = $existingDetail;

            $this->details[] = $row;
        }
    }

    private function addError(
        string $sheet,
        int $row,
        string $reference,
        string $message
    ): void {
        $this->errors[] = [
            'sheet' => $sheet,
            'row' => $row,
            'reference' => $reference,
            'messages' => [$message],
        ];
    }
}
