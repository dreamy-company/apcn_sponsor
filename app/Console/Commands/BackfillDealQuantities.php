<?php

namespace App\Console\Commands;

use App\Models\Deal;
use App\Models\Package;
use Illuminate\Console\Command;

class BackfillDealQuantities extends Command
{
    protected $signature = 'catalog:backfill-quantities {--force : Apply the changes instead of a dry run}';

    protected $description = 'Copy tier item quantities onto existing package deals';

    public function handle(): int
    {
        $changed = 0;

        Deal::query()
            ->whereNotNull('package_id')
            ->with('items')
            ->chunkById(100, function ($deals) use (&$changed): void {
                foreach ($deals as $deal) {
                    $package = Package::with('items')->find($deal->package_id);

                    if ($package === null) {
                        continue;
                    }

                    $quantities = $package->items
                        ->mapWithKeys(fn ($item): array => [
                            $item->id => $item->getAttribute('pivot')->quantity,
                        ])
                        ->all();

                    foreach ($deal->items as $item) {
                        $pivot = $item->getAttribute('pivot');

                        if ($pivot->is_addon || ! array_key_exists($item->id, $quantities)) {
                            continue;
                        }

                        $quantity = $quantities[$item->id];

                        if ($pivot->quantity === $quantity) {
                            continue;
                        }

                        $changed++;

                        if ($this->option('force')) {
                            $deal->items()->updateExistingPivot($item->id, ['quantity' => $quantity]);
                        }
                    }
                }
            });

        $verb = $this->option('force') ? 'Updated' : 'Would update';

        $this->info("{$verb} {$changed} deal item(s).");

        if (! $this->option('force') && $changed > 0) {
            $this->line('Run again with --force to apply.');
        }

        return self::SUCCESS;
    }
}
