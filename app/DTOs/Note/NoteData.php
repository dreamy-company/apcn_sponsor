<?php

namespace App\DTOs\Note;

use App\Enums\NoteChannel;
use App\Enums\NoteSection;

final readonly class NoteData
{
    public function __construct(
        public string $body,
        public NoteSection $section = NoteSection::General,
        public ?string $sourcePerson = null,
        public ?NoteChannel $channel = null,
    ) {}

    /**
     * Build from loose form input; blanks become null, unknown values fall back.
     */
    public static function fromInput(string $body, string $section, ?string $sourcePerson, ?string $channel): self
    {
        return new self(
            body: trim($body),
            section: NoteSection::tryFrom($section) ?? NoteSection::General,
            sourcePerson: ($sourcePerson !== null && trim($sourcePerson) !== '') ? trim($sourcePerson) : null,
            channel: ($channel !== null && $channel !== '') ? NoteChannel::tryFrom($channel) : null,
        );
    }
}
