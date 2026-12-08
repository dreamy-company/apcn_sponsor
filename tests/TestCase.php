<?php

namespace Tests;

use App\DTOs\Activity\ActivityContext;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }

    /**
     * A reason for Actions that require one (activity log context).
     */
    protected function reason(string $reason = 'Test reason'): ActivityContext
    {
        return new ActivityContext($reason);
    }
}
