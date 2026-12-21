<?php

namespace App\Filament\Pages;

use App\Filament\Resources\AllocationDocuments\AllocationDocumentResource;
use App\Models\AllocationDocument;
use App\Models\Brand;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Pages\Page;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Concerns\InteractsWithTable;
use Illuminate\Database\Eloquent\Builder;
use App\Services\AllocationService;
use Filament\Actions\BulkAction;
use Filament\Tables\Enums\ToolbarActionPosition;;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Filament\Notifications\Notification;
use App\Exports\AllocationDocumentExport;
use Filament\Actions\Action;
use Maatwebsite\Excel\Facades\Excel;

class PoAllocationHistory extends Page implements HasTable
{
    use InteractsWithTable;

    protected string $view = 'filament.pages.po-allocation-history';

    protected static ?string $navigationLabel = 'PO Allocation History';

    protected static ?string $title = 'PO Allocation History';

    protected static string|\UnitEnum|null $navigationGroup = 'Production';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-clock';

    protected static ?int $navigationSort = 3;

    protected static ?string $slug = 'po-allocation-history';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                AllocationDocument::query()
                    
            )

            ->columns([
                
                TextColumn::make('allocation_number')
                    ->label('Allocation Document No.')
                    ->searchable()
                    ->sortable()
                    ->url(fn (AllocationDocument $record): string =>
                        AllocationDocumentResource::getUrl('edit', [
                            'record' => $record->getKey(),
                        ])
                    )
                    ->color('primary')
                    ->weight('bold'),
                    


                TextColumn::make('allocation_date')
                    ->label('Allocation Date')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('posted_at')
                    ->label('Posted Date')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Draft' => 'warning',
                        'Posted' => 'success',
                        'Reversed' => 'danger',
                        'Deleted' => 'gray',
                        default => 'gray',
                    })
                    ->sortable(),

                TextColumn::make('article_numbers')
                    ->label('Article No.')
                    ->state(fn (AllocationDocument $record): string =>
                        $record->details
                            ->map(fn ($detail) =>
                                $detail->item?->article?->article_no
                            )
                            ->filter()
                            ->unique()
                            ->implode(', ') ?: '-'
                    )
                    ->searchable(query: function (
                        Builder $query,
                        string $search
                    ): Builder {
                        return $query->whereHas(
                            'details.item.article',
                            fn (Builder $q) =>
                                $q->where('article_no', 'like', "%{$search}%")
                        );
                    })
                    ->wrap(),

                TextColumn::make('brands')
                    ->label('Brand')
                    ->state(fn (AllocationDocument $record): string =>
                        $record->details
                            ->map(fn ($detail) =>
                                $detail->item?->article?->brand?->brand_name
                            )
                            ->filter()
                            ->unique()
                            ->implode(', ') ?: '-'
                    )
                    ->wrap(),

                TextColumn::make('po_numbers')
                    ->label('PO Number')
                    ->state(fn (AllocationDocument $record): string =>
                        $record->selectedPurchaseOrders
                            ->pluck('po_number')
                            ->filter()
                            ->unique()
                            ->implode(', ') ?: '-'
                    )
                    ->searchable(query: function (
                        Builder $query,
                        string $search
                    ): Builder {
                        return $query->whereHas(
                            'selectedPurchaseOrders',
                            fn (Builder $q) =>
                                $q->where('po_number', 'like', "%{$search}%")
                        );
                    })
                    ->wrap(),

                TextColumn::make('po_categories')
                    ->label('PO Category')
                    ->state(fn (AllocationDocument $record): string =>
                        $record->selectedPurchaseOrders
                            ->pluck('po_category')
                            ->filter()
                            ->unique()
                            ->implode(', ') ?: '-'
                    )
                    ->wrap(),

                TextColumn::make('total_allocation')
                    ->label('Total Allocation')
                    ->state(fn (AllocationDocument $record): string =>
                        number_format(
                            (int) $record->details->sum('quantity')
                        )
                    )
                    ->alignEnd(),
                    

                TextColumn::make('postedBy.name')
                    ->label('Posted By')
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->recordActions([
                Action::make('export')
                    ->label('Export Excel')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->color('success')
                    ->action(function (AllocationDocument $record) {
                        $fileName = 'Allocation-' .
                            preg_replace(
                                '/[^A-Za-z0-9_-]/',
                                '-',
                                $record->allocation_number
                            ) . '.xlsx';

                        return Excel::download(
                            new AllocationDocumentExport($record),
                            $fileName
                        );
                    }),
            ])
            ->filters([
                Filter::make('posted_date')
                    ->label('Posted Date')
                    ->form([
                        DatePicker::make('from')
                            ->label('From Date'),

                        DatePicker::make('until')
                            ->label('To Date'),
                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {
                        return $query
                            ->when(
                                $data['from'] ?? null,
                                fn (Builder $q, $date) =>
                                    $q->whereDate('posted_at', '>=', $date)
                            )
                            ->when(
                                $data['until'] ?? null,
                                fn (Builder $q, $date) =>
                                    $q->whereDate('posted_at', '<=', $date)
                            );
                    }),

                SelectFilter::make('po_category')
                    ->label('PO Category')
                    ->options([
                        'PROMO' => 'PROMO',
                        'PRE-PACK' => 'PRE-PACK',
                        'UMA' => 'UMA',
                        'DM-MP' => 'DM-MP',
                        'BUFFER' => 'BUFFER',
                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {
                        $category = $data['value'] ?? null;

                        return $query->when(
                            $category,
                            fn (Builder $q) =>
                                $q->whereHas(
                                    'selectedPurchaseOrders',
                                    fn (Builder $po) =>
                                        $po->where('po_category', $category)
                                )
                        );
                    }),
                
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'Draft' => 'Draft',
                        'Posted' => 'Posted',
                        'Reversed' => 'Reversed',
                        'Deleted' => 'Deleted',
                    ])
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {
                        $status = $data['value'] ?? null;

                        // Jika status dipilih, tampilkan hanya status tersebut.
                        if ($status) {
                            return $query->where('status', $status);
                        }

                        // Default: sembunyikan dokumen Deleted.
                        return $query->where('status', '!=', 'Deleted');
                    }),

                SelectFilter::make('brand')
                    ->label('Brand')
                    ->options(fn (): array =>
                        Brand::query()
                            ->orderBy('brand_name')
                            ->pluck('brand_name', 'id')
                            ->toArray()
                    )
                    ->query(function (
                        Builder $query,
                        array $data
                    ): Builder {
                        $brandId = $data['value'] ?? null;

                        return $query->when(
                            $brandId,
                            fn (Builder $q) =>
                                $q->whereHas(
                                    'details.item.article.brand',
                                    fn (Builder $brand) =>
                                        $brand->whereKey($brandId)
                                )
                        );
                    }),
            ])
            ->defaultSort('posted_at', 'desc')
            ->paginated([10, 25, 50, 100])

        ->toolbarActions([
            BulkAction::make('permanentDelete')
                ->label('Permanent Delete')
                ->icon('heroicon-o-trash')
                ->color('danger')
                ->requiresConfirmation()
                ->modalHeading('Permanently Delete Allocation Documents')
                ->modalDescription(
                    'This action cannot be undone. Only Allocation Documents with Deleted status can be permanently deleted.'
                )
                ->modalSubmitActionLabel('Yes, permanently delete')
                ->visible(fn (): bool => auth()->user()?->isAdmin() ?? false)
                ->action(function (
                    Collection $records,
                    AllocationService $allocationService
                ): void {
                    DB::transaction(function () use (
                        $records,
                        $allocationService
                    ) {
                        foreach ($records as $record) {
                            $allocationService->permanentlyDeleteAllocation(
                                $record
                            );
                        }
                    });

                    Notification::make()
                        ->title('Permanent Delete Successful')
                        ->body(
                            $records->count() . ' allocation document(s) permanently deleted.'
                        )
                        ->success()
                        ->send();
                }),
        ]);

    }
    
}
