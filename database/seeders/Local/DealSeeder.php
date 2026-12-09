<?php

namespace Database\Seeders\Local;

use App\Actions\Deal\CreateDealAction;
use App\Actions\Deal\FinalizeDealAction;
use App\DTOs\Activity\ActivityContext;
use App\DTOs\Deal\DealData;
use App\Enums\Currency;
use App\Enums\NoteChannel;
use App\Models\Deal;
use App\Models\Item;
use App\Models\Package;
use App\Models\Sponsor;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * deals + deal_items (+ their payment_terms), created through the same
 * actions as the deal form, so deal numbers, quotas, the material checklist
 * (material_deadlines) and the activity ledger come out exactly as in real use.
 *
 * Mix: every tier, a custom-only deal, add-ons with custom prices and
 * quantities, drafts and finalized deals, past (overdue) and future terms.
 * Skipped when the local doctors already have deals.
 */
class DealSeeder extends Seeder
{
    /**
     * months: due date offset from today (negative = already due).
     *
     * currency defaults to IDR. USD deals use the proposal's USD prices (never converted).
     *
     * @return list<array{doctor: string, sponsor: string, package: string|null, currency?: string, addons: list<array{item: string, quantity: int, price: int|null}>, final_price: int, finalize: bool, terms: list<array{description: string, months: int, amount: int}>}>
     */
    public static function deals(): array
    {
        return [
            [
                'doctor' => 'local-doctor-budi', 'sponsor' => 'PT Pharma Sejahtera', 'package' => 'Diamond',
                'addons' => [['item' => 'Gala Dinner Naming Rights', 'quantity' => 1, 'price' => 1_176_500_000]],
                'final_price' => 3_529_500_000, 'finalize' => true,
                'terms' => [
                    ['description' => 'Termin 1 (DP 50%)', 'months' => -2, 'amount' => 1_764_750_000],
                    ['description' => 'Termin 2 (Pelunasan 50%)', 'months' => 4, 'amount' => 1_764_750_000],
                ],
            ],
            [
                'doctor' => 'local-doctor-sari', 'sponsor' => 'PT Medika Nusantara', 'package' => 'Platinum',
                'addons' => [], 'final_price' => 1_750_000_000, 'finalize' => true,
                'terms' => [
                    ['description' => 'Termin 1 (30%)', 'months' => -3, 'amount' => 525_000_000],
                    ['description' => 'Termin 2 (30%)', 'months' => -1, 'amount' => 525_000_000],
                    ['description' => 'Termin 3 (40%)', 'months' => 3, 'amount' => 700_000_000],
                ],
            ],
            [
                'doctor' => 'local-doctor-budi', 'sponsor' => 'PT Kalbe Sehat Abadi', 'package' => 'Gold',
                'addons' => [['item' => 'Branding Shuttle Bus (per unit)', 'quantity' => 2, 'price' => 160_000_000]],
                'final_price' => 1_200_000_000, 'finalize' => true,
                'terms' => [
                    ['description' => 'Pembayaran penuh', 'months' => -1, 'amount' => 1_200_000_000],
                ],
            ],
            [
                'doctor' => 'local-doctor-hendra', 'sponsor' => 'PT Neuro Care', 'package' => 'White Gold',
                'addons' => [], 'final_price' => 1_448_000_000, 'finalize' => true,
                'terms' => [
                    ['description' => 'Termin 1 (50%)', 'months' => -1, 'amount' => 724_000_000],
                    ['description' => 'Termin 2 (50%)', 'months' => 5, 'amount' => 724_000_000],
                ],
            ],
            [
                'doctor' => 'local-doctor-maya', 'sponsor' => 'PT Biofarma Indah', 'package' => 'Silver',
                'addons' => [['item' => 'Floor Stickers (per point)', 'quantity' => 3, 'price' => null]],
                'final_price' => 724_000_000, 'finalize' => true,
                'terms' => [
                    ['description' => 'Termin 1 (DP)', 'months' => 1, 'amount' => 362_000_000],
                    ['description' => 'Termin 2 (Pelunasan)', 'months' => 6, 'amount' => 362_000_000],
                ],
            ],
            [
                // Custom-only (no package), finalized.
                'doctor' => 'local-doctor-sari', 'sponsor' => 'PT Cardio Devices Indonesia', 'package' => null,
                'addons' => [
                    ['item' => 'Interventional Workshop (Full Day, per room)', 'quantity' => 1, 'price' => 1_000_000_000],
                    ['item' => 'Booth 3x3m', 'quantity' => 2, 'price' => null],
                    ['item' => 'Complimentary Registration (per pax)', 'quantity' => 6, 'price' => null],
                ],
                'final_price' => 1_250_000_000, 'finalize' => true,
                'terms' => [
                    ['description' => 'Termin 1', 'months' => 2, 'amount' => 625_000_000],
                    ['description' => 'Termin 2', 'months' => 7, 'amount' => 625_000_000],
                ],
            ],
            [
                // Drafts: still editable in the wizard.
                'doctor' => 'local-doctor-hendra', 'sponsor' => 'PT Global Diagnostik', 'package' => 'Bronze',
                'addons' => [], 'final_price' => 452_500_000, 'finalize' => false,
                'terms' => [
                    ['description' => 'Pembayaran penuh', 'months' => 2, 'amount' => 452_500_000],
                ],
            ],
            [
                'doctor' => 'local-doctor-maya', 'sponsor' => 'PT Pharma Sejahtera', 'package' => 'Gold',
                'addons' => [['item' => 'Social Media Sponsor Package', 'quantity' => 1, 'price' => 300_000_000]],
                'final_price' => 1_350_000_000, 'finalize' => false,
                'terms' => [],
            ],
            [
                // USD deals — prices as printed in the proposal (Platinum USD 100,000).
                'doctor' => 'local-doctor-sari', 'sponsor' => 'Global Renal Pharma Ltd', 'package' => 'Platinum', 'currency' => 'USD',
                'addons' => [], 'final_price' => 100_000, 'finalize' => true,
                'terms' => [
                    ['description' => 'Term 1 (50%)', 'months' => -1, 'amount' => 50_000],
                    ['description' => 'Term 2 (50%)', 'months' => 4, 'amount' => 50_000],
                ],
            ],
            [
                // USD custom-only draft: Exhibition Booth Only USD 6,000/unit, Exhibitor Spotlight USD 15,000.
                'doctor' => 'local-doctor-hendra', 'sponsor' => 'Asia Dialysis Devices Pte Ltd', 'package' => null, 'currency' => 'USD',
                'addons' => [
                    ['item' => 'Booth 3x3m', 'quantity' => 2, 'price' => 12_000],
                    ['item' => 'Spotlight Session — Exhibition Gallery (20–30 min)', 'quantity' => 1, 'price' => 15_000],
                ],
                'final_price' => 27_000, 'finalize' => false,
                'terms' => [
                    ['description' => 'Full payment', 'months' => 2, 'amount' => 27_000],
                ],
            ],
            [
                'doctor' => 'local-doctor-budi', 'sponsor' => 'PT Neuro Care', 'package' => null,
                'addons' => [['item' => 'Push Notification (App, per notification)', 'quantity' => 4, 'price' => 120_000_000]],
                'final_price' => 480_000_000, 'finalize' => false,
                'terms' => [
                    ['description' => 'Termin 1', 'months' => 1, 'amount' => 240_000_000],
                    ['description' => 'Termin 2', 'months' => 3, 'amount' => 240_000_000],
                ],
            ],
        ];
    }

