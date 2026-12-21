<?php

namespace App\Filament\Pages;

use App\Models\DeliveryNote;
use Filament\Pages\Page;
use Illuminate\Database\Eloquent\Builder;
use Livewire\WithPagination;

class DeliveryNoteList extends Page
{
    use WithPagination;
    protected string $view = 'filament.pages.delivery-note-list';
    protected static ?string $navigationLabel = 'Delivery Note';
    protected static ?string $title = 'Delivery Note';
    protected static string|\UnitEnum|null $navigationGroup = 'Delivery';
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';
    protected static ?int $navigationSort = 2;
    protected static ?string $slug = 'delivery-note';

    public string $search = '';
    public string $statusFilter = '';

    public function getRowsProperty()
    {
        return DeliveryNote::query()->with(['delivery', 'customer', 'details'])
            ->when($this->statusFilter !== '', fn (Builder $q) => $q->where('status', $this->statusFilter))
            ->when(trim($this->search) !== '', function (Builder $q) {
                $term = '%' . addcslashes(trim($this->search), '%_\\') . '%';
                $q->where(fn (Builder $w) => $w->where('note_number', 'like', $term)
                    ->orWhereHas('delivery', fn (Builder $d) => $d->where('delivery_number', 'like', $term))
                    ->orWhereHas('customer', fn (Builder $c) => $c->where('customer_name', 'like', $term)));
            })->latest('note_date')->latest('id')->paginate(15);
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatusFilter(): void { $this->resetPage(); }
}
