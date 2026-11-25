@php
    $details = $record->details()->with(['item.article'])->get();

    $totalQuantity = $details->sum('quantity');

    $totalArticle = $details
        ->pluck('item.article.article_no')
        ->filter()
        ->unique()
        ->count();

    $totalColour = $details
        ->pluck('item.article_colour_id')
        ->filter()
        ->unique()
        ->count();

    $totalCost = $details->sum(
        fn ($detail) => $detail->quantity * $detail->cost_cbd
    );

    $totalPrice = $details->sum(
        fn ($detail) => $detail->quantity * $detail->price_tag
    );
@endphp

<div>
    <div style="display:grid; grid-template-columns:repeat(5,minmax(0,1fr)); gap:16px;">

        <x-filament::section compact>
            <div>Total Quantity</div>
            <div style="font-size:24px;font-weight:700;margin-top:8px;">
                {{ number_format($totalQuantity) }}
            </div>
            <div>Pairs</div>
        </x-filament::section>

        <x-filament::section compact>
            <div>Total Article</div>
            <div style="font-size:24px;font-weight:700;margin-top:8px;">
                {{ number_format($totalArticle) }}
            </div>
        </x-filament::section>

        <x-filament::section compact>
            <div>Total Colour</div>
            <div style="font-size:24px;font-weight:700;margin-top:8px;">
                {{ number_format($totalColour) }}
            </div>
        </x-filament::section>

        <x-filament::section compact>
            <div>Total FOB</div>
            <div style="font-size:20px;font-weight:700;margin-top:8px;">
                Rp {{ number_format($totalCost,0,',','.') }}
            </div>
        </x-filament::section>

        <x-filament::section compact>
            <div>Total HPP</div>
            <div style="font-size:20px;font-weight:700;margin-top:8px;">
                Rp {{ number_format($totalPrice,0,',','.') }}
            </div>
        </x-filament::section>

        <x-filament::section compact>
            <div>Total INC PPN</div>
            <div style="font-size:20px;font-weight:700;margin-top:8px;">
                Rp {{ number_format($totalPrice,0,',','.') }}
            </div>
        </x-filament::section>
    </div>
</div>
