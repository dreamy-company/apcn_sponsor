<?php

namespace Database\Seeders;

use App\Enums\ItemSharing;
use App\Models\Item;
use App\Models\Package;
use Illuminate\Database\Seeder;

/**
 * Seeds the APCN 2027 sponsorship catalog from the "Sponsorship Visual &
 * Technical Guideline v2.1, October 2026" (companion to the Sponsorship
 * Prospectus). Idempotent: re-running updates rows in place and re-syncs the
 * tier composition, so it can be used to sync a live database.
 *
 * Prices are unchanged from the 15 Sept costing sheet (the guideline does not
 * publish prices and defers to the Prospectus for them).
 *
 * `packages.quota` = max sponsors in the tier.
 * `package_item.quantity` = units of the deliverable included in the tier
 *   (booths, registrations, sessions). NULL = shared inclusion that consumes
 *   no sellable inventory (e.g. the T-Banner shared within a tier).
 *
 * Deliberate deviations from the guideline, because its own numbers would block
 * legitimate finalizations (needs confirmation against the Prospectus):
 *   - Charging Station = 7 units (guideline add-on table: 6) so all 7 Silver
 *     sponsors can include it.
 *   - Welcome Reception = 4 slots (guideline: 1) so all 4 Platinum sponsors can
 *     include it.
 *   - Delegate Bag = 4 slots (guideline calls it "sole") so all 4 Diamond
 *     sponsors can include it.
 *   - T-Banner is attached as a shared inclusion, so the 30 points are not
 *     consumed by every tier sponsor.
 */
class SponsorCatalogSeeder extends Seeder
{
    public function run(): void
    {
        foreach ($this->items() as $item) {
            Item::updateOrCreate(['name' => $item['name']], $item);
        }

        $catalog = Item::query()
            ->whereIn('name', array_column($this->items(), 'name'))
            ->get()
            ->keyBy('name');

        foreach ($this->packages() as $name => $data) {
            $package = Package::updateOrCreate(
                ['name' => $name],
                ['default_price' => $data['price'], 'quota' => $data['quota']],
            );

            $package->items()->sync(
                collect($data['items'])
                    ->mapWithKeys(fn (?int $quantity, string $itemName): array => [
                        $catalog[$itemName]->id => ['quantity' => $quantity],
                    ])
                    ->all()
            );
        }
    }

