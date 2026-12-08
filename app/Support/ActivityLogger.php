<?php

namespace App\Support;

use App\DTOs\Activity\ActivityContext;
use App\Models\ActivityLog;
use App\Models\Deal;
use App\Models\Item;
use Closure;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /**
     * The reason/source stamped onto entries written inside withContext().
     */
    private static ?ActivityContext $context = null;

    /**
     * Run a change with a reason attached: every entry logged inside — by
     * Actions and by the model observers alike — records the reason, the
     * source person and the channel. Contexts nest; the previous one is
     * restored afterwards, even when the callback throws.
     *
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function withContext(?ActivityContext $context, Closure $callback): mixed
    {
        $previous = self::$context;
        self::$context = $context ?? $previous;

        try {
            return $callback();
        } finally {
            self::$context = $previous;
        }
    }

    public static function currentContext(): ?ActivityContext
    {
        return self::$context;
    }

    /**
     * Record an audit trail entry for a deal.
     *
     * @param  array<string, mixed>|null  $details
     */
    public static function log(int $dealId, string $action, ?array $details = null): void
    {
        self::write(['deal_id' => $dealId], $action, $details);
    }

    /**
     * Record an audit trail entry that belongs to a sponsor, not a deal.
     *
     * @param  array<string, mixed>|null  $details
     */
    public static function logSponsor(int $sponsorId, string $action, ?array $details = null): void
    {
        self::write(['sponsor_id' => $sponsorId], $action, $details);
    }

    /**
     * @param  array{deal_id?: int, sponsor_id?: int}  $subject
     * @param  array<string, mixed>|null  $details
     */
    private static function write(array $subject, string $action, ?array $details): void
    {
        ActivityLog::create($subject + [
            'user_id' => auth()->id(),
            'action' => $action,
            'details' => $details,
            'reason' => self::$context?->reason,
            'source_person' => self::$context?->sourcePerson,
            'channel' => self::$context?->channel,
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
