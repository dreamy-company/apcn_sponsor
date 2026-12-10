<?php

namespace App\Listeners;

use App\Enums\MaterialStatus;
use App\Events\DealFinalized;
use App\Models\Deal;
use App\Models\MaterialDeadline;

class GenerateMaterialDeadlines
{
    public function handle(DealFinalized $event): void
    {
        $this->generate($event->deal);
    }

    /**
     * Generate the material checklist for a finalized deal: one
     * MaterialDeadline per deal item that requires material. Idempotent, so it
     * also adds the items gained by editing a finalized deal.
     */
    public function generate(Deal $deal): void
    {
        $deal->load('items');

        foreach ($deal->items as $item) {
            if (! ($item->pivot->requires_material ?? $item->requires_material)) {
                continue;
            }

            $exists = $deal->materialDeadlines()->where('item_id', $item->id)->exists();

            if ($exists) {
                continue;
            }

            $quantity = (int) ($item->pivot->quantity ?? 0);
            $name = $item->pivot->item_name ?? $item->name;

            MaterialDeadline::create([
                'deal_id' => $deal->id,
                'item_id' => $item->id,
                'material_name' => $quantity > 1 ? "{$name} × {$quantity}" : $name,
                'due_date' => null,
                'status' => MaterialStatus::Pending,
            ]);
        }
    }
}
