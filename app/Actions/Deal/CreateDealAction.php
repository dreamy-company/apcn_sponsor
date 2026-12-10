<?php

namespace App\Actions\Deal;

use App\DTOs\Activity\ActivityContext;
use App\DTOs\Deal\DealData;
use App\Enums\DealStatus;
use App\Models\Deal;
use App\Models\Sponsor;
use App\Support\ActivityLogger;
use App\Support\DealNumber;
use App\Support\DealSnapshot;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

class CreateDealAction
{
    public function __construct(private readonly SyncDealDoctorsAction $syncDoctors) {}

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

            // APCN-YYYY-MM-NNN from the monthly counter, reserved under a row
            // lock inside this transaction — concurrent creates never collide.
            $deal = Deal::withoutEvents(function () use ($data, $sponsor): Deal {
                return Deal::create([
                    'deal_number' => DealNumber::next(),
                    'doctor_id' => $data->doctorId,
                    'sponsor_id' => $sponsor->id,
                    'package_id' => $data->packageId,
                    'final_price' => $data->finalPrice,
                    'currency' => $data->currency,
                    'status' => DealStatus::Draft,
                ]);
            });

            ActivityLogger::log($deal->id, 'deal.created', $deal->getAttributes());

            // The lead alone is already in deal.created.
            if ($data->coDoctorIds !== []) {
                $this->syncDoctors->execute($deal, $data->coDoctorIds, $deal->doctorNameList());
            }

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
}
