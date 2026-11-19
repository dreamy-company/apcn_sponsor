<?php

namespace App\Support;

use App\Models\ActivityLog;
use App\Models\Deal;
use App\Models\Item;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /**
     * Record an audit trail entry for a deal.
     *
     * @param  array<string, array{old: mixed, new: mixed}>|null  $details
     */
    public static function log(int $dealId, string $action, ?array $details = null): void
    {
        ActivityLog::create([
            'deal_id' => $dealId,
            'user_id' => auth()->id(),
            'action' => $action,
            'details' => $details,
        ]);
    }

    /**
     * Snapshot of a deal's item lines as readable labels, for before/after
     * logging of item changes (e.g. "Booth 3x3m × 5", "Email Banner (add-on)").
     *
     * @return list<string>
     */
    public static function dealItemLabels(Deal $deal): array
    {
        return array_values($deal->items()->orderBy('name')->get()
            ->map(function (Item $item): string {
                $pivot = $item->getAttribute('pivot');
                $quantity = $pivot->quantity;
                $label = $item->name;

                if ($quantity === null) {
                    $label .= ' (shared)';
                } elseif ((int) $quantity > 1) {
                    $label .= ' × '.$quantity;
                }

                return $pivot->is_addon ? $label.' (add-on)' : $label;
            })
            ->all());
    }

    /**
     * Log a change of a deal's item lines when the set actually changed.
     *
     * @param  list<string>  $before
     */
    public static function logItemChanges(Deal $deal, array $before): void
    {
        $after = self::dealItemLabels($deal);

        if ($before !== $after) {
            self::log($deal->id, 'deal.items_updated', ['items' => ['old' => $before, 'new' => $after]]);
        }
    }

    /**
     * Normalize a model attribute for storage (enums -> scalar values).
     */
    public static function scalarize(mixed $value): mixed
    {
        return $value instanceof \BackedEnum ? $value->value : $value;
    }

    /**
     * Build a field => ['old' => ..., 'new' => ...] map from a model's dirty attributes.
     *
     * @param  Model  $model
     * @return array<string, array{old: mixed, new: mixed}>
     */
    public static function changes($model): array
    {
        $changes = [];

        foreach ($model->getDirty() as $field => $newValue) {
            $changes[$field] = [
                'old' => self::scalarize($model->getOriginal($field)),
                'new' => self::scalarize($newValue),
            ];
        }

        return $changes;
    }
}
