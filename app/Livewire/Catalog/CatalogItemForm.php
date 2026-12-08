<?php

namespace App\Livewire\Catalog;

use App\Actions\Catalog\CreateItemAction;
use App\Actions\Catalog\UpdateItemAction;
use App\DTOs\Catalog\ItemData;
use App\Enums\ItemSharing;
use App\Models\Item;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;
use Mary\Traits\Toast;

class CatalogItemForm extends Component
{
    use Toast;

    public ?Item $item = null;

    public string $name = '';

    public string $type = '';

    public string $sharing = '';

    public ?int $quota = null;

    public string $defaultPrice = '';

    /** Proposal add-on price in USD (blank = quoted per deal). */
    public string $priceUsd = '';

    public bool $requiresMaterial = false;

    public function mount(?Item $item = null): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);

        $this->item = $item;

        if ($item) {
            $this->name = $item->name;
            $this->type = $item->type ?? '';
            $this->sharing = $item->sharing instanceof ItemSharing ? $item->sharing->value : '';
            $this->quota = $item->quota;
            $this->defaultPrice = $item->default_price !== null ? (string) $item->default_price : '';
            $this->priceUsd = $item->price_usd !== null ? (string) $item->price_usd : '';
            $this->requiresMaterial = (bool) $item->requires_material;
        }
    }

    public function save(): void
    {
        $validated = $this->validate();

        $data = new ItemData(
            name: $validated['name'],
            type: $validated['type'] !== '' && $validated['type'] !== null ? $validated['type'] : null,
            sharing: $validated['sharing'] !== '' && $validated['sharing'] !== null
                ? ItemSharing::from($validated['sharing'])
                : null,
            quota: $validated['quota'] !== null && $validated['quota'] !== '' ? (int) $validated['quota'] : null,
            defaultPrice: $validated['defaultPrice'] !== '' && $validated['defaultPrice'] !== null ? (string) $validated['defaultPrice'] : null,
            requiresMaterial: $validated['requiresMaterial'],
            priceUsd: $validated['priceUsd'] !== '' && $validated['priceUsd'] !== null ? (string) $validated['priceUsd'] : null,
        );

        $this->item
            ? app(UpdateItemAction::class)->execute($this->item, $data)
            : app(CreateItemAction::class)->execute($data);

        $this->success(
            $this->item ? __('Item updated.') : __('Item created.'),
            redirectTo: route('catalog.items.index'),
        );
    }

    public function render(): View
    {
        return view('livewire.catalog.item-form', [
            'sharingOptions' => collect(ItemSharing::cases())
                ->map(fn (ItemSharing $case): array => ['id' => $case->value, 'name' => $case->label()])
                ->all(),
        ]);
    }

    /**
     * @return array<string, list<string>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:100'],
            'sharing' => ['nullable', Rule::enum(ItemSharing::class)],
            'quota' => ['nullable', 'integer', 'min:0'],
            'defaultPrice' => ['nullable', 'numeric', 'min:0'],
            'priceUsd' => ['nullable', 'numeric', 'min:0'],
            'requiresMaterial' => ['boolean'],
        ];
    }
}
