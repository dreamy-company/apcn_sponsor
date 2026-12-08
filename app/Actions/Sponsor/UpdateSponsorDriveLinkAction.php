<?php

namespace App\Actions\Sponsor;

use App\Models\Sponsor;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;

class UpdateSponsorDriveLinkAction
{
    /**
     * Record (or clear) the Google Drive folder shared with the sponsor for
     * collecting materials. Logs `sponsor.drive_link_updated` on change.
     */
    public function execute(Sponsor $sponsor, ?string $url): Sponsor
    {
        $url = $url !== null && trim($url) !== '' ? trim($url) : null;

        return DB::transaction(function () use ($sponsor, $url): Sponsor {
            $old = $sponsor->drive_url;

            if ($old === $url) {
                return $sponsor;
            }

            $sponsor->update(['drive_url' => $url]);

            ActivityLogger::logSponsor($sponsor->id, 'sponsor.drive_link_updated', [
                'drive_url' => ['old' => $old, 'new' => $url],
            ]);

            return $sponsor;
        });
    }
}
