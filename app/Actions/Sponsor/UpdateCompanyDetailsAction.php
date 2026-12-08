<?php

namespace App\Actions\Sponsor;

use App\DTOs\Activity\ActivityContext;
use App\DTOs\Sponsor\CompanyDetailsData;
use App\Models\Sponsor;
use App\Models\SponsorContact;
use App\Models\SponsorEmail;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;

class UpdateCompanyDetailsAction
{
    /**
     * Save the company details J4U keeps on a sponsor: legal data, every
     * email and every contact person (the lists are replaced by the given
     * ones). One `sponsor.company_details_updated` entry records what changed
     * (old → new), with the optional reason.
     */
    public function execute(Sponsor $sponsor, CompanyDetailsData $data, ?ActivityContext $context = null): Sponsor
    {
        return ActivityLogger::withContext($context, fn (): Sponsor => DB::transaction(function () use ($sponsor, $data): Sponsor {
            Sponsor::whereKey($sponsor->id)->lockForUpdate()->firstOrFail();

            $sponsor->fill([
                'legal_name' => $data->legalName,
                'address' => $data->address,
                'npwp' => $data->npwp,
                'billing_address' => $data->billingAddress,
                'company_notes' => $data->notes,
            ]);
            $changes = ActivityLogger::changes($sponsor);
            $sponsor->save();

            $emailsBefore = $this->emailLabels($sponsor);
            $contactsBefore = $this->contactLabels($sponsor);

            $sponsor->emails()->delete();
            foreach ($data->emails as $email) {
                $sponsor->emails()->create($email);
            }

            $sponsor->contacts()->delete();
            foreach ($data->contacts as $contact) {
                $sponsor->contacts()->create($contact);
            }

            $emailsAfter = $this->emailLabels($sponsor);
            $contactsAfter = $this->contactLabels($sponsor);

            if ($emailsBefore !== $emailsAfter) {
                $changes['emails'] = ['old' => $emailsBefore, 'new' => $emailsAfter];
            }

            if ($contactsBefore !== $contactsAfter) {
                $changes['contacts'] = ['old' => $contactsBefore, 'new' => $contactsAfter];
            }

            if ($changes !== []) {
                ActivityLogger::logSponsor($sponsor->id, 'sponsor.company_details_updated', $changes);
            }

            return $sponsor;
        }));
    }

    /**
     * @return list<string>
     */
    protected function emailLabels(Sponsor $sponsor): array
    {
        return array_values($sponsor->emails()->get()
            ->map(fn (SponsorEmail $e): string => $e->label !== null ? "{$e->email} ({$e->label})" : $e->email)
            ->all());
    }

    /**
     * @return list<string>
     */
    protected function contactLabels(Sponsor $sponsor): array
    {
        return array_values($sponsor->contacts()->get()
            ->map(fn (SponsorContact $c): string => collect([$c->name, $c->position, $c->phone, $c->email])->filter()->implode(' · '))
            ->all());
    }
}
