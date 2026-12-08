<?php

namespace App\Actions\Note;

use App\DTOs\Activity\ActivityContext;
use App\DTOs\Note\NoteData;
use App\Models\Deal;
use App\Models\Note;
use App\Models\Sponsor;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class AddNoteAction
{
    /**
     * Append a note to a deal or a sponsor and record it in the ledger.
     * Notes are append-only: there is no edit or delete counterpart.
     */
    public function execute(Deal|Sponsor $notable, NoteData $data): Note
    {
        if ($data->body === '') {
            throw new InvalidArgumentException(__('A note cannot be empty.'));
        }

        return DB::transaction(function () use ($notable, $data): Note {
            /** @var Note $note */
            $note = $notable->notes()->create([
                'section' => $data->section,
                'body' => $data->body,
                'source_person' => $data->sourcePerson,
                'channel' => $data->channel,
                'user_id' => auth()->id(),
            ]);

            $details = ['note_id' => $note->id, 'section' => $data->section->value];

            // The note text is the entry's "why" and its source is the entry's
            // source, so the timeline reads like the note itself.
            $context = new ActivityContext($data->body, $data->sourcePerson, $data->channel);

            ActivityLogger::withContext($context, function () use ($notable, $details): void {
                if ($notable instanceof Deal) {
                    ActivityLogger::log($notable->id, 'note.added', $details);
                } else {
                    ActivityLogger::logSponsor($notable->id, 'note.added', $details);
                }
            });

            return $note;
        });
    }
}
