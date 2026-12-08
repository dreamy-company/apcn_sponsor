<?php

namespace Tests\Feature;

use App\Actions\Deal\CreateDealAction;
use App\Actions\Deal\DeleteDealAssetAction;
use App\Actions\Deal\FinalizeDealAction;
use App\Actions\Deal\StoreDealAssetAction;
use App\DTOs\Deal\DealData;
use App\Enums\DealStatus;
use App\Exceptions\QuotaExceededException;
use App\Http\Middleware\EnsureUserRole;
use App\Livewire\DealForm;
use App\Livewire\DealShow;
use App\Models\ActivityLog;
use App\Models\Deal;
use App\Models\Item;
use App\Models\MaterialDeadline;
use App\Models\Package;
use App\Models\Sponsor;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Phase 2: finalization/numbering integrity, audit-ledger completeness,
 * material due dates (FR-20), and quota query efficiency.
 */
class DealIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actingAs(User::factory()->j4u()->create());
    }

    // ---- Q1: finalization ----------------------------------------------------

    public function test_finalizing_twice_is_a_no_op(): void
    {
        $deal = Deal::factory()->create();
        $item = Item::factory()->create(['requires_material' => true]);
        $deal->items()->attach($item->id, ['is_addon' => true, 'quantity' => 1]);

        app(FinalizeDealAction::class)->execute($deal, $this->reason());
        app(FinalizeDealAction::class)->execute($deal->fresh(), $this->reason());

        $this->assertSame(DealStatus::Finalized, $deal->fresh()->status);
        $this->assertSame(1, $deal->materialDeadlines()->count());
        $this->assertSame(1, ActivityLog::where('deal_id', $deal->id)->where('action', 'deal.updated')->count());
    }

    public function test_last_package_slot_goes_to_only_one_deal(): void
    {
        $package = Package::factory()->create(['quota' => 1]);
        $first = Deal::factory()->create(['package_id' => $package->id]);
        $second = Deal::factory()->create(['package_id' => $package->id]);

        app(FinalizeDealAction::class)->execute($first, $this->reason());

        $this->expectException(QuotaExceededException::class);

        try {
            app(FinalizeDealAction::class)->execute($second, $this->reason());
        } finally {
            $this->assertSame(DealStatus::Draft, $second->fresh()->status);
        }
    }

    // ---- Q2: deal numbers ----------------------------------------------------

    public function test_deal_number_is_derived_from_the_id_and_logged_once(): void
    {
        $a = app(CreateDealAction::class)->execute($this->dealData('PT Satu'));
        $b = app(CreateDealAction::class)->execute($this->dealData('PT Dua'));

        $year = now()->format('Y');
        $this->assertSame("J4U-{$year}-".str_pad((string) $a->id, 4, '0', STR_PAD_LEFT), $a->fresh()->deal_number);
        $this->assertSame("J4U-{$year}-".str_pad((string) $b->id, 4, '0', STR_PAD_LEFT), $b->fresh()->deal_number);

        $created = ActivityLog::where('deal_id', $a->id)->where('action', 'deal.created')->get();
        $this->assertCount(1, $created);
        $this->assertSame($a->fresh()->deal_number, $created->first()->details['deal_number']);
        $this->assertSame(0, ActivityLog::where('deal_id', $a->id)->where('action', 'deal.updated')->count());
        $this->assertFalse(Deal::where('deal_number', 'like', 'PENDING-%')->exists());
    }

    // ---- Q3: audit ledger ----------------------------------------------------

    public function test_item_changes_on_edit_are_logged(): void
    {
        $keep = Item::factory()->create(['name' => 'Booth']);
        $add = Item::factory()->create(['name' => 'Email Banner']);
        $deal = Deal::factory()->create(['package_id' => null]);
        $deal->items()->attach($keep->id, ['is_addon' => true, 'quantity' => 2]);

        $form = Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason');
        $index = collect($form->get('items'))->search(fn (array $row): bool => $row['item_id'] === $add->id);

        $form->set("items.$index.checked", true)->call('save')->assertHasNoErrors();

        $log = ActivityLog::where('deal_id', $deal->id)->where('action', 'deal.items_updated')->firstOrFail();
        $this->assertSame(['Booth × 2 (add-on)'], $log->details['items']['old']);
        $this->assertSame(['Booth × 2 (add-on)', 'Email Banner (add-on)'], $log->details['items']['new']);
    }

    public function test_saving_without_item_changes_logs_no_item_entry(): void
    {
        $deal = Deal::factory()->create(['package_id' => null]);
        $deal->items()->attach(Item::factory()->create()->id, ['is_addon' => true, 'quantity' => 1]);

        Livewire::test(DealForm::class, ['deal' => $deal])->set('reason', 'Test reason')->call('save')->assertHasNoErrors();

        $this->assertSame(0, ActivityLog::where('deal_id', $deal->id)->where('action', 'deal.items_updated')->count());
    }

    public function test_asset_upload_and_delete_are_logged(): void
    {
        Storage::fake('local');
        $deal = Deal::factory()->create();

        $asset = app(StoreDealAssetAction::class)->execute($deal, UploadedFile::fake()->create('kontrak.pdf', 10), null, 'Kontrak');
        app(DeleteDealAssetAction::class)->execute($asset, $this->reason());

        $this->assertDatabaseHas('activity_logs', ['deal_id' => $deal->id, 'action' => 'deal.asset_uploaded']);
        $this->assertDatabaseHas('activity_logs', ['deal_id' => $deal->id, 'action' => 'deal.asset_deleted']);
        Storage::disk('local')->assertMissing($asset->path);
    }

    public function test_sponsor_pic_change_is_logged_on_the_deal(): void
    {
        Sponsor::factory()->create(['company_name' => 'PT Lama', 'pic_name' => 'Andi', 'pic_contact' => '0811']);

        $deal = app(CreateDealAction::class)->execute($this->dealData('PT Lama', picName: 'Budi'));

        $log = ActivityLog::where('deal_id', $deal->id)->where('action', 'sponsor.updated')->firstOrFail();
        $this->assertEquals(['old' => 'Andi', 'new' => 'Budi'], $log->details['pic_name']); // MySQL JSON reorders keys
    }

    // ---- FR-20: material due dates ------------------------------------------

    public function test_admin_can_set_and_clear_a_material_due_date(): void
    {
        $deadline = MaterialDeadline::factory()->create(['due_date' => null]);

        Livewire::test(DealShow::class, ['deal' => $deadline->deal])
            ->set('reason', 'Test reason')->call('setMaterialDueDate', $deadline->id, '2027-11-01');

        $this->assertSame('2027-11-01', $deadline->fresh()->due_date?->format('Y-m-d'));
        $this->assertDatabaseHas('activity_logs', ['deal_id' => $deadline->deal_id, 'action' => 'material_deadline.updated']);

        Livewire::test(DealShow::class, ['deal' => $deadline->deal])
            ->set('reason', 'Test reason')->call('setMaterialDueDate', $deadline->id, '');

        $this->assertNull($deadline->fresh()->due_date);
    }

    public function test_invalid_due_date_is_rejected(): void
    {
        $deadline = MaterialDeadline::factory()->create(['due_date' => null]);

        Livewire::test(DealShow::class, ['deal' => $deadline->deal])
            ->set('reason', 'Test reason')->call('setMaterialDueDate', $deadline->id, 'not-a-date');

        $this->assertNull($deadline->fresh()->due_date);
    }

    public function test_due_date_of_another_deals_material_cannot_be_set(): void
    {
        $deal = Deal::factory()->create();
        $foreign = MaterialDeadline::factory()->create(['due_date' => null]);

        Livewire::test(DealShow::class, ['deal' => $deal])
            ->set('reason', 'Test reason')->call('setMaterialDueDate', $foreign->id, '2027-11-01')
            ->assertForbidden();

        $this->assertNull($foreign->fresh()->due_date);
    }

    // ---- P1: quota lookups don't scale with the catalog ----------------------

    public function test_deal_form_quota_lookups_do_not_grow_with_the_catalog(): void
    {
        Item::factory()->count(25)->create(['quota' => 10]);
        foreach (range(1, 7) as $n) {
            Package::create(['name' => "Tier {$n}", 'default_price' => 1000, 'quota' => 4]);
        }

        $form = Livewire::test(DealForm::class);

        DB::enableQueryLog();
        $form->set('companyName', 'PT Query');
        $queries = count(DB::getQueryLog());
        DB::disableQueryLog();

        $this->assertLessThan(15, $queries, "A form update ran {$queries} queries.");
    }

    // ---- S3: role re-checked on Livewire update requests --------------------

    public function test_role_middleware_is_persistent_for_livewire_requests(): void
    {
        $this->assertContains(EnsureUserRole::class, Livewire::getPersistentMiddleware());
    }

    private function dealData(string $company, string $picName = 'PIC'): DealData
    {
        return new DealData(
            doctorId: User::factory()->doctor()->create()->id,
            companyName: $company,
            picName: $picName,
            picContact: '0811',
            packageId: null,
            finalPrice: '1000',
            items: [],
            paymentTerms: [],
        );
    }
}
