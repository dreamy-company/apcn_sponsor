<?php

namespace Tests\Feature;

use App\Enums\ItemSharing;
use App\Livewire\Catalog\CatalogPackageShow;
use App\Models\Item;
use App\Models\Package;
use App\Models\User;
use Database\Seeders\SponsorCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Locks the seeded catalog to the Sponsorship Visual & Technical Guideline
 * v2.1 (October 2026).
 */
class CatalogGuidelineTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(SponsorCatalogSeeder::class);
    }

    public function test_tier_quotas_match_the_guideline(): void
    {
        $this->assertSame(4, $this->package('Diamond')->quota);
        $this->assertSame(4, $this->package('Platinum')->quota);
        $this->assertSame(3, $this->package('White Gold')->quota);
        $this->assertSame(9, $this->package('Gold')->quota);
        $this->assertSame(7, $this->package('Silver')->quota);
        $this->assertSame(7, $this->package('Bronze')->quota);
        $this->assertSame(20, $this->package('Supporting')->quota);
    }

    public function test_item_quotas_match_the_guideline(): void
    {
        $this->assertSame(114, $this->item('Booth 3x3m')->quota);
        $this->assertSame(30, $this->item('T-Banner (per point)')->quota);
        $this->assertSame(5, $this->item('Coffee Break Sponsorship (per session)')->quota);
        $this->assertSame(4, $this->item('Homepage Banner (Flagship)')->quota);
        $this->assertSame(8, $this->item('Industry Symposium — Lunch Slot (Day 1 or Day 2)')->quota);
    }

    public function test_sharing_is_recorded(): void
    {
        $this->assertSame(ItemSharing::Sole, $this->item('Booth 3x3m')->sharing);
        $this->assertSame(ItemSharing::Rotating, $this->item('Homepage Banner (Flagship)')->sharing);
        $this->assertSame(ItemSharing::Co, $this->item('T-Banner (per point)')->sharing);
    }

    public function test_tier_units_match_the_guideline(): void
    {
        $diamond = $this->package('Diamond');

        $this->assertSame(8, $this->quantity($diamond, 'Booth 3x3m'));
        $this->assertSame(15, $this->quantity($diamond, 'Complimentary Registration (per pax)'));
        $this->assertSame(8, $diamond->boothUnits());
        $this->assertSame(72, $diamond->areaM2());
        $this->assertSame(15, $diamond->compRegistrations());

        $this->assertSame(6, $this->quantity($this->package('Platinum'), 'Booth 3x3m'));
        $this->assertSame(12, $this->quantity($this->package('Platinum'), 'Complimentary Registration (per pax)'));
        $this->assertSame(1, $this->quantity($this->package('Supporting'), 'Booth 3x3m'));
        $this->assertSame(2, $this->quantity($this->package('Supporting'), 'Complimentary Registration (per pax)'));
    }

    public function test_shared_inclusions_carry_no_quantity(): void
    {
        foreach (['Diamond', 'Platinum', 'White Gold', 'Gold', 'Silver', 'Bronze', 'Supporting'] as $tier) {
            $this->assertNull(
                $this->quantity($this->package($tier), 'T-Banner (per point)'),
                "{$tier} T-Banner should be a shared inclusion."
            );
        }
    }

    public function test_white_gold_gets_spotlight_not_industry_symposium(): void
    {
        $whiteGold = $this->package('White Gold');

        $this->assertSame(1, $this->quantity($whiteGold, 'Spotlight Session — Exhibition Gallery (20–30 min)'));
        $this->assertFalse(
            $this->hasItem($whiteGold, 'Industry Symposium — Lunch Slot (Day 1 or Day 2)')
        );
    }

    public function test_industry_symposium_is_only_in_diamond_and_platinum(): void
    {
        $symposium = 'Industry Symposium — Lunch Slot (Day 1 or Day 2)';

        $this->assertSame(1, $this->quantity($this->package('Diamond'), $symposium));
        $this->assertSame(1, $this->quantity($this->package('Platinum'), $symposium));

        foreach (['White Gold', 'Gold', 'Silver', 'Bronze', 'Supporting'] as $tier) {
            $this->assertFalse($this->hasItem($this->package($tier), $symposium), "{$tier} must not include Industry Symposium.");
        }
    }

    public function test_gold_gets_two_spotlight_sessions(): void
    {
        $this->assertSame(2, $this->quantity($this->package('Gold'), 'Spotlight Session — Exhibition Gallery (20–30 min)'));
    }

    public function test_satellite_and_slide_logo_are_not_part_of_any_tier(): void
    {
        foreach (Package::with('items')->get() as $package) {
            $this->assertFalse(
                $this->hasItem($package, 'Satellite Symposium (20–30 min)'),
                "{$package->name} must not include Satellite Symposium."
            );
            $this->assertFalse(
                $this->hasItem($package, 'Opening & Closing Slide Logo'),
                "{$package->name} must not include the opening/closing slide logo."
            );
        }
    }

    public function test_seeder_is_idempotent(): void
    {
        $itemCount = Item::count();
        $packageCount = Package::count();

        $this->seed(SponsorCatalogSeeder::class);

        $this->assertSame($itemCount, Item::count());
        $this->assertSame($packageCount, Package::count());
        $this->assertSame(8, $this->quantity($this->package('Diamond'), 'Booth 3x3m'));
        $this->assertSame(4, Package::where('name', 'Diamond')->value('quota'));
    }

    public function test_package_show_page_renders_the_tier_facts(): void
    {
        $this->actingAs(User::factory()->j4u()->create());

        Livewire::test(CatalogPackageShow::class, ['package' => $this->package('Diamond')])
            ->assertOk()
            ->assertSee('Booth 3x3m')
            ->assertSee('72 m²');
    }

    private function package(string $name): Package
    {
        return Package::with('items')->where('name', $name)->firstOrFail();
    }

    private function item(string $name): Item
    {
        return Item::where('name', $name)->firstOrFail();
    }

    private function quantity(Package $package, string $itemName): ?int
    {
        $item = $this->item($itemName);

        return $package->items
            ->firstWhere('id', $item->id)
            ?->getAttribute('pivot')
            ->quantity;
    }

    private function hasItem(Package $package, string $itemName): bool
    {
        return $package->items->contains(fn (Item $item): bool => $item->name === $itemName);
    }
}