    /**
     * @return list<array{name: string, type: string, sharing: ItemSharing|null, quota: int|null, default_price: int|null, requires_material: bool}>
     */
    protected function items(): array
    {
        return [
            // --- Exhibition & registration -----------------------------------
            ['name' => 'Booth 3x3m', 'type' => 'booth', 'sharing' => ItemSharing::Sole, 'quota' => 114, 'default_price' => 108_600_000, 'requires_material' => true],
            ['name' => 'Complimentary Registration (per pax)', 'type' => 'registration', 'sharing' => null, 'quota' => null, 'default_price' => 7_240_000, 'requires_material' => false],

            // --- Scientific program ------------------------------------------
            ['name' => 'Industry Symposium — Lunch Slot (Day 1 or Day 2)', 'type' => 'symposium', 'sharing' => ItemSharing::Sole, 'quota' => 8, 'default_price' => null, 'requires_material' => true],
            ['name' => 'Industry Symposium — Mangupura Hall (1,500 pax)', 'type' => 'symposium', 'sharing' => ItemSharing::Sole, 'quota' => 3, 'default_price' => 995_500_000, 'requires_material' => true],
            ['name' => 'Industry Symposium — Nusantara 1&2 / Jakarta AB (500 pax)', 'type' => 'symposium', 'sharing' => ItemSharing::Sole, 'quota' => 6, 'default_price' => 895_950_000, 'requires_material' => true],
            ['name' => 'Industry Symposium — Auditorium Hall 4 (500 pax)', 'type' => 'symposium', 'sharing' => ItemSharing::Sole, 'quota' => 3, 'default_price' => 895_950_000, 'requires_material' => true],
            ['name' => 'Satellite Symposium (20–30 min)', 'type' => 'symposium', 'sharing' => ItemSharing::Sole, 'quota' => 12, 'default_price' => 543_000_000, 'requires_material' => true],
            ['name' => 'Spotlight Session — Exhibition Gallery (20–30 min)', 'type' => 'symposium', 'sharing' => ItemSharing::Sole, 'quota' => null, 'default_price' => 271_500_000, 'requires_material' => true],
            ['name' => 'Interventional Workshop (Full Day, per room)', 'type' => 'symposium', 'sharing' => ItemSharing::Co, 'quota' => 3, 'default_price' => 1_086_000_000, 'requires_material' => true],
            ['name' => 'Pre-Congress Sponsorship (per full day / room)', 'type' => 'symposium', 'sharing' => ItemSharing::Sole, 'quota' => 4, 'default_price' => 905_000_000, 'requires_material' => true],
            // Domestic-sponsor rate: a fixed IDR price, explicitly not converted from USD.
            ['name' => 'Industry Symposium — Local Sponsor (Special Rate, Non-Lunch)', 'type' => 'symposium', 'sharing' => ItemSharing::Sole, 'quota' => null, 'default_price' => 200_000_000, 'requires_material' => true],

            // --- Naming rights & hospitality ---------------------------------
            ['name' => 'Gala Dinner Naming Rights', 'type' => 'naming', 'sharing' => ItemSharing::Co, 'quota' => 3, 'default_price' => 1_176_500_000, 'requires_material' => true],
            ['name' => 'Faculty Dinner Naming Rights (By Invitation)', 'type' => 'naming', 'sharing' => ItemSharing::Sole, 'quota' => 1, 'default_price' => 362_000_000, 'requires_material' => true],
            ['name' => 'Welcome Reception Sponsor', 'type' => 'naming', 'sharing' => ItemSharing::Co, 'quota' => 4, 'default_price' => 271_500_000, 'requires_material' => true],
            ['name' => 'Coffee Break Sponsorship (per session)', 'type' => 'naming', 'sharing' => ItemSharing::Sole, 'quota' => 5, 'default_price' => 271_500_000, 'requires_material' => true],
            ['name' => 'Travel Grant Naming Sponsorship (per 3 pax)', 'type' => 'naming', 'sharing' => ItemSharing::Co, 'quota' => null, 'default_price' => 72_400_000, 'requires_material' => false],
            ['name' => 'Meeting Room — Private Networking Room (per room)', 'type' => 'facility', 'sharing' => ItemSharing::Sole, 'quota' => 4, 'default_price' => 271_500_000, 'requires_material' => false],
            ['name' => 'Faculty Lounge / VIP Room Branding', 'type' => 'branding', 'sharing' => ItemSharing::Co, 'quota' => 4, 'default_price' => 497_750_000, 'requires_material' => true],
            ['name' => 'Doctor Lounge Branding', 'type' => 'branding', 'sharing' => ItemSharing::Co, 'quota' => 3, 'default_price' => 271_500_000, 'requires_material' => true],

            // --- Physical branding -------------------------------------------
            ['name' => 'Delegate Bag Sponsorship', 'type' => 'branding', 'sharing' => ItemSharing::Sole, 'quota' => 4, 'default_price' => 271_500_000, 'requires_material' => true],
            ['name' => 'Event Mascot Branding', 'type' => 'branding', 'sharing' => ItemSharing::Co, 'quota' => 3, 'default_price' => 362_000_000, 'requires_material' => true],
            ['name' => 'Photobooth Branding', 'type' => 'branding', 'sharing' => ItemSharing::Co, 'quota' => null, 'default_price' => 90_500_000, 'requires_material' => true],
            ['name' => 'Logo on Welcome Gate', 'type' => 'branding', 'sharing' => ItemSharing::Co, 'quota' => null, 'default_price' => 90_500_000, 'requires_material' => true],
            ['name' => 'Branding Shuttle Bus (per unit)', 'type' => 'branding', 'sharing' => ItemSharing::Sole, 'quota' => 12, 'default_price' => 90_500_000, 'requires_material' => true],
            ['name' => 'Charging Station Branding (per unit / 3 days)', 'type' => 'branding', 'sharing' => ItemSharing::Sole, 'quota' => 7, 'default_price' => 271_500_000, 'requires_material' => true],
            ['name' => 'Floor Stickers (per point)', 'type' => 'branding', 'sharing' => ItemSharing::Co, 'quota' => 15, 'default_price' => 90_500_000, 'requires_material' => true],
            ['name' => 'T-Banner (per point)', 'type' => 'branding', 'sharing' => ItemSharing::Co, 'quota' => 30, 'default_price' => 108_600_000, 'requires_material' => true],
            ['name' => 'Hanging Banner (per flag, 2-sided)', 'type' => 'branding', 'sharing' => ItemSharing::Co, 'quota' => null, 'default_price' => 90_500_000, 'requires_material' => true],
            ['name' => 'LED Screen Lower Branding (2m × 9m)', 'type' => 'branding', 'sharing' => ItemSharing::Co, 'quota' => 9, 'default_price' => 181_000_000, 'requires_material' => true],
            ['name' => 'LED Screen Pillar (shared / rotating)', 'type' => 'branding', 'sharing' => ItemSharing::Co, 'quota' => null, 'default_price' => 181_000_000, 'requires_material' => true],
            ['name' => 'Opening & Closing Slide Logo', 'type' => 'branding', 'sharing' => ItemSharing::Co, 'quota' => null, 'default_price' => 90_500_000, 'requires_material' => true],
            ['name' => 'Logo on E-Poster Touch Screen (per TV unit)', 'type' => 'branding', 'sharing' => ItemSharing::Sole, 'quota' => 10, 'default_price' => 325_800_000, 'requires_material' => true],
            ['name' => 'E-Pocket Program', 'type' => 'branding', 'sharing' => ItemSharing::Co, 'quota' => null, 'default_price' => 271_500_000, 'requires_material' => true],

            // --- Digital -------------------------------------------------------
            ['name' => 'Homepage Banner (Flagship)', 'type' => 'digital', 'sharing' => ItemSharing::Rotating, 'quota' => 4, 'default_price' => 452_500_000, 'requires_material' => true],
            ['name' => 'Registration Page + QR Self-Registration System + Registration Counter', 'type' => 'digital', 'sharing' => ItemSharing::Shared, 'quota' => 4, 'default_price' => 538_475_000, 'requires_material' => true],
            ['name' => 'Scientific Landing Page Website', 'type' => 'digital', 'sharing' => ItemSharing::Co, 'quota' => null, 'default_price' => 181_000_000, 'requires_material' => true],
            ['name' => 'WiFi Special Display', 'type' => 'digital', 'sharing' => ItemSharing::Shared, 'quota' => 4, 'default_price' => 325_800_000, 'requires_material' => true],
            ['name' => 'Mobile App Banner (Full)', 'type' => 'digital', 'sharing' => ItemSharing::Rotating, 'quota' => 4, 'default_price' => 271_500_000, 'requires_material' => true],
            ['name' => 'Mobile App Sponsorship (Logo)', 'type' => 'digital', 'sharing' => ItemSharing::Rotating, 'quota' => 7, 'default_price' => 271_500_000, 'requires_material' => true],
            ['name' => 'Push Notification (App, per notification)', 'type' => 'digital', 'sharing' => ItemSharing::Sole, 'quota' => null, 'default_price' => 135_750_000, 'requires_material' => true],
            ['name' => 'Email Banner (per blast)', 'type' => 'digital', 'sharing' => ItemSharing::Co, 'quota' => null, 'default_price' => 72_400_000, 'requires_material' => true],
            ['name' => 'Email Banner — Whole Event', 'type' => 'digital', 'sharing' => ItemSharing::Co, 'quota' => 4, 'default_price' => 362_000_000, 'requires_material' => true],
            ['name' => 'Social Media Sponsor Package', 'type' => 'digital', 'sharing' => ItemSharing::Co, 'quota' => null, 'default_price' => 325_800_000, 'requires_material' => true],
        ];
    }

