<?php

namespace App\Filament\Pages;

use App\Models\ReinspectionDocument;
use App\Services\ReinspectionService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReinspectionResult extends Page
{
    protected string $view = 'filament.pages.reinspection-result';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'Hasil Re-Inspection';
    protected static ?string $slug = 'repair-stock/reinspection-result/{record}';

    public int $recordId;
    public array $nonPassQty = [];

    public function mount(int|string $record): void
    {
        $this->recordId = (int) $record;
        abort_unless($this->document, 404);

        foreach ($this->resultGroups as $group) {
            foreach ($this->sizes as $size) {
                // For Draft documents the default NON-PASS is zero.
                // For completed documents, restore the saved result.
                $this->nonPassQty[$group->key][$size] = ($this->document->status === 'Draft') ? '' : $group->non_pass[$size];
            }
        }
    }

    public function getSizesProperty(): array
    {
        return range(28, 47);
    }

    public function getDocumentProperty(): ?ReinspectionDocument
    {
        return ReinspectionDocument::query()->find($this->recordId ?? 0);
    }

    public function getResultGroupsProperty()
    {
        $rows = DB::table('reinspection_details as rd')
            ->join('allocation_details as ad', 'ad.id', '=', 'rd.allocation_detail_id')
            ->join('purchase_order_details as pod', 'pod.id', '=', 'ad.purchase_order_detail_id')
            ->join('purchase_orders as po', 'po.id', '=', 'pod.purchase_order_id')
            ->join('items as i', 'i.id', '=', 'ad.item_id')
            ->leftJoin('articles as a', 'a.id', '=', 'i.article_id')
            ->leftJoin('article_names as an', 'an.id', '=', 'a.article_name_id')
            ->leftJoin('article_colours as ac', 'ac.id', '=', 'i.article_colour_id')
            ->where('rd.reinspection_document_id', $this->recordId)
            ->select([
                'rd.id as detail_id', 'rd.allocation_detail_id', 'rd.requested_qty', 'rd.pass_qty', 'rd.repair_type',
                'po.id as purchase_order_id', 'po.po_number', 'po.order_month', 'po.order_year',
                'a.id as article_id', 'a.article_no', 'an.article_name',
                'ac.id as colour_id', 'ac.colour_name', 'i.size',
            ])
            ->orderBy('po.po_number')->orderBy('a.article_no')->orderBy('ac.colour_name')->orderBy('i.size')->orderBy('rd.id')
            ->get();

        $groups = [];
        $typeLabels = ['bongkar' => 'BONGKAR', 'b_grade' => 'B-GRADE', 'inspect_100' => 'INSPECT 100%'];

        foreach ($rows as $row) {
            $month = trim((string) $row->order_month);
            if (is_numeric($month) && (int) $month >= 1 && (int) $month <= 12) {
                $month = date('M', mktime(0, 0, 0, (int) $month, 1));
            } elseif ($month !== '') {
                try {
                    $month = \Carbon\Carbon::parse($month . ' 2000')->format('M');
                } catch (\Throwable $e) {
                    $month = substr($month, 0, 3);
                }
            }

            $key = sha1(implode('|', [
                $row->repair_type, $row->purchase_order_id, $row->order_month ?? '', $row->order_year ?? '',
                $row->article_id ?? '', $row->colour_id ?? '',
            ]));

            if (! isset($groups[$key])) {
                $groups[$key] = (object) [
                    'key' => $key,
                    'repair_type' => $row->repair_type,
                    'repair_type_label' => $typeLabels[$row->repair_type] ?? strtoupper($row->repair_type),
                    'po_number' => $row->po_number,
                    'month_order' => strtoupper($month) . ' ' . $row->order_year,
                    'article_name' => $row->article_name,
                    'article_no' => $row->article_no,
                    'colour_name' => $row->colour_name,
                    'requested' => array_fill_keys($this->sizes, 0),
                    'pass' => array_fill_keys($this->sizes, 0),
                    'non_pass' => array_fill_keys($this->sizes, 0),
                    'sources' => array_fill_keys($this->sizes, []),
                ];
            }

            $size = (int) $row->size;
            if (! array_key_exists($size, $groups[$key]->requested)) {
                continue;
            }

            $requested = (int) $row->requested_qty;
            $pass = $row->pass_qty === null ? $requested : (int) $row->pass_qty;
            $nonPass = $requested - $pass;

            $groups[$key]->requested[$size] += $requested;
            $groups[$key]->pass[$size] += $pass;
            $groups[$key]->non_pass[$size] += $nonPass;
            $groups[$key]->sources[$size][] = [
                'detail_id' => (int) $row->detail_id,
                'requested_qty' => $requested,
            ];
        }

        return collect(array_values($groups));
    }

    public function getTotalRequestedProperty(): int
    {
        return (int) $this->resultGroups->sum(fn ($group) => array_sum($group->requested));
    }

    public function getTotalNonPassProperty(): int
    {
        $total = 0;
        foreach ($this->resultGroups as $group) {
            foreach ($this->sizes as $size) {
                $total += (int) ($this->nonPassQty[$group->key][$size] ?? 0);
            }
        }
        return $total;
    }

    public function getAllResultsEnteredProperty(): bool
    {
        foreach ($this->resultGroups as $group) {
            foreach ($this->sizes as $size) {
                if ((int) $group->requested[$size] <= 0) {
                    continue;
                }

                $value = $this->nonPassQty[$group->key][$size] ?? '';
                if ($value === '' || $value === null) {
                    return false;
                }
            }
        }

        return true;
    }

    public function complete(): void
    {
        $document = $this->document;
        abort_unless($document, 404);

        if ($document->status !== 'Draft') {
            Notification::make()->title('Dokumen ini sudah diselesaikan.')->warning()->send();
            return;
        }

        $nonPassByDetail = [];
        foreach ($this->resultGroups as $group) {
            foreach ($this->sizes as $size) {
                $requested = (int) $group->requested[$size];

                // Ukuran yang tidak diajukan tidak perlu divalidasi.
                if ($requested <= 0) {
                    continue;
                }

                $raw = $this->nonPassQty[$group->key][$size] ?? '';
                $qty = filter_var($raw, FILTER_VALIDATE_INT);

                if ($requested > 0 && ($raw === '' || $raw === null)) {
                    throw ValidationException::withMessages([
                        'nonPassQty' => "Isi NON-PASS untuk {$group->article_no} size {$size}. Masukkan 0 jika seluruhnya PASS.",
                    ]);
                }

                if ($qty === false || $qty < 0 || $qty > $requested) {
                    throw ValidationException::withMessages([
                        'nonPassQty' => "NON-PASS {$group->article_no} size {$size} harus antara 0 dan {$requested}.",
                    ]);
                }

                $remaining = (int) $qty;
                foreach ($group->sources[$size] as $source) {
                    $take = min($remaining, (int) $source['requested_qty']);
                    $nonPassByDetail[$source['detail_id']] = $take;
                    $remaining -= $take;
                }

                if ($remaining > 0) {
                    throw ValidationException::withMessages(['nonPassQty' => 'Pembagian quantity NON-PASS tidak valid.']);
                }
            }
        }

        try {
            app(ReinspectionService::class)->completeBatch(
                $this->recordId,
                $nonPassByDetail,
                auth()->id()
            );
        } catch (\Throwable $e) {
            report($e);

            Notification::make()
                ->title('Gagal menyelesaikan Re-Inspection')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        Notification::make()
            ->title('Re-Inspection berhasil diselesaikan')
            ->body($document->reinspection_no . ' — PASS telah dipindahkan ke Release Inspection.')
            ->success()
            ->send();

        $this->redirect(static::getUrl(['record' => $this->recordId]));
    }

    
    public function cancel(): void
    {
        $document = $this->document;
        abort_unless($document, 404);

        if (! in_array($document->status, ['Draft', 'Completed'], true)) {
            Notification::make()
                ->title('Dokumen tidak dapat dibatalkan')
                ->warning()
                ->send();

            return;
        }

        try {
            $cancelled = app(ReinspectionService::class)->cancel(
                $this->recordId,
                auth()->id()
            );
        } catch (\Throwable $e) {
            report($e);

            Notification::make()
                ->title('Gagal membatalkan Re-Inspection')
                ->body($e->getMessage())
                ->danger()
                ->persistent()
                ->send();

            return;
        }

        $this->nonPassQty = [];

        Notification::make()
            ->title('Re-Inspection berhasil dibatalkan')
            ->body($cancelled->reinspection_no . ' — Status: Cancelled.')
            ->success()
            ->send();

        $this->redirect(static::getUrl(['record' => $this->recordId]));
    }

    
    public function backToRepairStock(): void
    {
        $this->redirect(RepairStock::getUrl());
    }
}
