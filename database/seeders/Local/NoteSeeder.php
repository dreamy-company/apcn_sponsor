<?php

namespace Database\Seeders\Local;

use App\Actions\Note\AddNoteAction;
use App\DTOs\Note\NoteData;
use App\Enums\NoteChannel;
use App\Enums\NoteSection;
use App\Models\Deal;
use App\Models\Sponsor;
use Illuminate\Database\Seeder;

/**
 * notes: a few append-only notes per deal (different sections, sources and
 * channels) and per sponsor. Skips deals/sponsors that already have notes.
 */
class NoteSeeder extends Seeder
{
    /** @var list<array{body: string, section: NoteSection, source: string|null, channel: NoteChannel|null}> */
    private const DEAL_NOTES = [
        ['body' => 'Sponsor agreed to the proposal in principle; waiting for internal approval.', 'section' => NoteSection::General, 'source' => 'Dr. Oriza', 'channel' => NoteChannel::WhatsApp],
        ['body' => 'Asked to add one more shuttle bus unit if still available.', 'section' => NoteSection::Items, 'source' => 'PIC sponsor', 'channel' => NoteChannel::Email],
        ['body' => 'Finance will transfer after the invoice is received.', 'section' => NoteSection::Payments, 'source' => 'Finance sponsor', 'channel' => NoteChannel::Phone],
        ['body' => 'Logo files will be sent via the Google Drive folder.', 'section' => NoteSection::Materials, 'source' => null, 'channel' => NoteChannel::Meeting],
        ['body' => 'Booth design draft received, needs revision on the fascia.', 'section' => NoteSection::Assets, 'source' => 'Design team', 'channel' => NoteChannel::Other],
    ];

    public function run(AddNoteAction $add): void
    {
        $deals = Deal::query()->withCount('notes')->orderBy('id')->get();

        foreach ($deals as $index => $deal) {
            if ($deal->notes_count > 0) {
                continue;
            }

            // 1–3 notes per deal, rotating through the samples.
            foreach (array_slice([...self::DEAL_NOTES, ...self::DEAL_NOTES], $index % 5, ($index % 3) + 1) as $note) {
                $add->execute($deal, new NoteData($note['body'], $note['section'], $note['source'], $note['channel']));
            }
        }

        foreach (Sponsor::query()->withCount('notes')->orderBy('id')->limit(4)->get() as $sponsor) {
            if ($sponsor->notes_count > 0) {
                continue;
            }

            $add->execute($sponsor, new NoteData(
                'Prefers communication through the finance email for anything about payments.',
                NoteSection::General,
                $sponsor->pic_name,
                NoteChannel::Email,
            ));
        }
    }
}
