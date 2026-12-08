<?php

namespace App\Livewire\Concerns;

use App\DTOs\Activity\ActivityContext;
use App\Enums\NoteChannel;
use Illuminate\Validation\Rule;

/**
 * A "why" modal for changes that must be justified: the button calls
 * askReason('action', id), the modal collects reason + source + channel, and
 * confirmReason() runs the action, which builds its ActivityContext from
 * these fields via activityContext() (validated: the reason is required).
 */
trait WithActivityReason
{
    public string $reason = '';

    public string $reasonSource = '';

    public string $reasonChannel = '';

    public bool $showReasonModal = false;

    public string $pendingAction = '';

    public ?int $pendingId = null;

    public ?string $pendingValue = null;

    /** Bumped on cancel so inputs that triggered the modal re-render. */
    public int $reasonRevision = 0;

    /**
     * Actions that may be run through the modal, with the question shown.
     *
     * @return array<string, string>
     */
    abstract protected function reasonActions(): array;

    public function askReason(string $action, ?int $id = null, ?string $value = null): void
    {
        abort_unless(array_key_exists($action, $this->reasonActions()), 404);

        $this->pendingAction = $action;
        $this->pendingId = $id;
        $this->pendingValue = $value;
        $this->reason = '';
        $this->resetValidation(['reason', 'reasonSource', 'reasonChannel']);
        $this->showReasonModal = true;
    }

    public function confirmReason(): void
    {
        $action = $this->pendingAction;
        abort_unless(array_key_exists($action, $this->reasonActions()), 404);

        $arguments = [];

        if ($this->pendingId !== null) {
            $arguments[] = $this->pendingId;
        }

        if ($this->pendingValue !== null) {
            $arguments[] = $this->pendingValue;
        }

        $this->{$action}(...$arguments);
    }

    public function cancelReason(): void
    {
        $this->closeReasonModal();
        $this->reasonRevision++;
    }

    /**
     * The question for the action awaiting a reason.
     */
    public function reasonPrompt(): string
    {
        return $this->reasonActions()[$this->pendingAction] ?? '';
    }

    /**
     * Validate the reason fields and build the context for an Action.
     */
    protected function activityContext(): ActivityContext
    {
        $this->validate($this->reasonRules());

        return ActivityContext::fromInput($this->reason, $this->reasonSource, $this->reasonChannel);
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function reasonRules(): array
    {
        return [
            'reason' => ['required', 'string', 'max:2000'],
            'reasonSource' => ['nullable', 'string', 'max:255'],
            'reasonChannel' => ['nullable', Rule::enum(NoteChannel::class)],
        ];
    }

    /**
     * Close the modal after a successful change and clear its fields.
     */
    protected function closeReasonModal(): void
    {
        $this->showReasonModal = false;
        $this->pendingAction = '';
        $this->pendingId = null;
        $this->pendingValue = null;
        $this->reason = '';
        $this->reasonSource = '';
        $this->reasonChannel = '';
        $this->resetValidation(['reason', 'reasonSource', 'reasonChannel']);
    }
}
