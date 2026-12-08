<?php

namespace Database\Seeders\Local;

use App\Actions\Deal\MarkMaterialReceivedAction;
use App\Actions\Deal\SetMaterialDueDateAction;
use App\DTOs\Activity\ActivityContext;
use App\Enums\MaterialStatus;
use App\Models\Deal;
use App\Models\MaterialDeadline;
use Illuminate\Database\Seeder;

/**
 * material_deadlines: the checklist rows are generated when a deal is
 * finalized (GenerateMaterialDeadlines). Here J4U's follow-up is simulated on
 * rows that have no due date yet, cycling through four states per deal:
 *
 *   0  due 10 days ago, received
 *   1  due 5 days ago, still pending (overdue)
 *   2  due in 3 weeks
 *   3  no due date yet
 */
class MaterialDeadlineSeeder extends Seeder
{
    public function run(SetMaterialDueDateAction $setDueDate, MarkMaterialReceivedAction $markReceived): void
    {
        $deals = Deal::query()
            ->with(['materialDeadlines' => fn ($query) => $query->orderBy('id')])
            ->get();

        foreach ($deals as $deal) {
            foreach ($deal->materialDeadlines->values() as $index => $material) {
                /** @var MaterialDeadline $material */
                if ($material->due_date !== null || $material->status !== MaterialStatus::Pending) {
                    continue;
                }

                $dueDate = match ($index % 4) {
                    0 => now()->subDays(10),
                    1 => now()->subDays(5),
                    2 => now()->addWeeks(3),
                    default => null,
                };

                if ($dueDate === null) {
                    continue;
                }

                $setDueDate->execute($material, $dueDate->toDateString(), new ActivityContext('Deadline agreed with the sponsor.'));

                if ($index % 4 === 0) {
                    $markReceived->execute($material, new ActivityContext('Material received via Google Drive.'));
                }
            }
        }
    }
}
