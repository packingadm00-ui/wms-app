<?php

namespace App\Filament\Pages;

use App\Services\ReinspectionService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReinspectionBatch extends Page
{
    protected string $view = 'filament.pages.reinspection-batch';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Form Pengajuan Re-Inspection';
    protected static ?string $slug = 'repair-stock/reinspection-batch';

    public string $activeType = 'bongkar';
    public string $selectedArticleKey = '';
    public array $selectedGroups = [
        'bongkar' => [],
        'b_grade' => [],
        'inspect_100' => [],
    ];
    public array $requestQty = [];
    public string $requestNotes = '';

    public function getSizesProperty(): array
    {
        return range(28, 47);
    }

    public function getRepairGroupsProperty()
    {
        $types = [
            'bongkar' => 'inspd.bongkar_qty',
            'b_grade' => 'inspd.b_grade_qty',
            'inspect_100' => 'inspd.inspect_100_qty',
        ];

        $groups = [];
        foreach ($types as $type => $column) {
            $pending = DB::table('reinspection_details as rd')
                ->join('reinspection_documents as doc', 'doc.id', '=', 'rd.reinspection_document_id')
                ->where('rd.repair_type', $type)
                ->where('doc.status', 'Draft')
                ->groupBy('rd.allocation_detail_id')
                ->select('rd.allocation_detail_id')
                ->selectRaw('SUM(rd.requested_qty) as pending_qty');

            $completedPass = DB::table('reinspection_details as rd')
                ->join('reinspection_documents as doc', 'doc.id', '=', 'rd.reinspection_document_id')
                ->where('rd.repair_type', $type)
                ->where('doc.status', 'Completed')
                ->groupBy('rd.allocation_detail_id')
                ->select('rd.allocation_detail_id')
                ->selectRaw('SUM(COALESCE(rd.pass_qty, 0)) as pass_qty');

            $records = DB::table('stock_ledger_entries as ledger')
                ->join('allocation_details as ad', 'ad.id', '=', 'ledger.allocation_detail_id')
                ->join('purchase_order_details as pod', 'pod.id', '=', 'ad.purchase_order_detail_id')
                ->join('purchase_orders as po', 'po.id', '=', 'pod.purchase_order_id')
                ->join('items as i', 'i.id', '=', 'ledger.item_id')
                ->join('inspection_details as inspd', 'inspd.allocation_detail_id', '=', 'ad.id')
                ->join('inspection_documents as inspdoc', function ($join) {
                    $join->on('inspdoc.id', '=', 'inspd.inspection_document_id')
                        ->where('inspdoc.status', '=', 'Completed');
                })
                ->leftJoin('articles as a', 'a.id', '=', 'i.article_id')
                ->leftJoin('article_names as an', 'an.id', '=', 'a.article_name_id')
                ->leftJoin('article_colours as ac', 'ac.id', '=', 'i.article_colour_id')
                ->leftJoinSub($pending, 'pending', fn ($join) => $join->on('pending.allocation_detail_id', '=', 'ad.id'))
                ->leftJoinSub($completedPass, 'completed_pass', fn ($join) => $join->on('completed_pass.allocation_detail_id', '=', 'ad.id'))
                ->where('ledger.bucket', 'repair')
                ->whereRaw($column . ' > 0')
                ->select([
                    'ad.id as allocation_detail_id',
                    'po.id as purchase_order_id',
                    'po.po_number',
                    'po.order_month',
                    'po.order_year',
                    'a.id as article_id',
                    'a.article_no',
                    'an.article_name',
                    'ac.id as colour_id',
                    'ac.colour_name',
                    'i.id as item_id',
                    'i.size',
                ])
                ->selectRaw('GREATEST(0, MAX(' . $column . ') - COALESCE(completed_pass.pass_qty, 0)) as repair_qty')
                ->selectRaw('COALESCE(pending.pending_qty, 0) as pending_qty')
                ->groupBy(
                    'ad.id', 'po.id', 'po.po_number', 'po.order_month', 'po.order_year',
                    'a.id', 'a.article_no', 'an.article_name', 'ac.id', 'ac.colour_name',
                    'i.id', 'i.size', 'pending.pending_qty', 'completed_pass.pass_qty', 'inspd.id'
                )
                ->havingRaw('SUM(ledger.quantity) > 0')
                ->orderBy('po.po_number')
                ->orderBy('a.article_no')
                ->orderBy('ac.colour_name')
                ->orderBy('i.size')
                ->get();

            foreach ($records as $record) {
                $available = max(0, (int) $record->repair_qty - (int) $record->pending_qty);
                if ($available <= 0) {
                    continue;
                }

                $identity = implode('|', [
                    $type,
                    $record->purchase_order_id,
                    $record->order_month ?? '',
                    $record->order_year ?? '',
                    $record->article_id,
                    $record->colour_id,
                ]);
                $key = sha1($identity);

                if (! isset($groups[$key])) {
                    $month = trim((string) $record->order_month);
                    if (is_numeric($month) && (int) $month >= 1 && (int) $month <= 12) {
                        $month = date('M', mktime(0, 0, 0, (int) $month, 1));
                    } elseif ($month !== '') {
                        try {
                            $month = \Carbon\Carbon::parse($month . ' 2000')->format('M');
                        } catch (\Throwable $exception) {
                            $month = substr($month, 0, 3);
                        }
                    }

                    $groups[$key] = (object) [
                        'key' => $key,
                        'repair_type' => $type,
                        'repair_type_label' => [
                            'bongkar' => 'BONGKAR',
                            'b_grade' => 'B-GRADE',
                            'inspect_100' => 'INSPECT 100%',
                        ][$type],
                        'po_number' => $record->po_number,
                        'month_order' => strtoupper($month) . ' ' . $record->order_year,
                        'article_name' => $record->article_name,
                        'article_no' => $record->article_no,
                        'colour_name' => $record->colour_name,
                        'sizes' => array_fill_keys($this->sizes, 0),
                        'sources' => array_fill_keys($this->sizes, []),
                        'total' => 0,
                    ];
                }

                $size = (int) $record->size;
                if (! array_key_exists($size, $groups[$key]->sizes)) {
                    continue;
                }

                $groups[$key]->sizes[$size] += $available;
                $groups[$key]->total += $available;
                $groups[$key]->sources[$size][] = [
                    'allocation_detail_id' => (int) $record->allocation_detail_id,
                    'available_qty' => $available,
                ];
            }
        }

        return collect(array_values($groups))
            ->sortBy(fn ($group) => $group->po_number . '|' . $group->article_no . '|' . $group->repair_type)
            ->values();
    }

    public function getActiveGroupsProperty()
    {
        return $this->repairGroups
            ->where('repair_type', $this->activeType)
            ->values();
    }

    public function getArticleOptionsProperty(): array
    {
        return $this->activeGroups
            ->mapWithKeys(fn ($group) => [
                $group->key => trim(
                    ($group->article_no ?: 'NO ART') . ' — ' .
                    ($group->article_name ?: '-') . ' | ' .
                    $group->po_number . ' | ' .
                    ($group->colour_name ?: '-') . ' | ' .
                    $group->month_order
                ),
            ])
            ->all();
    }

    public function switchType(string $type): void
    {
        if (! in_array($type, ['bongkar', 'b_grade', 'inspect_100'], true)) {
            return;
        }

        $this->activeType = $type;

        // Reset pilihan artikel dari tab sebelumnya.
        $this->selectedArticleKey = '';
    }

    public function addSelectedArticle(): void
    {
        $key = trim((string) $this->selectedArticleKey);

        if ($key === '') {
            Notification::make()
                ->title('Pilih Article No terlebih dahulu.')
                ->warning()
                ->send();

            return;
        }

        $group = $this->repairGroups
            ->where('repair_type', $this->activeType)
            ->firstWhere('key', $key);

        if (! $group) {
            Notification::make()
                ->title('Artikel tidak ditemukan pada jenis repair ini.')
                ->body('Silakan pilih ulang artikel dari dropdown.')
                ->danger()
                ->send();

            $this->selectedArticleKey = '';

            return;
        }

        if (! in_array($key, $this->selectedGroups[$this->activeType] ?? [], true)) {
            $this->selectedGroups[$this->activeType][] = $key;
        } else {
            Notification::make()
                ->title('Artikel tersebut sudah ditambahkan.')
                ->warning()
                ->send();
        }

        $this->selectedArticleKey = '';
    }
    public function removeSelectedArticle(string $type, string $key): void
    {
        if (! in_array($type, ['bongkar', 'b_grade', 'inspect_100'], true)) {
            return;
        }

        $this->selectedGroups[$type] = array_values(array_filter(
            $this->selectedGroups[$type] ?? [],
            fn ($selectedKey) => $selectedKey !== $key
        ));
        unset($this->requestQty[$key]);
    }

    public function getActiveSelectedGroupsProperty()
    {
        $selectedKeys = $this->selectedGroups[$this->activeType] ?? [];

        return $this->activeGroups
            ->filter(fn ($group) => in_array($group->key, $selectedKeys, true))
            ->values();
    }

    public function getTotalRequestedProperty(): int
    {
        $total = 0;
        foreach ($this->requestQty as $sizes) {
            $total += (int) collect($sizes)->sum();
        }

        return $total;
    }

    public function submit(): void
    {
        $payload = [];

        foreach (['bongkar', 'b_grade', 'inspect_100'] as $type) {
            $selectedKeys = $this->selectedGroups[$type] ?? [];
            $groups = $this->repairGroups->where('repair_type', $type);

            foreach ($groups->whereIn('key', $selectedKeys) as $group) {
                foreach ($this->sizes as $size) {
                    $rawQty = $this->requestQty[$group->key][$size] ?? 0;
                    $qty = filter_var($rawQty, FILTER_VALIDATE_INT);
                    $available = (int) $group->sizes[$size];

                    if ($qty === false || $qty < 0 || $qty > $available) {
                        throw ValidationException::withMessages([
                            'requestQty' => "Qty {$group->repair_type_label} size {$size} tidak valid atau melebihi Available ({$available}).",
                        ]);
                    }

                    $remaining = (int) $qty;
                    if ($remaining <= 0) {
                        continue;
                    }

                    foreach ($group->sources[$size] as $source) {
                        $take = min($remaining, $source['available_qty']);
                        if ($take > 0) {
                            $payload[] = [
                                'allocation_detail_id' => $source['allocation_detail_id'],
                                'requested_qty' => $take,
                                'repair_type' => $type,
                            ];
                            $remaining -= $take;
                        }

                        if ($remaining === 0) {
                            break;
                        }
                    }
                }
            }
        }

        if (! $payload) {
            Notification::make()->title('Tambahkan artikel dan isi quantity minimal satu ukuran.')->warning()->send();
            return;
        }

        $document = app(ReinspectionService::class)->submitBatch(
            $payload,
            $this->requestNotes ?: null,
            auth()->id()
        );

        Notification::make()
            ->title('Draft pengajuan berhasil disimpan')
            ->body($document->reinspection_no . ' — ' . \Carbon\Carbon::parse($document->request_date)->format('d/m/Y'))
            ->success()
            ->send();

        $this->redirect(ReinspectionResult::getUrl(['record' => $document->id]));
    }

    public function backToRepairStock(): void
    {
        $this->redirect(RepairStock::getUrl());
    }
}
