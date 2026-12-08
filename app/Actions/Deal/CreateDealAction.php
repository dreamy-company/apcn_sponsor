<?php

namespace App\Actions\Deal;

use App\DTOs\Activity\ActivityContext;
use App\DTOs\Deal\DealData;
use App\Enums\DealStatus;
use App\Models\Deal;
use App\Models\Sponsor;
use App\Support\ActivityLogger;
use App\Support\DealSnapshot;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateDealAction
{
    /**
     * Create a sponsor + draft deal with its items and payment terms atomically.
     */
    public function execute(DealData $data, ?ActivityContext $context = null): Deal
    {
        return ActivityLogger::withContext($context, fn (): Deal => DB::transaction(function () use ($data): Deal {
            // A sponsor is the company entity: reuse an existing one by name so a
            // company's deals aggregate under a single sponsor. PIC is refreshed
            // to the latest details entered.
            $sponsor = Sponsor::forCompanyName($data->companyName);
            $sponsor->fill([
                'pic_name' => $data->picName,
                'pic_contact' => $data->picContact,
            ]);
            $sponsorChanges = $sponsor->exists ? ActivityLogger::changes($sponsor) : [];
            $sponsor->save();

            // The number is derived from the auto-increment id, which the
            // database hands out atomically — so two concurrent creates can never
            // collide. Insert with a unique placeholder, then set the real number;
            // events are muted for these two writes so the ledger records a
            // single clean "deal.created" with the final number.
            $deal = Deal::withoutEvents(function () use ($data, $sponsor): Deal {
                $deal = Deal::create([
                    'deal_number' => 'PENDING-'.Str::uuid(),
                    'doctor_id' => $data->doctorId,
                    'sponsor_id' => $sponsor->id,
                    'package_id' => $data->packageId,
                    'final_price' => $data->finalPrice,
                    'currency' => $data->currency,
                    'status' => DealStatus::Draft,
                ]);

                $deal->update(['deal_number' => $this->dealNumberFor($deal)]);

                return $deal;
            });

            ActivityLogger::log($deal->id, 'deal.created', $deal->getAttributes());

            // An existing sponsor's PIC refreshed from this deal's form.
            if ($sponsorChanges !== []) {
                ActivityLogger::log($deal->id, 'sponsor.updated', $sponsorChanges);
            }

            $this->syncItems($deal, $data->items);
            DealSnapshot::capture($deal);
            ActivityLogger::logItemChanges($deal, []);

            foreach ($data->paymentTerms as $term) {
                $deal->paymentTerms()->create(Arr::only($term, ['description', 'due_date', 'amount']));
            }

            return $deal;
        }));
    }

    /**
     * @param  array<int, array{item_id: int, is_addon: bool, custom_price: string|null, quantity?: int|null}>  $items
     */
    protected function syncItems(Deal $deal, array $items): void
    {
        $pivot = $this->toPivot($items);

        if ($pivot !== []) {
            $deal->items()->attach($pivot);
        }
    }

    /**
     * @param  array<int, array{item_id: int, is_addon: bool, custom_price: string|null, quantity?: int|null}>  $items
     * @return array<int, array{is_addon: bool, custom_price: string|null, quantity: int|null}>
     */
    protected function toPivot(array $items): array
    {
        return collect($items)->mapWithKeys(fn (array $item): array => [
            $item['item_id'] => [
                'is_addon' => $item['is_addon'],
                'custom_price' => $item['custom_price'] !== '' && $item['custom_price'] !== null
                    ? $item['custom_price']
                    : null,
                'quantity' => array_key_exists('quantity', $item) ? $item['quantity'] : 1,
            ],
        ])->all();
    }

    /**
     * J4U-<year>-NNNN, where NNNN is the deal id (same numbering as before,
     * minus the max(id)+1 race).
     */
    protected function dealNumberFor(Deal $deal): string
    {
        return 'J4U-'.now()->format('Y').'-'.str_pad((string) $deal->id, 4, '0', STR_PAD_LEFT);
    }
}
