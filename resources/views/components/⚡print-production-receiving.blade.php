<?php

use App\Models\ProductionReceipt;
use App\Models\ProductionReceiptDetail;
use Livewire\Component;

new class extends Component
{
    public ?ProductionReceipt $receipt = null;

    public array $matrix = [];

    public array $sizes = [];

    public array $availableColumns = [
    'brand' => 'BRAND',
    'item' => 'ITEM',
    'color' => 'COLOR',
    'article' => 'ARTICLE',
    'total' => 'TOTAL',
    ];

    public array $visibleColumns = [
        'brand',
        'item',
        'color',
        'article',
        '28',
        '29',
        '30',
        '31',
        '32',
        '33',
        '34',
        '35',
        '36',
        '37',
        '38',
        '39',
        '40',
        '41',
        '42',
        '43',
        '44',
        '45',
        '46',
        '47',
        'total',
    ];

    public function toggleColumn(string $column): void
    {
        if (in_array($column, $this->visibleColumns)) {
            $this->visibleColumns = array_values(
                array_diff($this->visibleColumns, [$column])
            );
        } else {
            $this->visibleColumns[] = $column;
        }
    }

    public function showAllColumns(): void
    {
        $this->visibleColumns = array_merge(
            ['brand', 'item', 'color', 'article'],
            array_map('strval', $this->sizes),
            ['total']
        );
    }

    public function mount(ProductionReceipt $receipt): void
    {
        $this->receipt = $receipt->load([
            'location',
            'receivedBy',
        ]);

        $this->sizes = range(28, 47);

        $details = ProductionReceiptDetail::with([
            'item.article.brand',
            'item.article.articleName',
            'item.articleColour',
        ])
            ->where('production_receipt_id', $this->receipt->id)
            ->get();

        $matrix = [];

        foreach ($details as $detail) {
            $item = $detail->item;
            $article = $item->article;
            $colour = $item->articleColour;

            $key = $article->id . '-' . $colour->id;

            if (!isset($matrix[$key])) {
                $matrix[$key] = [
                    'brand' => $article->brand->brand_name ?? '-',
                    'item' => $article->articleName->article_name ?? '-',
                    'color' => $colour->colour_name ?? '-',
                    'article' => $article->article_no,
                    'sizes' => [],
                    'total' => 0,
                ];
            }

            $size = (string) $item->size;
            $quantity = (int) $detail->quantity;

            $matrix[$key]['sizes'][$size] =
                ($matrix[$key]['sizes'][$size] ?? 0) + $quantity;

            $matrix[$key]['total'] += $quantity;
        }

        $this->matrix = array_values($matrix);
    }
};
?>


<div>
    <style>
        


@page {
    size: A4 portrait;
    margin: 8mm;
}

body {
    font-family: Arial, sans-serif;
    color: #1f2937;
    background: #f3f6fb;
}

.no-print {
    max-width: 1100px;
    margin: 25px auto;
    padding: 24px;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    box-shadow: 0 4px 15px rgba(0,0,0,0.06);
}

.settings-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}

.settings-title {
    font-size: 18px;
    font-weight: 700;
    color: #1e3a8a;
}

.settings-description {
    color: #64748b;
    font-size: 13px;
    margin-bottom: 18px;
}

.settings-label {
    font-size: 12px;
    font-weight: bold;
    color: #475569;
    margin: 15px 0 9px;
    letter-spacing: .5px;
}

.column-group {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}

.column-button {
    padding: 8px 13px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    background: #f8fafc;
    color: #64748b;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
}

.column-button.active {
    background: #dbeafe;
    border-color: #3b82f6;
    color: #1d4ed8;
}

.column-button:hover {
    border-color: #2563eb;
}

.settings-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 22px;
    padding-top: 15px;
    border-top: 1px solid #e2e8f0;
}

.show-all-button {
    padding: 9px 15px;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    background: #f1f5f9;
    color: #334155;
    font-weight: 600;
    cursor: pointer;
}

.print-button {
    padding: 10px 22px;
    border: none;
    border-radius: 7px;
    background: #2563eb;
    color: white;
    font-weight: bold;
    cursor: pointer;
}

.print-button:hover {
    background: #1d4ed8;
}

.print-container {
    font-family: Arial, sans-serif;
    color: #000;
    background: #fff;
    width: 100%;
}

.print-title {
    text-align: center;
    font-size: 18px;
    font-weight: bold;
    margin-bottom: 4px;
}

