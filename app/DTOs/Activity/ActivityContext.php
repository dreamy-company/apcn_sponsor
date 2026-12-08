<?php

namespace App\DTOs\Activity;

use App\Enums\NoteChannel;
use App\Exceptions\MissingActivityReasonException;

/**
 * Why a change was made and who it came from — stamped onto every activity
 * log entry written while it is active (see ActivityLogger::withContext).
 */
final readonly class ActivityContext
{
    public string $reason;

    public ?string $sourcePerson;

    /**
     * @throws MissingActivityReasonException when the reason is blank.
     */
    public function __construct(
        string $reason,
        ?string $sourcePerson = null,
        public ?NoteChannel $channel = null,
    ) {
        $reason = trim($reason);

        if ($reason === '') {
            throw new MissingActivityReasonException(__('A reason is required for this change.'));
        }

        $this->reason = $reason;
        $this->sourcePerson = ($sourcePerson !== null && trim($sourcePerson) !== '') ? trim($sourcePerson) : null;
    }

    /**
     * Build from loose form input; a blank or unknown channel becomes null.
     */
    public static function fromInput(string $reason, ?string $sourcePerson = null, ?string $channel = null): self
    {
        return new self(
            $reason,
            $sourcePerson,
            ($channel !== null && $channel !== '') ? NoteChannel::tryFrom($channel) : null,
        );
    }

    /**
     * Optional context: null when no reason was given.
     */
    public static function optional(?string $reason, ?string $sourcePerson = null, ?string $channel = null): ?self
    {
        return ($reason === null || trim($reason) === '') ? null : self::fromInput($reason, $sourcePerson, $channel);
    }
}
