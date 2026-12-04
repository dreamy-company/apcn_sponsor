<?php

namespace Tests\Feature;

use App\Enums\ItemSharing;
use App\Livewire\Catalog\CatalogPackageShow;
use App\Models\Deal;
use App\Models\Item;
use App\Models\Package;
use App\Models\User;
use Database\Seeders\SponsorCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Locks the seeded catalog to the doctor-approved Sponsorship Visual &
 * Technical Guideline (APCN2027_Sponsorship_Packages_V3022).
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

        $this->assertSame(5, $this->quantity($diamond, 'Booth 3x3m'));
        $this->assertSame(15, $this->quantity($diamond, 'Complimentary Registration (per pax)'));
        $this->assertSame(5, $diamond->boothUnits());
        $this->assertSame(45, $diamond->areaM2());
        $this->assertSame(15, $diamond->compRegistrations());

        $this->assertSame(4, $this->quantity($this->package('Platinum'), 'Booth 3x3m'));
        $this->assertSame(12, $this->quantity($this->package('Platinum'), 'Complimentary Registration (per pax)'));
        $this->assertSame(3, $this->quantity($this->package('White Gold'), 'Booth 3x3m'));
        $this->assertSame(10, $this->quantity($this->package('White Gold'), 'Complimentary Registration (per pax)'));
        $this->assertSame(2, $this->quantity($this->package('Gold'), 'Booth 3x3m'));
        $this->assertSame(8, $this->quantity($this->package('Gold'), 'Complimentary Registration (per pax)'));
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

    public function test_gold_gets_one_spotlight_session(): void
    {
        $this->assertSame(1, $this->quantity($this->package('Gold'), 'Spotlight Session — Exhibition Gallery (20–30 min)'));
    }

    public function test_coffee_break_zone_logo_is_only_in_white_gold_and_gold(): void
    {
        $logo = 'Coffee Break Zone Logo';

        $this->assertTrue($this->hasItem($this->package('White Gold'), $logo));
        $this->assertTrue($this->hasItem($this->package('Gold'), $logo));
        $this->assertNull($this->item($logo)->default_price, 'Tier-only inclusion, not sold as an add-on.');

        foreach (['Diamond', 'Platinum', 'Silver', 'Bronze', 'Supporting'] as $tier) {
            $this->assertFalse($this->hasItem($this->package($tier), $logo), "{$tier} must not include the coffee break zone logo.");
        }
    }

    public function test_package_prices_match_the_guideline(): void
    {
        $expected = [
            'Diamond' => 2_353_000_000, 'Platinum' => 1_810_000_000, 'White Gold' => 1_448_000_000,
            'Gold' => 1_086_000_000, 'Silver' => 724_000_000, 'Bronze' => 452_500_000, 'Supporting' => 235_300_000,
        ];

        foreach ($expected as $tier => $price) {
            $this->assertEquals($price, $this->package($tier)->default_price, "{$tier} price");
        }
    }

    public function test_items_outside_the_guideline_are_not_in_the_catalog(): void
    {
        foreach ([
            'Industry Symposium — Mangupura Hall (1,500 pax)',
            'Industry Symposium — Nusantara 1&2 / Jakarta AB (500 pax)',
            'Industry Symposium — Auditorium Hall 4 (500 pax)',
            'Industry Symposium — Local Sponsor (Special Rate, Non-Lunch)',
            'Satellite Symposium (20–30 min)',
            'Opening & Closing Slide Logo',
            'E-Pocket Program',
            'Email Banner (per blast)',
        ] as $name) {
            $this->assertFalse(Item::where('name', $name)->exists(), "{$name} must not be seeded.");
        }
    }

    public function test_reseeding_retires_unused_obsolete_items_but_keeps_ones_used_by_deals(): void
    {
        $unused = Item::factory()->create(['name' => 'Satellite Symposium (20–30 min)']);
        $used = Item::factory()->create(['name' => 'E-Pocket Program']);
        Deal::factory()->create()->items()->attach($used->id, ['is_addon' => true]);

        $this->seed(SponsorCatalogSeeder::class);

        $this->assertModelMissing($unused);
        $this->assertModelExists($used);
        $this->assertSame(1, $used->deals()->count());
    }

    public function test_gold_email_banner_is_a_shared_inclusion(): void
    {
        $this->assertNull($this->quantity($this->package('Gold'), 'Email Banner — Whole Event'));
        $this->assertSame(4, $this->item('Email Banner — Whole Event')->quota);
    }

    public function test_seeder_is_idempotent(): void
    {
        $itemCount = Item::count();
        $packageCount = Package::count();

        $this->seed(SponsorCatalogSeeder::class);

        $this->assertSame($itemCount, Item::count());
        $this->assertSame($packageCount, Package::count());
        $this->assertSame(5, $this->quantity($this->package('Diamond'), 'Booth 3x3m'));
        $this->assertSame(4, Package::where('name', 'Diamond')->value('quota'));
    }

    public function test_package_show_page_renders_the_tier_facts(): void
    {
        $this->actingAs(User::factory()->j4u()->create());

        Livewire::test(CatalogPackageShow::class, ['package' => $this->package('Diamond')])
            ->assertOk()
            ->assertSee('Booth 3x3m')
            ->assertSee('45 m²');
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
