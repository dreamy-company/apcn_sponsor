<?php

namespace Tests\Feature;

use App\Actions\Deal\CreateDealAction;
use App\DTOs\Deal\DealData;
use App\Livewire\DealForm;
use App\Models\Deal;
use App\Models\Item;
use App\Models\Sponsor;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Phase 3: normalized sponsor identity (Q4), database-level integrity
 * (restrictive FKs, unique pairs), and server-side wizard item checks (S4).
 */
class SponsorIdentityAndIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->j4u()->create());
    }

    // ---- Q4: sponsor identity ------------------------------------------------

    /**
     * @return array<string, array{string, string}>
     */
    public static function equivalentNames(): array
    {
        return [
            'dot and case' => ['PT. Kalbe Farma', 'pt kalbe farma'],
            'extra spaces' => ['  PT   Kalbe Farma ', 'pt kalbe farma'],
            'comma and dash' => ['PT Kalbe-Farma, Tbk', 'pt kalbe farma tbk'],
        ];
    }

    #[DataProvider('equivalentNames')]
    public function test_company_names_are_normalized(string $typed, string $normalized): void
    {
        $this->assertSame($normalized, Sponsor::normalizeName($typed));
    }

    public function test_a_variant_spelling_reuses_the_existing_sponsor_and_keeps_its_name(): void
    {
        $existing = Sponsor::factory()->create(['company_name' => 'PT Kalbe Farma']);

        $deal = app(CreateDealAction::class)->execute($this->dealData('pt. KALBE  farma'));

        $this->assertSame($existing->id, $deal->sponsor_id);
        $this->assertSame(1, Sponsor::count());
        $this->assertSame('PT Kalbe Farma', $existing->fresh()->company_name);
    }

    public function test_the_database_rejects_a_duplicate_normalized_name(): void
    {
        Sponsor::factory()->create(['company_name' => 'PT Kalbe Farma']);

        $this->expectException(QueryException::class);

        Sponsor::factory()->create(['company_name' => 'PT. KALBE FARMA']);
    }

    public function test_wizard_recognizes_an_existing_sponsor_and_prefills_an_empty_pic(): void
    {
        Sponsor::factory()->create(['company_name' => 'PT Kalbe Farma', 'pic_name' => 'Sari', 'pic_contact' => '0812']);

        Livewire::test(DealForm::class)
            ->assertSee('PT Kalbe Farma') // offered as a suggestion
            ->set('companyName', 'pt kalbe farma')
            ->assertSet('matchedSponsor', 'PT Kalbe Farma')
            ->assertSet('picName', 'Sari')
            ->assertSet('picContact', '0812');
    }

    public function test_wizard_does_not_overwrite_a_typed_pic(): void
    {
        Sponsor::factory()->create(['company_name' => 'PT Kalbe Farma', 'pic_name' => 'Sari', 'pic_contact' => '0812']);

        Livewire::test(DealForm::class)
            ->set('picName', 'Budi')
            ->set('companyName', 'PT Kalbe Farma')
            ->assertSet('picName', 'Budi')
            ->assertSet('picContact', '0812');
    }

    public function test_wizard_shows_no_match_for_a_new_company(): void
    {
        Livewire::test(DealForm::class)
            ->set('companyName', 'PT Baru Sekali')
            ->assertSet('matchedSponsor', null)
            ->assertSet('picName', '');
    }

    public function test_migration_merges_existing_duplicate_sponsors_without_losing_deals(): void
    {
        $migration = require database_path('migrations/2026_11_20_000001_add_normalized_name_to_sponsors_table.php');
        $migration->down();

        $now = now();
        $oldest = DB::table('sponsors')->insertGetId(['company_name' => 'PT Kalbe Farma', 'pic_name' => 'Sari', 'pic_contact' => '0812', 'created_at' => $now, 'updated_at' => $now]);
        $dupe = DB::table('sponsors')->insertGetId(['company_name' => 'PT. KALBE FARMA', 'pic_name' => 'Budi', 'pic_contact' => '0813', 'created_at' => $now, 'updated_at' => $now]);
        $other = DB::table('sponsors')->insertGetId(['company_name' => 'PT Lain', 'pic_name' => 'Ani', 'pic_contact' => '0814', 'created_at' => $now, 'updated_at' => $now]);

        $doctor = User::factory()->doctor()->create();
        $dealOnDupe = DB::table('deals')->insertGetId([
            'deal_number' => 'J4U-2027-9001', 'doctor_id' => $doctor->id, 'sponsor_id' => $dupe,
            'final_price' => 1, 'status' => 'draft', 'created_at' => $now, 'updated_at' => $now,
        ]);

        $migration->up();

        $this->assertSame($oldest, (int) DB::table('deals')->where('id', $dealOnDupe)->value('sponsor_id'));
        $this->assertFalse(DB::table('sponsors')->where('id', $dupe)->exists());
        $this->assertTrue(DB::table('sponsors')->where('id', $other)->exists());
        $this->assertSame('pt kalbe farma', DB::table('sponsors')->where('id', $oldest)->value('normalized_name'));
        $this->assertDatabaseHas('activity_logs', ['deal_id' => $dealOnDupe, 'action' => 'sponsor.merged']);
    }

    // ---- Q5/Q6: database integrity -------------------------------------------

    public function test_the_database_refuses_to_cascade_deletes_into_deals(): void
    {
        $deal = Deal::factory()->create();
        $item = Item::factory()->create();
        $deal->items()->attach($item->id, ['is_addon' => true, 'quantity' => 1]);

        foreach ([
            fn () => DB::table('users')->where('id', $deal->doctor_id)->delete(),
            fn () => DB::table('sponsors')->where('id', $deal->sponsor_id)->delete(),
            fn () => DB::table('items')->where('id', $item->id)->delete(),
        ] as $delete) {
            try {
                $delete();
                $this->fail('A delete that would cascade into a deal must be refused.');
            } catch (QueryException) {
                $this->addToAssertionCount(1);
            }
        }

        $this->assertModelExists($deal);
        $this->assertSame(1, $deal->items()->count());
    }

    public function test_the_same_item_cannot_be_attached_to_a_deal_twice(): void
    {
        $deal = Deal::factory()->create();
        $item = Item::factory()->create();
        $deal->items()->attach($item->id, ['is_addon' => true, 'quantity' => 1]);

        $this->expectException(QueryException::class);

        $deal->items()->attach($item->id, ['is_addon' => true, 'quantity' => 1]);
    }

    // ---- S4: wizard items are checked against the database -------------------

    public function test_wizard_rejects_an_unknown_item_id(): void
    {
        Livewire::test(DealForm::class)
            ->set('items', [
                ['item_id' => 999999, 'name' => 'Ghost', 'type' => null, 'quota' => null, 'default_price' => null, 'is_addon' => true, 'checked' => true, 'quantity' => 1, 'custom_price' => ''],
            ])
            ->set('currentStep', 2)
            ->call('nextStep')
            ->assertHasErrors('items.0.item_id');
    }

    public function test_wizard_quota_check_ignores_a_tampered_client_quota(): void
    {
        $item = Item::factory()->create(['quota' => 1]);
        $taken = Deal::factory()->create(['status' => 'finalized']);
        $taken->items()->attach($item->id, ['is_addon' => true, 'quantity' => 1]);

        Livewire::test(DealForm::class)
            ->set('items', [
                // Client claims the item is unlimited.
                ['item_id' => $item->id, 'name' => $item->name, 'type' => null, 'quota' => null, 'default_price' => null, 'is_addon' => true, 'checked' => true, 'quantity' => 1, 'custom_price' => ''],
            ])
            ->set('finalPrice', '1000')
            ->set('currentStep', 2)
            ->call('nextStep')
            ->assertHasErrors('items');
    }

    private function dealData(string $company): DealData
    {
        return new DealData(
            doctorId: User::factory()->doctor()->create()->id,
            companyName: $company,
            picName: 'PIC',
            picContact: '0811',
            packageId: null,
            finalPrice: '1000',
            items: [],
            paymentTerms: [],
        );
    }
}
