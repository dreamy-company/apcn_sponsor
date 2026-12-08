<?php

namespace App\Livewire\Catalog;

use App\Actions\Catalog\CreatePackageAction;
use App\Actions\Catalog\UpdatePackageAction;
use App\DTOs\Catalog\PackageData;
use App\Models\Item;
use App\Models\Package;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;
use Illuminate\View\View;
use Livewire\Component;
use Mary\Traits\Toast;

class CatalogPackageForm extends Component
{
    use Toast;

    public ?Package $package = null;

    public string $name = '';

    public string $defaultPrice = '';

    /** Proposal price in USD (blank = no USD price). */
    public string $priceUsd = '';

    public ?int $quota = null;

    /** @var list<int> */
    public array $selectedItems = [];

    /** @var array<int, int|string|null> Item id => units included (blank = shared inclusion). */
    public array $itemQuantities = [];

    public function mount(?Package $package = null): void
    {
        abort_unless(auth()->user()->isJ4u(), 403);

        $this->package = $package;

        if ($package) {
            $package->load('items');

            $this->name = $package->name;
            $this->defaultPrice = $package->default_price;
            $this->priceUsd = $package->price_usd !== null ? (string) $package->price_usd : '';
            $this->quota = $package->quota;
            $this->selectedItems = array_values($package->items->pluck('id')->all());
            $this->itemQuantities = $package->items
                ->mapWithKeys(fn (Item $item): array => [$item->id => $item->getAttribute('pivot')->quantity])
                ->all();
        }
    }

    public function save(): void
    {
        $validated = $this->validate();

        $itemIds = array_values(collect($this->selectedItems)->map(fn (mixed $id): int => (int) $id)->all());

        $data = new PackageData(
            name: $validated['name'],
            defaultPrice: $validated['defaultPrice'],
            quota: $validated['quota'] !== null && $validated['quota'] !== '' ? (int) $validated['quota'] : null,
            itemIds: $itemIds,
            itemQuantities: collect($itemIds)->mapWithKeys(function (int $id): array {
                $raw = array_key_exists($id, $this->itemQuantities) ? $this->itemQuantities[$id] : 1;

                return [$id => $raw === null || $raw === '' ? null : (int) $raw];
            })->all(),
            priceUsd: $validated['priceUsd'] !== '' && $validated['priceUsd'] !== null ? (string) $validated['priceUsd'] : null,
        );

        $this->package
            ? app(UpdatePackageAction::class)->execute($this->package, $data)
            : app(CreatePackageAction::class)->execute($data);

        $this->success(
            $this->package ? __('Package updated.') : __('Package created.'),
            redirectTo: route('catalog.packages.index'),
        );
    }

    public function render(): View
    {
        return view('livewire.catalog.package-form', [
            'items' => Item::orderBy('name')->get(),
        ]);
    }

    /**
     * @return array<string, list<string|Exists>>
     */
    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'defaultPrice' => ['required', 'numeric', 'min:0'],
            'priceUsd' => ['nullable', 'numeric', 'min:0'],
            'quota' => ['nullable', 'integer', 'min:0'],
            'selectedItems' => ['array'],
            'selectedItems.*' => ['integer', Rule::exists('items', 'id')],
            'itemQuantities' => ['array'],
            'itemQuantities.*' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
