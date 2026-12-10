<?php

namespace App\Actions\Deal;

use App\Models\Deal;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;

class SyncDealDoctorsAction
{
    /**
     * Set the doctors on a deal besides its lead (deals.doctor_id), and log
     * the full list of names when it changed.
     *
     * @param  list<int>  $coDoctorIds
     * @param  list<string>  $before  names before the change (Deal::doctorNameList())
     */
    public function execute(Deal $deal, array $coDoctorIds, array $before): void
    {
        DB::transaction(function () use ($deal, $coDoctorIds, $before): void {
            $deal->coDoctors()->sync(array_values(array_unique(array_diff($coDoctorIds, [$deal->doctor_id]))));
            $deal->unsetRelation('doctor')->unsetRelation('coDoctors');

            $after = $deal->doctorNameList();

            if ($before !== $after) {
                ActivityLogger::log($deal->id, 'deal.doctors_updated', ['doctors' => ['old' => $before, 'new' => $after]]);
            }
        });
    }
}
