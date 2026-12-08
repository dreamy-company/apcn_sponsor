<?php

namespace App\Models;

use App\Enums\NoteChannel;
use App\Enums\NoteSection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;

/**
 * An append-only note on a deal or a sponsor: information, communication or a
 * remark, with who it came from and through which channel. Never edited or
 * deleted — a correction is a new note.
 *
 * @property int $id
 * @property string $notable_type
 * @property int $notable_id
 * @property NoteSection $section
 * @property string $body
 * @property string|null $source_person
 * @property NoteChannel|null $channel
 * @property int|null $user_id
 * @property Carbon $created_at
 */
#[Fillable(['section', 'body', 'source_person', 'channel', 'user_id'])]
class Note extends Model
{
    public const UPDATED_AT = null;

    /** @return MorphTo<Model, $this> */
    public function notable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function sourceLabel(): ?string
    {
        return self::describeSource($this->source_person, $this->channel);
    }

    /**
     * "Dr. Oriza via WhatsApp", "Dr. Oriza", "via Email" or null.
     */
    public static function describeSource(?string $person, ?NoteChannel $channel): ?string
    {
        $person = ($person !== null && trim($person) !== '') ? trim($person) : null;

        return match (true) {
            $person !== null && $channel !== null => sprintf('%s via %s', $person, $channel->label()),
            $person !== null => $person,
            $channel !== null => sprintf('via %s', $channel->label()),
            default => null,
        };
    }

    protected function casts(): array
    {
        return [
            'section' => NoteSection::class,
            'channel' => NoteChannel::class,
            'created_at' => 'datetime',
        ];
    }
}
