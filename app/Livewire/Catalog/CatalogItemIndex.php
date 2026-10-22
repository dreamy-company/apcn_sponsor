<?php

namespace App\Livewire\Catalog;

use App\Models\Item;
use App\Services\QuotaService;
use Illuminate\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;
use Mary\Traits\Toast;

class CatalogItemIndex extends Component
{
    use Toast;

    /**
     * daisyUI badge colour per item type (free-form string in the database).
     *
     * @var array<string, string>
     */
    private const TYPE_TONES = [
        'booth' => 'badge-primary',
        'symposium' => 'badge-info',
        'naming' => 'badge-warning',
        'branding' => 'badge-secondary',
        'digital' => 'badge-success',
        'facility' => 'badge-ghost',
        'registration' => 'badge-ghost',
    ];

    #[Url]
    public string $search = '';

    public function mount(): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);
    }

    public function delete(int $itemId): void
    {
        $this->authorizeJ4u();

        $item = Item::findOrFail($itemId);

        if ($item->deals()->exists()) {
            $this->error(__('This item is part of one or more deals and cannot be deleted.'));

            return;
        }

        $item->delete();

        $this->success(__('Item deleted.'));
    }

    public function render(): View
    {
        return view('livewire.catalog.item-index', [
            'items' => Item::query()
                ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
                ->orderBy('name')
                ->get(),
            'takenUnits' => app(QuotaService::class)->itemTakenUnitsByItem(),
            'typeTones' => self::TYPE_TONES,
        ]);
    }

    protected function authorizeJ4u(): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);
    }
}