    /**
     * The seven tiers per the October 2026 guideline. `quota` is Max Sponsors;
     * item values are the units included in the tier (NULL = shared).
     *
     * @return array<string, array{price: int, quota: int, items: array<string, int|null>}>
     */
    protected function packages(): array
    {
        $booth = 'Booth 3x3m';
        $reg = 'Complimentary Registration (per pax)';
        $tbanner = 'T-Banner (per point)';
        $symposium = 'Industry Symposium — Lunch Slot (Day 1 or Day 2)';

        return [
            'Diamond' => ['price' => 2_353_000_000, 'quota' => 4, 'items' => [
                $booth => 8,
                $reg => 15,
                $symposium => 1,
                'Delegate Bag Sponsorship' => 1,
                'WiFi Special Display' => 1,
                'Homepage Banner (Flagship)' => 1,
                'Registration Page + QR Self-Registration System + Registration Counter' => 1,
                'Photobooth Branding' => 1,
                'Coffee Break Sponsorship (per session)' => 1,
                'Logo on Welcome Gate' => 1,
                $tbanner => null,
            ]],
            'Platinum' => ['price' => 1_810_000_000, 'quota' => 4, 'items' => [
                $booth => 6,
                $reg => 12,
                $symposium => 1,
                'Meeting Room — Private Networking Room (per room)' => 1,
                'Welcome Reception Sponsor' => 1,
                'Faculty Lounge / VIP Room Branding' => 1,
                'Mobile App Banner (Full)' => 1,
                $tbanner => null,
            ]],
            'White Gold' => ['price' => 1_448_000_000, 'quota' => 3, 'items' => [
                $booth => 4,
                $reg => 10,
                'Spotlight Session — Exhibition Gallery (20–30 min)' => 1,
                'Doctor Lounge Branding' => 1,
                'Event Mascot Branding' => 1,
                'Push Notification (App, per notification)' => 1,
                'Scientific Landing Page Website' => 1,
                'Logo on Welcome Gate' => 1,
                $tbanner => null,
            ]],
            'Gold' => ['price' => 1_086_000_000, 'quota' => 9, 'items' => [
                $booth => 2,
                $reg => 7,
                'Spotlight Session — Exhibition Gallery (20–30 min)' => 2,
                'Email Banner — Whole Event' => 1,
                'LED Screen Lower Branding (2m × 9m)' => 1,
                $tbanner => null,
            ]],
            'Silver' => ['price' => 724_000_000, 'quota' => 7, 'items' => [
                $booth => 2,
                $reg => 5,
                'Charging Station Branding (per unit / 3 days)' => 1,
                'Mobile App Sponsorship (Logo)' => 1,
                $tbanner => null,
            ]],
            'Bronze' => ['price' => 452_500_000, 'quota' => 7, 'items' => [
                $booth => 2,
                $reg => 4,
                'Branding Shuttle Bus (per unit)' => 1,
                'Hanging Banner (per flag, 2-sided)' => 1,
                $tbanner => null,
            ]],
            'Supporting' => ['price' => 235_300_000, 'quota' => 20, 'items' => [
                $booth => 1,
                $reg => 2,
                'Hanging Banner (per flag, 2-sided)' => 1,
                'Photobooth Branding' => 1,
                $tbanner => null,
            ]],
        ];
    }
}
