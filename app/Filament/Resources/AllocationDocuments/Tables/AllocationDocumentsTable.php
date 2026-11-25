<?php

namespace App\Filament\Resources\AllocationDocuments\Tables;

use App\Models\AllocationDocument;
use App\Services\AllocationService;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AllocationDocumentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('allocation_number')
                    ->label('Allocation No.')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('allocation_date')
                    ->label('Date')
                    ->date('d M Y')
                    ->sortable(),

                TextColumn::make('selectedPurchaseOrders_count')
                    ->counts('selectedPurchaseOrders')
                    ->label('Total PO')
                    ->alignCenter(),

                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'Draft' => 'gray',
                        'Posted' => 'success',
                        'Reversed' => 'danger',
                        'Deleted' => 'gray',
                        default => 'gray',
                    }),

                TextColumn::make('createdBy.name')
                    ->label('Created By')
                    ->placeholder('-')
                    ->toggleable(),

                TextColumn::make('posted_at')
                    ->label('Posted At')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(),

                TextColumn::make('deletedBy.name')
                    ->label('Deleted By')
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('deleted_at')
                    ->label('Deleted At')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options([
                        'Draft' => 'Draft',
                        'Posted' => 'Posted',
                        'Reversed' => 'Reversed',
                        'Deleted' => 'Deleted',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        $status = $data['value'] ?? null;

                        // Default list: hide Deleted documents. When a status is
                        // selected, show only that status, including Deleted.
                        return $status
                            ? $query->where('status', $status)
                            : $query->where('status', '!=', 'Deleted');
                    }),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (AllocationDocument $record): bool => $record->status === 'Draft'),

                Action::make('delete')
                    ->label('Delete')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading(fn (AllocationDocument $record): string =>
                        'Delete Allocation ' . $record->allocation_number
                    )
                    ->modalDescription(fn (AllocationDocument $record): string =>
                        $record->status === 'Draft'
                            ? 'Draft allocation will be marked as Deleted. Its details and source history will be preserved.'
                            : 'This allocation will be marked as Deleted. Its details, production sources, and audit history will be preserved.'
                    )
                    ->form([
                        Textarea::make('reason')
                            ->label('Deletion Reason')
                            ->rows(3)
                            ->maxLength(2000)
                            ->required(fn (AllocationDocument $record): bool =>
                                in_array($record->status, ['Posted', 'Reversed'], true)
                            )
                            ->helperText(fn (AllocationDocument $record): string =>
                                $record->status === 'Draft'
                                    ? 'Optional for Draft allocations.'
                                    : 'Required for Posted or Reversed allocations.'
                            ),
                    ])
                    ->visible(function (AllocationDocument $record): bool {
                        if ($record->status === 'Deleted') {
                            return false;
                        }

                        if ($record->status === 'Draft') {
                            return auth()->check();
                        }

                        return in_array($record->status, ['Posted', 'Reversed'], true)
                            && (bool) (auth()->user()?->isAdmin());
                    })
                    ->action(function (
                        AllocationDocument $record,
                        array $data,
                        AllocationService $service
                    ): void {
                        $service->deleteAllocation(
                            $record,
                            $data['reason'] ?? null
                        );
                    }),
            ])
            ->defaultSort('allocation_date', 'desc');
    }
}