.print-subtitle {
    text-align: center;
    font-size: 10px;
    margin-bottom: 14px;
}

.receipt-info {
    width: 100%;
    border-collapse: collapse;
    margin-bottom: 14px;
    font-size: 10px;
}

.receipt-info td {
    padding: 4px 5px;
}

.receiving-matrix {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
    font-size: 12px;
}

.receiving-matrix th,
.receiving-matrix td {
    border: 1px solid #000;
    padding: 10px 3px;
    text-align: center;
    box-sizing: border-box;
    overflow-wrap: anywhere;
    word-break: normal;
}

.receiving-matrix th {
    background: #e5e7eb;
    font-weight: bold;
}

.receiving-matrix .total-row {
    font-weight: bold;
    background: #e5e7eb;
}

.signature-area {
    display: flex;
    justify-content: space-between;
    margin-top: 35px;
    font-size: 9px;
    text-align: center;
}

.signature-box {
    width: 40%;
}

.signature-line {
    border-bottom: 1px solid #000;
    margin-top: 45px;
}

@media screen {
    .print-container {
        max-width: 210mm;
        margin: 20px auto;
        padding: 8mm;
        background: white;
        box-shadow: 0 0 5px #aaa;
    }
}

@media print {
    body {
        background: white !important;
    }

    .no-print {
        display: none !important;
    }

    .print-container {
        width: 100%;
        max-width: none;
        margin: 0;
        padding: 0;
        box-shadow: none;
    }

    .receiving-matrix {
        width: 100%;
        table-layout: fixed;
        font-size: 10px;
    }

    .receiving-matrix th,
    .receiving-matrix td {
        padding: 8px 3px;
    }
}

    </style>

    

<div class="no-print">

    <div class="settings-header">
        <h3 class="settings-title">
            PRINT COLUMN SETTINGS
        </h3>

        <button
            wire:click="showAllColumns"
            type="button"
            class="show-all-button"
        >
            Show All Columns
        </button>
    </div>

    <p class="settings-description">
        Pilih kolom yang ingin ditampilkan pada hasil cetak.
        Klik kembali untuk menyembunyikan kolom.
    </p>

    <div class="settings-label">
        IDENTITY COLUMNS
    </div>

    <div class="column-group">
        @foreach ($availableColumns as $key => $label)
            <button
                wire:click="toggleColumn('{{ $key }}')"
                type="button"
                class="column-button {{ in_array($key, $visibleColumns) ? 'active' : '' }}"
            >
                {{ in_array($key, $visibleColumns) ? '✓ ' : '+ ' }}{{ $label }}
            </button>
        @endforeach
    </div>

    <div class="settings-label">
        SIZE COLUMNS
    </div>

    <div class="column-group">
        @foreach ($sizes as $size)
            <button
                wire:click="toggleColumn('{{ $size }}')"
                type="button"
                class="column-button {{ in_array((string) $size, $visibleColumns) ? 'active' : '' }}"
            >
                {{ in_array((string) $size, $visibleColumns) ? '✓ ' : '+ ' }}{{ $size }}
            </button>
        @endforeach
    </div>

    <div class="settings-footer">
        <span style="font-size:12px; color:#64748b;">
            {{ count($visibleColumns) }} kolom ditampilkan
        </span>

        <button
            onclick="window.print()"
            type="button"
            class="print-button"
        >
            PRINT REPORT
        </button>
    </div>

</div>



    <div class="print-container">

        <div class="print-title">
            PRODUCTION RECEIVING REPORT
        </div>

        <div class="print-subtitle">
            WAREHOUSE MANAGEMENT SYSTEM
        </div>

        <table class="receipt-info">
            <tr>
                <td width="15%">Receipt No</td>
                <td width="35%">: {{ $receipt->receipt_number }}</td>
                <td width="15%">Production Date</td>
                <td>: {{ $receipt->production_date->format('d/m/Y') }}</td>
            </tr>
            <tr>
                <td>Line</td>
                <td>: {{ $receipt->line_name }}</td>
                <td>Hour</td>
                <td>: {{ substr($receipt->hour_period, 0, 5) }}</td>
            </tr>
            <tr>
                <td>Lori</td>
                <td>: {{ $receipt->lori_number }}</td>
                <td>Status</td>
                <td>: {{ $receipt->status }}</td>
            </tr>
        </table>

        
