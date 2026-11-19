<?php

namespace App\Actions\Deal;

use App\Models\MaterialDeadline;
use Illuminate\Support\Facades\DB;

class SetMaterialDueDateAction
{
    /**
     * Set (or clear, with null) a material's due date (FR-20). The
     * MaterialDeadlineObserver records the old → new change.
     */
    public function execute(MaterialDeadline $materialDeadline, ?string $dueDate): MaterialDeadline
    {
        return DB::transaction(function () use ($materialDeadline, $dueDate): MaterialDeadline {
            $materialDeadline->update(['due_date' => $dueDate]);

            return $materialDeadline;
        });
    }
}
