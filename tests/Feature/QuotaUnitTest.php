<?php

namespace Tests\Feature;

use App\Actions\Deal\FinalizeDealAction;
use App\Exceptions\QuotaExceededException;
use App\Models\Deal;
use App\Models\Item;
use App\Services\QuotaService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuotaUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_finalized_deals_consume_units_not_deal_count(): void
    {
        $item = Item::factory()->create(['quota' => 114]);

        $first = Deal::factory()->finalized()->create(['package_id' => null]);
        $first->items()->attach($item->id, ['is_addon' => false, 'quantity' => 8]);

        $second = Deal::factory()->finalized()->create(['package_id' => null]);
        $second->items()->attach($item->id, ['is_addon' => false, 'quantity' => 6]);

        $quota = app(QuotaService::class);

        $this->assertSame(14, $quota->itemTakenUnits($item->id));
        $this->assertSame([$item->id => 14], $quota->itemTakenUnitsByItem());
    }

    public function test_finalizing_is_blocked_when_units_exceed_the_remaining_quota(): void
    {
        $item = Item::factory()->create(['quota' => 10]);

        $taken = Deal::factory()->finalized()->create(['package_id' => null]);
        $taken->items()->attach($item->id, ['is_addon' => false, 'quantity' => 8]);

        $draft = Deal::factory()->create(['package_id' => null]);
        $draft->items()->attach($item->id, ['is_addon' => false, 'quantity' => 4]);

        $this->expectException(QuotaExceededException::class);

        app(FinalizeDealAction::class)->execute($draft, $this->reason());
    }

    public function test_finalizing_succeeds_when_the_units_fit(): void
    {
        $item = Item::factory()->create(['quota' => 10]);

        $taken = Deal::factory()->finalized()->create(['package_id' => null]);
        $taken->items()->attach($item->id, ['is_addon' => false, 'quantity' => 8]);

        $draft = Deal::factory()->create(['package_id' => null]);
        $draft->items()->attach($item->id, ['is_addon' => false, 'quantity' => 2]);

        app(FinalizeDealAction::class)->execute($draft->fresh(), $this->reason());

        $this->assertSame('finalized', $draft->fresh()->status->value);
    }

    public function test_shared_inclusions_do_not_consume_quota(): void
    {
        $item = Item::factory()->create(['quota' => 1]);

        $shared = Deal::factory()->finalized()->create(['package_id' => null]);
        $shared->items()->attach($item->id, ['is_addon' => false, 'quantity' => null]);

        $this->assertSame(0, app(QuotaService::class)->itemTakenUnits($item->id));

        $draft = Deal::factory()->create(['package_id' => null]);
        $draft->items()->attach($item->id, ['is_addon' => false, 'quantity' => null]);

        app(FinalizeDealAction::class)->execute($draft->fresh(), $this->reason());

        $this->assertSame('finalized', $draft->fresh()->status->value);
    }
}
