<?php

namespace App\Actions\Deal;

use App\DTOs\Activity\ActivityContext;
use App\Enums\MaterialStatus;
use App\Models\MaterialDeadline;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;

class MarkMaterialReceivedAction
{
    /**
     * Mark a material deadline as received.
     */
    public function execute(MaterialDeadline $materialDeadline, ActivityContext $context): MaterialDeadline
    {
        return ActivityLogger::withContext($context, fn (): MaterialDeadline => DB::transaction(function () use ($materialDeadline): MaterialDeadline {
            $materialDeadline->update([
                'status' => MaterialStatus::Received,
                'received_at' => now(),
            ]);

            return $materialDeadline;
        }));
    }
}
