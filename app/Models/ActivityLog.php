<?php

namespace App\Models;

use App\Enums\NoteChannel;
use App\Enums\NoteSection;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Audit trail entry for a deal (or, with no deal, for a sponsor). Written by
 * observers, Actions and ActivityLogger — with who, when, and why.
 *
 * @property int $id
 * @property int|null $deal_id
 * @property int|null $sponsor_id
 * @property int|null $user_id
 * @property string $action
 * @property array<string, mixed>|null $details
 * @property string|null $reason
 * @property string|null $source_person
 * @property NoteChannel|null $channel
 * @property Carbon $created_at
 */
#[Fillable(['deal_id', 'sponsor_id', 'user_id', 'action', 'details', 'reason', 'source_person', 'channel'])]
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /**
     * Readable labels for the actions the app writes.
     *
     * @var array<string, string>
     */
    private const LABELS = [
        'deal.created' => 'Deal created',
        'deal.updated' => 'Deal updated',
        'deal.renumbered' => 'Deal number changed',
        'deal.doctors_updated' => 'Doctors changed',
        'deal.items_updated' => 'Items changed',
        'deal.asset_uploaded' => 'Asset uploaded',
        'deal.asset_deleted' => 'Asset removed',
        'sponsor.updated' => 'Sponsor updated',
        'sponsor.drive_link_updated' => 'Google Drive link updated',
        'sponsor.company_details_updated' => 'Company details updated',
        'sponsor.document_uploaded' => 'Supporting document uploaded',
        'sponsor.document_deleted' => 'Supporting document removed',
        'payment_term.created' => 'Payment term added',
        'payment_term.updated' => 'Payment term updated',
        'payment_term.deleted' => 'Payment term removed',
        'payment_term.restructured' => 'Payment terms restructured',
        'payment_term.invoice_issued' => 'Invoice issued',
        'payment_term.proof_uploaded' => 'Transfer proof uploaded',
        'payment_term.proof_removed' => 'Transfer proof removed',
        'material_deadline.created' => 'Material added to checklist',
        'material_deadline.updated' => 'Material updated',
        'note.added' => 'Note added',
    ];

    /** @return BelongsTo<Deal, $this> */
    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    /** @return BelongsTo<Sponsor, $this> */
    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Human label for the action, e.g. "deal.updated" → "Deal updated".
     */
    public function label(): string
    {
        return __(self::LABELS[$this->action] ?? ucfirst(str_replace(['.', '_'], ' ', $this->action)));
    }

    /**
     * The deal section this entry belongs to, for filtering the timeline.
     */
    public function section(): NoteSection
    {
        if ($this->action === 'note.added') {
            return NoteSection::tryFrom((string) ($this->details['section'] ?? '')) ?? NoteSection::General;
        }

        return match (true) {
            $this->action === 'deal.items_updated' => NoteSection::Items,
            str_starts_with($this->action, 'deal.asset_'), str_starts_with($this->action, 'sponsor.document_'), $this->action === 'sponsor.drive_link_updated' => NoteSection::Assets,
            str_starts_with($this->action, 'payment_term.') => NoteSection::Payments,
            str_starts_with($this->action, 'material_deadline.') => NoteSection::Materials,
            default => NoteSection::General,
        };
    }

    /**
     * "Dr. Oriza via WhatsApp", "Dr. Oriza", "via Email" or null.
     */
    public function sourceLabel(): ?string
    {
        return Note::describeSource($this->source_person, $this->channel);
    }

    protected function casts(): array
    {
        return [
            'details' => 'array',
            'channel' => NoteChannel::class,
        ];
    }
}
