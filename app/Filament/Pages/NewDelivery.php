<?php

namespace App\Filament\Pages;

use App\Models\Vehicle;
use App\Services\DeliveryService;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Validation\ValidationException;

class NewDelivery extends Page
{
    protected string $view = 'filament.pages.new-delivery';
    protected static bool $shouldRegisterNavigation = false;
    protected static ?string $title = 'New Delivery';
    protected static ?string $slug = 'delivery/create';

    public string $deliveryDate = '';
    public string $search = '';
    public string $driverName = '';
    public ?string $vehicleId = null;
    public string $notes = '';
    public array $selectedItems = [];

    public function mount(): void
    {
        $this->deliveryDate = now()->toDateString();
    }

    public function getSearchResultsProperty()
    {
        // Wait for an Article No search; do not dump the entire release-stock list.
        if (trim($this->search) === '') {
            return collect();
        }

        return app(DeliveryService::class)->searchAvailable($this->search, 2000, true);
    }

    public function getSelectedGroupsProperty(): array
    {
        $groups = [];
        foreach ($this->selectedItems as $key => $line) {
            $groupKey = $line['group_key'];
            if (! isset($groups[$groupKey])) {
                $groups[$groupKey] = [
                    'po_number' => $line['po_number'],
                    'customer_name' => $line['customer_name'],
                    'article_no' => $line['article_no'],
                    'article_name' => $line['article_name'],
                    'colour_name' => $line['colour_name'],
                    'sizes' => [],
                ];
            }
            $groups[$groupKey]['sizes'][(int) $line['size']] = $line + ['key' => $key];
        }
        ksort($groups);
        return $groups;
    }

    public function addArticle(string $articleNo, int $customerId, ?int $customerAddressId = null): void
    {
        $articleNo = trim($articleNo);
        if ($articleNo === '') {
            return;
        }

        // Add every positive Release Inspection size for this exact Article No.
        $rows = app(DeliveryService::class)
            ->searchAvailable($articleNo, 2000, true)
            ->filter(fn ($row) =>
                strcasecmp((string) $row->article_no, $articleNo) === 0
                && (int) $row->customer_id === $customerId
                && (($row->customer_address_id ? (int) $row->customer_address_id : null) === $customerAddressId)
            )
            ->values();

        if ($rows->isEmpty()) {
            Notification::make()->title('Stok Release tidak tersedia')->warning()->send();
            return;
        }

        // One Delivery may contain multiple Ship To addresses, but only one Customer.
        $existingCustomerIds = collect($this->selectedItems)->pluck('customer_id')->filter()->unique();
        if ($existingCustomerIds->isNotEmpty() && $existingCustomerIds->first() != $customerId) {
            Notification::make()
                ->title('Customer berbeda')
                ->body('Satu dokumen Delivery hanya dapat memuat satu Customer. Alamat Ship To boleh berbeda.')
                ->warning()
                ->send();
            return;
        }

        $added = 0;
        foreach ($rows as $row) {
            if ((int) $row->available_qty <= 0) {
                continue;
            }

            $key = $row->purchase_order_detail_id . '_' . $row->item_id;
            if (isset($this->selectedItems[$key])) {
                continue;
            }

            $groupKey = implode('|', [$row->purchase_order_id, $row->article_no, $row->colour_name]);
            $this->selectedItems[$key] = [
                'purchase_order_detail_id' => (int) $row->purchase_order_detail_id,
                'item_id' => (int) $row->item_id,
                'size' => (int) $row->size,
                'available_qty' => (int) $row->available_qty,
                'quantity' => 0,
                'hpp' => (float) $row->hpp,
                'ppn_percentage' => (float) $row->ppn_percentage,
                'inc_ppn' => (float) $row->inc_ppn,
                'po_number' => $row->po_number,
                'customer_id' => (int) $row->customer_id,
                'customer_address_id' => $row->customer_address_id ? (int) $row->customer_address_id : null,
                'customer_name' => $row->customer_name,
                'article_no' => $row->article_no,
                'article_name' => $row->article_name,
                'colour_name' => $row->colour_name,
                'group_key' => $groupKey,
            ];
            $added++;
        }

        Notification::make()
            ->title($added > 0 ? 'Article berhasil ditambahkan' : 'Article sudah ada di dokumen')
            ->body($added > 0 ? "{$articleNo}: {$added} size/PO rows ditambahkan. Isi Delivery Qty pada matrix di bawah." : 'Tidak ada baris stok baru untuk ditambahkan.')
            ->success()
            ->send();
    }

    public function removeStock(string $key): void
    {
        unset($this->selectedItems[$key]);
    }

    public function getTotalQuantityProperty(): int
    {
        return (int) collect($this->selectedItems)->sum(fn ($line) => max(0, (int) ($line['quantity'] ?? 0)));
    }

    public function getTotalHppProperty(): float
    {
        return (float) collect($this->selectedItems)->sum(fn ($line) => max(0, (int) ($line['quantity'] ?? 0)) * (float) ($line['hpp'] ?? 0));
    }

    public function getTotalIncPpnProperty(): float
    {
        return (float) collect($this->selectedItems)->sum(fn ($line) => max(0, (int) ($line['quantity'] ?? 0)) * (float) ($line['inc_ppn'] ?? 0));
    }

    public function getTotalPpnProperty(): float
    {
        return $this->totalIncPpn - $this->totalHpp;
    }

    public function getVehiclesProperty()
    {
        return Vehicle::query()->where('is_active', true)->orderBy('plate_number')->get();
    }

    public function saveDraft()
    {
        try {
            foreach ($this->selectedItems as $key => $line) {
                $qty = (int) ($line['quantity'] ?? 0);
                if ($qty < 0 || $qty > (int) $line['available_qty']) {
                    throw ValidationException::withMessages([
                        "selectedItems.{$key}.quantity" => "Qty Delivery size {$line['size']} harus antara 0 dan {$line['available_qty']}.",
                    ]);
                }
            }

            $document = app(DeliveryService::class)->createDraft([
                'delivery_date' => $this->deliveryDate,
                'vehicle_id' => $this->vehicleId,
                'driver_name' => $this->driverName,
                'notes' => $this->notes,
            ], $this->selectedItems);

            Notification::make()->title('Delivery Draft berhasil disimpan')->body($document->delivery_number)->success()->send();
            return redirect()->to(DeliveryList::getUrl());
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (\Throwable $exception) {
            report($exception);
            Notification::make()->title('Gagal menyimpan Delivery')->body($exception->getMessage())->danger()->send();
        }
    }
}
