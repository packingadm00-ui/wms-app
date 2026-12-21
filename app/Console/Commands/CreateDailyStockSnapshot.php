<?php

namespace App\Console\Commands;

use App\Services\StockSnapshotService;
use Illuminate\Console\Command;

class CreateDailyStockSnapshot extends Command
{
    protected $signature = 'stock:snapshot-daily';

    protected $description = 'Create daily automatic stock snapshot';

    public function handle(StockSnapshotService $service): int
    {
        try {
            $snapshotId = $service->createSnapshot(
                'automatic',
                'Daily Stock Snapshot'
            );

            $this->info(
                "Daily Stock Snapshot processed successfully. ID: {$snapshotId}"
            );

            return self::SUCCESS;

        } catch (\Throwable $e) {
            report($e);

            $this->error(
                'Failed to create Daily Stock Snapshot: ' . $e->getMessage()
            );

            return self::FAILURE;
        }
    }
}