    public function run(CreateDealAction $create, FinalizeDealAction $finalize): void
    {
        $doctors = User::doctors()
            ->whereIn('public_token', array_column(LocalUserSeeder::DOCTORS, 'public_token'))
            ->pluck('id', 'public_token');

        if ($doctors->isEmpty()) {
            $this->command->warn('DealSeeder: run LocalUserSeeder first.');

            return;
        }

        if (Deal::whereIn('doctor_id', $doctors->values())->exists()) {
            $this->command->info('DealSeeder: local deals already exist, skipped.');

            return;
        }

        foreach (self::deals() as $plan) {
            $sponsor = Sponsor::forCompanyName($plan['sponsor']);
            $package = $plan['package'] !== null
                ? Package::with('items')->where('name', $plan['package'])->firstOrFail()
                : null;

            $deal = $create->execute(new DealData(
                doctorId: (int) $doctors[$plan['doctor']],
                companyName: $plan['sponsor'],
                picName: $sponsor->pic_name ?? 'PIC',
                picContact: $sponsor->pic_contact ?? '-',
                packageId: $package?->id,
                finalPrice: (string) $plan['final_price'],
                items: [...$this->packageItems($package), ...$this->addonItems($plan['addons'])],
                paymentTerms: array_map(fn (array $term): array => [
                    'description' => $term['description'],
                    'due_date' => now()->addMonths($term['months'])->toDateString(),
                    'amount' => (string) $term['amount'],
                ], $plan['terms']),
                currency: Currency::from($plan['currency'] ?? 'IDR'),
            ));

            if ($plan['finalize']) {
                $finalize->execute($deal, new ActivityContext(
                    'Sponsor confirmed the proposal.',
                    null,
                    NoteChannel::WhatsApp,
                ));
            }
        }
    }

    /**
     * The tier's items with the units it includes (NULL = shared inclusion).
     *
     * @return list<array{item_id: int, is_addon: bool, custom_price: string|null, quantity: int|null}>
     */
    private function packageItems(?Package $package): array
    {
        if ($package === null) {
            return [];
        }

        $items = [];

        foreach ($package->items as $item) {
            // Pivot columns are not cast; NULL means a shared inclusion.
            $quantity = $item->getAttribute('pivot')->quantity;

            $items[] = [
                'item_id' => $item->id,
                'is_addon' => false,
                'custom_price' => null,
                'quantity' => $quantity === null ? null : (int) $quantity,
            ];
        }

        return $items;
    }

    /**
     * @param  list<array{item: string, quantity: int, price: int|null}>  $addons
     * @return list<array{item_id: int, is_addon: bool, custom_price: string|null, quantity: int|null}>
     */
    private function addonItems(array $addons): array
    {
        return array_map(fn (array $addon): array => [
            'item_id' => Item::where('name', $addon['item'])->valueOrFail('id'),
            'is_addon' => true,
            'custom_price' => $addon['price'] !== null ? (string) $addon['price'] : null,
            'quantity' => $addon['quantity'],
        ], $addons);
    }
}
