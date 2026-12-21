<?php

namespace App\Filament\Pages;

use App\Models\StockSnapshot;
use App\Services\StockSnapshotService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Actions\DeleteAction;
use App\Exports\Stock\Snapshots\StockSnapshotWorkbookExport;
use Maatwebsite\Excel\Facades\Excel;

class StockSnapshotManagement extends Page
{
    protected string $view = 'filament.pages.stock-snapshot-management';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-camera';

    protected static ?string $navigationLabel = 'Stock Snapshot';

    protected static ?string $title = 'Stock Snapshot Management';

    protected static string|\UnitEnum|null $navigationGroup = 'Stock';

    protected static ?int $navigationSort = 7;

    public function getTotalSnapshotsProperty(): int
    {
        return StockSnapshot::count();
    }

    public function getAutomaticSnapshotsProperty(): int
    {
        return StockSnapshot::where('type', 'automatic')->count();
    }

    public function getManualSnapshotsProperty(): int
    {
        return StockSnapshot::where('type', 'manual')->count();
    }

    public function getSnapshotsProperty()
    {
        return StockSnapshot::query()
            ->withCount('details')
            ->with('creator')
            ->orderByDesc('snapshot_date')
            ->orderByDesc('snapshot_time')
            ->orderByDesc('id')
            ->paginate(10);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('createManualSnapshot')
                ->label('Create Manual Snapshot')
                ->icon('heroicon-o-camera')
                ->color('primary')
                ->modalHeading('Create Manual Stock Snapshot')
                ->modalDescription(
                    'The system will save the current stock balances as a new snapshot. Existing stock balances will not be changed.'
                )
                ->modalSubmitActionLabel('Confirm Snapshot')
                ->form([
                    Textarea::make('notes')
                        ->label('Notes')
                        ->placeholder('Enter snapshot notes (optional)')
                        ->rows(3)
                        ->maxLength(1000)
                        ->nullable(),
                ])
                ->action(function (array $data): void {
                    $snapshotId = app(StockSnapshotService::class)
                        ->createSnapshot(
                            'manual',
                            $data['notes'] ?? null
                        );

                    Notification::make()
                        ->title('Manual Snapshot Created')
                        ->body("Snapshot ID: {$snapshotId}")
                        ->success()
                        ->send();
                }),
        ];
    }

    public function openSnapshotDetails(int $snapshotId): void
    {
        StockSnapshot::query()->findOrFail($snapshotId);

        $this->redirect(
            StockSnapshotDetail::getUrl([
                'snapshotId' => $snapshotId,
            ])
        );
    }
    public function deleteSnapshot(int $snapshotId): void
    {
        $snapshot = StockSnapshot::findOrFail($snapshotId);

        $snapshot->delete();

        Notification::make()
            ->title('Snapshot Deleted')
            ->body("Snapshot #{$snapshotId} has been deleted.")
            ->success()
            ->send();
    }

    public function exportSnapshot(int $snapshotId)
    {
        $snapshot = StockSnapshot::findOrFail($snapshotId);

        $fileName = 'Stock_Snapshot_'
            . $snapshot->snapshot_date->format('Ymd')
            . '_ID_'
            . $snapshot->id
            . '.xlsx';

        return Excel::download(
            new StockSnapshotWorkbookExport($snapshotId),
            $fileName
        );
    }
}