@php
    $identityColumns = ['brand', 'item', 'color', 'article'];

    $visibleIdentityCount = count(
        array_intersect($identityColumns, $visibleColumns)
    );

    $visibleSizes = array_filter(
        $sizes,
        fn ($size) => in_array((string) $size, $visibleColumns)
    );

    $grandTotal = collect($matrix)->sum('total');
@endphp

<table class="receiving-matrix">
    
@php
    $columnWeights = [
        'brand' => 9,
        'item' => 13,
        'color' => 11,
        'article' => 12,
        'total' => 10,
    ];

    $sizeWeight = 3;

    $visibleWeight = 0;

    foreach ($columnWeights as $key => $weight) {
        if (in_array($key, $visibleColumns)) {
            $visibleWeight += $weight;
        }
    }

    $visibleWeight += count($visibleSizes) * $sizeWeight;
@endphp

<colgroup>
    @foreach (['brand', 'item', 'color', 'article'] as $key)
        @if (in_array($key, $visibleColumns))
            <col style="width: {{ ($columnWeights[$key] / $visibleWeight) * 100 }}%">
        @endif
    @endforeach

    @foreach ($visibleSizes as $size)
        <col style="width: {{ ($sizeWeight / $visibleWeight) * 100 }}%">
    @endforeach

    @if (in_array('total', $visibleColumns))
        <col style="width: {{ ($columnWeights['total'] / $visibleWeight) * 100 }}%">
    @endif
</colgroup>

    <thead>
        <tr>
            @if (in_array('brand', $visibleColumns))
                <th>BRAND</th>
            @endif

            @if (in_array('item', $visibleColumns))
                <th>ITEM</th>
            @endif

            @if (in_array('color', $visibleColumns))
                <th>COLOR</th>
            @endif

            @if (in_array('article', $visibleColumns))
                <th>ARTICLE</th>
            @endif

            @foreach ($visibleSizes as $size)
                <th>{{ $size }}</th>
            @endforeach

            @if (in_array('total', $visibleColumns))
                <th>TOTAL</th>
            @endif
        </tr>
    </thead>

    <tbody>
        @forelse ($matrix as $row)
            <tr>
                @if (in_array('brand', $visibleColumns))
                    <td>{{ $row['brand'] }}</td>
                @endif

                @if (in_array('item', $visibleColumns))
                    <td>{{ $row['item'] }}</td>
                @endif

                @if (in_array('color', $visibleColumns))
                    <td>{{ $row['color'] }}</td>
                @endif

                @if (in_array('article', $visibleColumns))
                    <td>{{ $row['article'] }}</td>
                @endif

                @foreach ($visibleSizes as $size)
                    <td>{{ ($row['sizes'][$size] ?? 0) == 0 ? '' : $row['sizes'][$size] }}</td>
                @endforeach

                @if (in_array('total', $visibleColumns))
                    <td><strong>{{ $row['total'] }}</strong></td>
                @endif
            </tr>
        @empty
            <tr>
                <td colspan="{{ max(1, $visibleIdentityCount + count($visibleSizes) + (in_array('total', $visibleColumns) ? 1 : 0)) }}">
                    Belum ada hasil scanning.
                </td>
            </tr>
        @endforelse
    </tbody>

    @if (count($matrix))
        <tfoot>
            <tr class="total-row">

                @if ($visibleIdentityCount > 0)
                    <td colspan="{{ $visibleIdentityCount }}">
                        GRAND TOTAL
                    </td>
                @endif

                @foreach ($visibleSizes as $size)
                    <td>
                @php
                        $sizeTotal = collect($matrix)->sum(fn ($row) => $row['sizes'][$size] ?? 0);
                @endphp

                        {{ $sizeTotal == 0 ? '' : $sizeTotal }}
                    </td>
                @endforeach

                @if (in_array('total', $visibleColumns))
                    <td>
                        @if ($visibleIdentityCount === 0 && count($visibleSizes) === 0)
                            GRAND TOTAL:
                        @elseif ($visibleIdentityCount === 0)
                            GRAND TOTAL: {{ $grandTotal }}
                        @else
                            {{ $grandTotal }}
                        @endif
                    </td>
                @endif

            </tr>
        </tfoot>
    @endif
</table>


        <div class="signature-area">
            <div class="signature-box">
                Received By
                <div class="signature-line"></div>
            </div>

            <div class="signature-box">
                Checked By
                <div class="signature-line"></div>
            </div>
        </div>

    </div>
</div>
