<?php

namespace App\Filament\Resources\PurchaseOrders\RelationManagers;

use App\Models\Article;
use App\Models\ArticleColour;
use App\Models\Item;
use App\Models\PoEtdSchedule;
use App\Models\PoEtdScheduleDetail;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DetailsRelationManager extends RelationManager
{
    protected static string $relationship = 'details';

    // Form untuk mengedit detail yang sudah tersimpan.
    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('item_id')
                ->label('Item Code')
                ->options(
                    Item::where('is_active', true)
                        ->orderBy('item_code')
                        ->pluck('item_code', 'id')
                        ->toArray()
                )
                ->searchable()
                ->required(),

            TextInput::make('quantity')
                ->label('Quantity')
                ->numeric()
                ->integer()
                ->minValue(1)
                ->required(),

            TextInput::make('fob')
                ->label('FOB / Pair')
                ->numeric()
                ->prefix('Rp')
                ->minValue(0),

            TextInput::make('hpp')
                ->label('HPP / Pair')
                ->numeric()
                ->prefix('Rp')
                ->minValue(0)
                ->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set): void {
                    $hpp = (float) ($get('hpp') ?? 0);
                    $ppn = (float) ($get('ppn_percentage') ?? 0);

                    $set('inc_ppn', round($hpp * (1 + $ppn / 100), 2));
                }),

            TextInput::make('ppn_percentage')
                ->label('PPN (%)')
                ->numeric()
                ->suffix('%')
                ->minValue(0)
                ->live(onBlur: true)
                ->afterStateUpdated(function (Get $get, Set $set): void {
                    $hpp = (float) ($get('hpp') ?? 0);
                    $ppn = (float) ($get('ppn_percentage') ?? 0);

                    $set('inc_ppn', round($hpp * (1 + $ppn / 100), 2));
                }),

            TextInput::make('inc_ppn')
                ->label('INC PPN / Pair')
                ->numeric()
                ->prefix('Rp')
                ->readOnly()
                ->dehydrated(),
        ]);
    }

    public function table(Table $table): Table
    {
        $sizeFields = [];

        foreach (range(28, 46) as $size) {
            $sizeFields[] = TextInput::make("qty_{$size}")
                ->label("Size {$size}")
                ->numeric()
                ->integer()
                ->minValue(0)
                ->default(0)
                ->live();
        }

        return $table
            ->recordTitleAttribute('id')
            ->columns([
                TextColumn::make('item.item_code')
                    ->label('Item Code')
                    ->searchable(),

                TextColumn::make('item.article.article_no')
                    ->label('Article No'),

                TextColumn::make('item.article.articleName.article_name')
                    ->label('Article Name'),

                TextColumn::make('item.article.brand.brand_name')
                    ->label('Brand'),

                TextColumn::make('item.article.gender')
                    ->label('Gender'),

                TextColumn::make('item.articleColour.colour_name')
                    ->label('Colour'),

                TextColumn::make('item.size')
                    ->label('Size'),

                TextColumn::make('quantity')
                    ->label('Quantity'),

                TextColumn::make('cost_cbd')
                    ->label('Cost CBD / Unit')
                    ->money('IDR'),

                TextColumn::make('cost_total')
                    ->label('Total Cost')
                    ->state(fn ($record) =>
                        $record->quantity * $record->cost_cbd
                    )
                    ->money('IDR'),

                TextColumn::make('price_tag')
                    ->label('Price Tag / Unit')
                    ->money('IDR'),

                TextColumn::make('price_total')
                    ->label('Total Price Tag')
                    ->state(fn ($record) =>
                        $record->quantity * $record->price_tag
                    )
                    ->money('IDR'),
            ])
            ->headerActions([
                Action::make('addSizeMatrix')
                    ->label('Add Size Matrix')
                    ->icon('heroicon-o-plus')
                    ->modalWidth('7xl')
                    ->schema([
                        Section::make('Article Information')
                            ->schema([
                                Select::make('article_id')
                                    ->label('Article No.')
                                    ->options(
                                        Article::where('is_active', true)
                                            ->orderBy('article_no')
                                            ->pluck('article_no', 'id')
                                            ->toArray()
                                    )
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(function (
                                        $state,
                                        Get $get,
                                        Set $set
                                    ): void {
                                        $article = Article::find($state);

                                        $fob = (float) ($article?->fob ?? 0);
                                        $hpp = (float) ($article?->hpp ?? 0);
                                        $ppn = (float) ($article?->ppn_percentage ?? 0);

                                        $set('fob', $fob);
                                        $set('hpp', $hpp);
                                        $set('ppn_percentage', $ppn);

                                        $set(
                                            'inc_ppn',
                                            round($hpp * (1 + $ppn / 100), 2)
                                        );
                                    })
                                    ->required(),

                                Placeholder::make('article_name')
                                    ->label('Article Name')
                                    ->content(function (Get $get) {
                                        return Article::with('articleName')
                                            ->find($get('article_id'))
                                            ?->articleName
                                            ?->article_name ?? '-';
                                    }),

                                Placeholder::make('brand')
                                    ->label('Brand')
                                    ->content(function (Get $get) {
                                        return Article::with('brand')
                                            ->find($get('article_id'))
                                            ?->brand
                                            ?->brand_name ?? '-';
                                    }),

                                Placeholder::make('gender')
                                    ->label('Gender')
                                    ->content(function (Get $get) {
                                        return Article::find($get('article_id'))
                                            ?->gender ?? '-';
                                    }),
                            ])
                            ->columns(2),

                        Section::make('Colour Information')
                            ->schema([
                                Select::make('article_colour_id')
                                    ->label('Colour')
                                    ->options(function (Get $get) {
                                        $article = Article::find($get('article_id'));

                                        if (! $article) {
                                            return [];
                                        }

                                        return ArticleColour::where(
                                            'article_name_id',
                                            $article->article_name_id
                                        )
                                            ->where('is_active', true)
                                            ->orderBy('colour_name')
                                            ->get()
                                            ->mapWithKeys(fn ($colour) => [
                                                $colour->id =>
                                                    $colour->colour_name
                                                    . ' (' . $colour->colour_code . ')',
                                            ])
                                            ->toArray();
                                    })
                                    ->searchable()
                                    ->required()
                                    ->disabled(fn (Get $get) => ! $get('article_id')),
                            ]),

                        Section::make('Size Quantity Matrix')
                            ->description('Isi quantity untuk setiap ukuran. Kosongkan atau isi 0 jika tidak ada pesanan.')
                            ->schema($sizeFields)
                            ->columns(5),

                        Section::make('ETD Schedule')
                            ->description('Isi tanggal dan total quantity untuk setiap jadwal Article + Colour. Quantity akan dibagi otomatis ke size secara proporsional.')
                            ->schema([
                                Repeater::make('etd_schedules')
                                    ->label('ETD Slots')
                                    ->schema([
                                        TextInput::make('slot_name')
                                            ->label('Slot')
                                            ->placeholder('W1')
                                            ->required()
                                            ->maxLength(20),

                                        DatePicker::make('etd_date')
                                            ->label('ETD Date')
                                            ->native(false)
                                            ->required(),

                                        TextInput::make('quantity')
                                            ->label('Total ETD Quantity')
                                            ->numeric()
                                            ->integer()
                                            ->minValue(0)
                                            ->default(0)
                                            ->required(),
                                    ])
                                    ->columns(3)
                                    ->defaultItems(0)
                                    ->addActionLabel('Add ETD Slot')
                                    ->reorderable(false)
                                    ->columnSpanFull(),
                            ]),

                        Section::make('Price Information')
                        ->schema([
                            TextInput::make('fob')
                                ->label('FOB / Pair')
                                ->numeric()
                                ->prefix('Rp')
                                ->default(0)
                                ->minValue(0),

                            TextInput::make('hpp')
                                ->label('HPP / Pair')
                                ->numeric()
                                ->prefix('Rp')
                                ->default(0)
                                ->minValue(0)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (Get $get, Set $set): void {
                                    $hpp = (float) ($get('hpp') ?? 0);
                                    $ppn = (float) ($get('ppn_percentage') ?? 0);

                                    $set('inc_ppn', round($hpp * (1 + $ppn / 100), 2));
                                }),

                            TextInput::make('ppn_percentage')
                                ->label('PPN (%)')
                                ->numeric()
                                ->suffix('%')
                                ->default(0)
                                ->minValue(0)
                                ->live(onBlur: true)
                                ->afterStateUpdated(function (Get $get, Set $set): void {
                                    $hpp = (float) ($get('hpp') ?? 0);
                                    $ppn = (float) ($get('ppn_percentage') ?? 0);

                                    $set('inc_ppn', round($hpp * (1 + $ppn / 100), 2));
                                }),

                            TextInput::make('inc_ppn')
                                ->label('INC PPN / Pair')
                                ->numeric()
                                ->prefix('Rp')
                                ->readOnly()
                                ->dehydrated()
                                ->default(0),

                            Placeholder::make('total_quantity')
                                ->label('Total Quantity')
                                ->content(function (Get $get) {
                                    $total = 0;

                                    foreach (range(28, 46) as $size) {
                                        $total += (int) $get("qty_{$size}");
                                    }

                                    return number_format($total) . ' Pairs';
                                }),
                        ])
                        ->columns(2),
                    ])
                    ->action(function (array $data) {
                        $article = Article::findOrFail($data['article_id']);
                        $colour = ArticleColour::findOrFail(
                            $data['article_colour_id']
                        );

                        if ($article->article_name_id != $colour->article_name_id) {
                            throw ValidationException::withMessages([
                                'article_colour_id' =>
                                    'Colour tidak sesuai dengan Article Name.',
                            ]);
                        }

                        $fob = (float) ($data['fob'] ?? 0);
                        $hpp = (float) ($data['hpp'] ?? 0);
                        $ppn = (float) ($data['ppn_percentage'] ?? 0);

                        $incPpn = round(
                            $hpp * (1 + $ppn / 100),
                            2
                        );
                        $details = [];

                        foreach (range(28, 46) as $size) {
                            $qty = (int) ($data["qty_{$size}"] ?? 0);

                            if ($qty <= 0) {
                                continue;
                            }

                            $item = Item::where('article_id', $article->id)
                                ->where('article_colour_id', $colour->id)
                                ->where('size', $size)
                                ->where('is_active', true)
                                ->first();

                            if (! $item) {
                                throw ValidationException::withMessages([
                                    "qty_{$size}" =>
                                        "Item untuk size {$size} belum tersedia di Master Item.",
                                ]);
                            }

                            $details[] = [
                                'item_id' => $item->id,
                                'quantity' => $qty,

                                // Struktur harga baru
                                'fob' => $fob,
                                'hpp' => $hpp,
                                'ppn_percentage' => $ppn,
                                'inc_ppn' => $incPpn,

                                // Pertahankan kolom lama untuk kompatibilitas
                                'cost_cbd' => $fob,
                                'price_tag' => $hpp,
                                'unit_price' => $hpp,
                            ];
                        }

                        if (empty($details)) {
                            throw ValidationException::withMessages([
                                'article_id' =>
                                    'Isi minimal satu quantity lebih dari 0.',
                            ]);
                        }

                        $etdSchedules = $data['etd_schedules'] ?? [];

                        // Prevent duplicate slot names within the same Article + Colour input.
                        $slotNames = array_map(
                            fn ($schedule) => strtoupper(trim((string) ($schedule['slot_name'] ?? ''))),
                            $etdSchedules
                        );

                        if (count($slotNames) !== count(array_unique($slotNames))) {
                            throw ValidationException::withMessages([
                                'etd_schedules' => 'Nama slot ETD tidak boleh duplikat untuk Article + Colour yang sama.',
                            ]);
                        }

                        $purchaseOrder = $this->getOwnerRecord();

                        DB::transaction(function () use (
                            $details,
                            $etdSchedules,
                            $purchaseOrder,
                            $article,
                            $colour
                        ) {
                            foreach ($details as $detail) {
                                $purchaseOrder->details()->updateOrCreate(
                                    ['item_id' => $detail['item_id']],
                                    $detail
                                );
                            }

                            // Refresh PO details so ETD distribution uses the saved size matrix.
                            $orderDetails = $purchaseOrder->details()
                                ->whereIn('item_id', array_column($details, 'item_id'))
                                ->get()
                                ->keyBy('item_id');

                            $sizeOrders = $orderDetails
                                ->map(fn ($row) => (int) $row->quantity)
                                ->all();

                            $totalOrderQuantity = array_sum($sizeOrders);

                            foreach ($etdSchedules as $scheduleData) {
                                $slotName = strtoupper(trim((string) $scheduleData['slot_name']));
                                $scheduleQuantity = (int) ($scheduleData['quantity'] ?? 0);

                                $schedule = PoEtdSchedule::updateOrCreate(
                                    [
                                        'purchase_order_id' => $purchaseOrder->id,
                                        'article_id' => $article->id,
                                        'article_colour_id' => $colour->id,
                                        'slot_name' => $slotName,
                                    ],
                                    [
                                        'etd_date' => $scheduleData['etd_date'],
                                        'quantity' => $scheduleQuantity,
                                    ]
                                );

                                // Distribute each slot total proportionally across sizes.
                                $allocations = $this->distributeScheduleQuantity(
                                    $sizeOrders,
                                    $scheduleQuantity
                                );

                                foreach ($allocations as $itemId => $quantity) {
                                    PoEtdScheduleDetail::updateOrCreate(
                                        [
                                            'po_etd_schedule_id' => $schedule->id,
                                            'item_id' => $itemId,
                                        ],
                                        [
                                            'quantity' => $quantity,
                                        ]
                                    );
                                }
                            }
                        });

                        $totalOrderQuantity = array_sum(array_column($details, 'quantity'));
                        $totalScheduledQuantity = array_sum(array_map(
                            fn ($schedule) => (int) ($schedule['quantity'] ?? 0),
                            $etdSchedules
                        ));

                        if ($etdSchedules && $totalScheduledQuantity !== $totalOrderQuantity) {
                            $difference = $totalOrderQuantity - $totalScheduledQuantity;
                            $message = $difference > 0
                                ? number_format($difference) . ' pairs belum memiliki jadwal ETD.'
                                : number_format(abs($difference)) . ' pairs melebihi total order.';

                            Notification::make()
                                ->warning()
                                ->title('ETD Quantity Mismatch')
                                ->body(
                                    'Order: ' . number_format($totalOrderQuantity)
                                    . ' pairs | Scheduled: ' . number_format($totalScheduledQuantity)
                                    . ' pairs. ' . $message . ' Data tetap disimpan.'
                                )
                                ->persistent()
                                ->send();
                        }
                    }),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }


    /**
     * Distribute one ETD slot total across the selected size quantities.
     * Largest-remainder rounding keeps the sum exactly equal to the slot total.
     * This intentionally does not cap the slot total to the PO total:
     * quantity mismatches are warnings, not blockers.
     */
    protected function distributeScheduleQuantity(array $sizeOrders, int $scheduleQuantity): array
    {
        if ($scheduleQuantity < 0) {
            throw ValidationException::withMessages([
                'etd_schedules' => 'ETD quantity tidak boleh negatif.',
            ]);
        }

        $totalOrder = array_sum($sizeOrders);

        if ($totalOrder <= 0) {
            return array_fill_keys(array_keys($sizeOrders), 0);
        }

        $allocations = [];
        $remainders = [];
        $allocated = 0;

        foreach ($sizeOrders as $itemId => $orderQuantity) {
            $exact = ($scheduleQuantity * (int) $orderQuantity) / $totalOrder;
            $base = (int) floor($exact);

            $allocations[$itemId] = $base;
            $remainders[$itemId] = $exact - $base;
            $allocated += $base;
        }

        arsort($remainders);

        $remaining = $scheduleQuantity - $allocated;

        foreach ($remainders as $itemId => $remainder) {
            if ($remaining <= 0) {
                break;
            }

            $allocations[$itemId]++;
            $remaining--;
        }

        return $allocations;
    }
}
