<?php

namespace App\Filament\Pages;

use App\Models\StockSnapshot;
use App\Models\StockSnapshotDetail as SnapshotDetail;
use Filament\Pages\Page;
use Illuminate\Support\Collection;

class StockSnapshotDetail extends Page
{
    protected string $view = 'filament.pages.stock-snapshot-detail';

    protected static ?string $slug = 'stock-snapshot-detail/{snapshotId}';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Stock Snapshot Detail';

    public int $snapshotId;

    public string $selectedBucket = 'all';

    public function mount(int $snapshotId): void
    {
        $this->snapshotId = $snapshotId;

        StockSnapshot::query()->findOrFail($snapshotId);
    }

    public function getSelectedSnapshotProperty(): StockSnapshot
    {
        return StockSnapshot::query()
            ->with('creator')
            ->withCount('details')
            ->findOrFail($this->snapshotId);
    }

    public function selectBucket(string $bucket): void
    {
        $allowedBuckets = [
            'all',
            'ready_inspection',
            'release_inspection',
            'repair',
        ];

        if (in_array($bucket, $allowedBuckets, true)) {
            $this->selectedBucket = $bucket;
        }
    }

    public function getSelectedSnapshotDetailsProperty(): Collection
    {
        return SnapshotDetail::query()
            ->where('stock_snapshot_id', $this->snapshotId)
            ->when(
                $this->selectedBucket !== 'all',
                fn ($query) => $query->where(
                    'stock_snapshot_details.bucket',
                    $this->selectedBucket
                )
            )
            ->join(
                'purchase_order_details as pod',
                'pod.id',
                '=',
                'stock_snapshot_details.purchase_order_detail_id'
            )
            ->join(
                'purchase_orders as po',
                'po.id',
                '=',
                'pod.purchase_order_id'
            )
            ->join(
                'items as i',
                'i.id',
                '=',
                'stock_snapshot_details.item_id'
            )
            ->leftJoin('articles as a', 'a.id', '=', 'i.article_id')
            ->leftJoin('article_names as an', 'an.id', '=', 'a.article_name_id')
            ->leftJoin('article_colours as ac', 'ac.id', '=', 'i.article_colour_id')
            ->select([
                'stock_snapshot_details.*',
                'po.po_number',
                'po.order_month',
                'po.order_year',
                'a.article_no',
                'an.article_name',
                'ac.colour_name',
                'i.size',
            ])
            ->orderBy('po.po_number')
            ->orderBy('a.article_no')
            ->orderBy('ac.colour_name')
            ->orderBy('i.size')
            ->orderBy('stock_snapshot_details.bucket')
            ->get();
    }

    public function getSnapshotMatrixRowsProperty(): Collection
    {
        $details = $this->selectedSnapshotDetails;

        if ($details->isEmpty()) {
            return collect();
        }

        $includeBucket = $this->selectedBucket === 'all';

        return $details
            ->groupBy(function ($detail) use ($includeBucket) {
                $key = [
                    $detail->po_number,
                    $detail->order_month,
                    $detail->order_year,
                    $detail->article_no,
                    $detail->article_name,
                    $detail->colour_name,
                ];

                if ($includeBucket) {
                    $key[] = $detail->bucket;
                }

                return json_encode($key);
            })
            ->map(function (Collection $items) use ($includeBucket) {
                $first = $items->first();

                $sizes = array_fill_keys(range(28, 47), 0);

                foreach ($items as $item) {
                    $size = (int) $item->size;

                    if (array_key_exists($size, $sizes)) {
                        $sizes[$size] += (int) $item->quantity;
                    }
                }

                return (object) [
                    'po_number' => $first->po_number,
                    'order_month' => $first->order_month,
                    'order_year' => $first->order_year,
                    'article_no' => $first->article_no,
                    'article_name' => $first->article_name,
                    'colour_name' => $first->colour_name,
                    'bucket' => $includeBucket ? $first->bucket : null,
                    'sizes' => $sizes,
                    'total' => array_sum($sizes),
                ];
            })
            ->values();
    }

    public function getSnapshotMatrixTotalQuantityProperty(): int
    {
        return (int) $this->snapshotMatrixRows->sum('total');
    }

    public function getSnapshotMatrixTotalRowsProperty(): int
    {
        return $this->snapshotMatrixRows->count();
    }
}
