<?php

namespace App\Models;

use App\Enums\Currency;
use App\Enums\DealStatus;
use App\Observers\DealObserver;
use Database\Factories\DealFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $deal_number
 * @property int $doctor_id Lead initiator; further doctors are in coDoctors().
 * @property int $sponsor_id
 * @property int|null $package_id
 * @property string|null $package_name Package name as agreed (snapshot).
 * @property string|null $package_price Package price as agreed, in the deal currency (snapshot).
 * @property string $final_price
 * @property Currency $currency Proposal currency of every amount on the deal (never converted).
 * @property DealStatus $status
 * @property Carbon|null $finalized_at When the deal was finalized (logged with the status change).
 * @property int $last_invoice_number Per-deal invoice counter (only grows).
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['deal_number', 'doctor_id', 'sponsor_id', 'package_id', 'final_price', 'currency', 'status', 'finalized_at'])]
#[ObservedBy([DealObserver::class])]
class Deal extends Model
{
    /** @use HasFactory<DealFactory> */
    use HasFactory;

    /** @return BelongsTo<User, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'doctor_id');
    }

    /**
     * Doctors on the deal besides the lead initiator (`doctor`).
     *
     * @return BelongsToMany<User, $this>
     */
    public function coDoctors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'deal_co_doctors', 'deal_id', 'doctor_id')
            ->withTimestamps()
            ->orderBy('deal_co_doctors.id');
    }

    /**
     * Every doctor's name, lead first.
     *
     * @return list<string>
     */
    public function doctorNameList(): array
    {
        return array_values(array_filter([$this->doctor?->name, ...$this->coDoctors->pluck('name')->all()]));
    }

    /** "Dr. A, Sp.PD · Dr. B" — lead first (titles contain commas). Eager load `doctor` and `coDoctors` in lists. */
    public function doctorNames(): string
    {
        return implode(' · ', $this->doctorNameList());
    }

    /**
     * Deals a doctor is on, as lead or co-doctor.
     *
     * @param  Builder<Deal>  $query
     */
    public function scopeForDoctor(Builder $query, int $doctorId): void
    {
        $query->where(fn (Builder $q) => $q
            ->where('doctor_id', $doctorId)
            ->orWhereHas('coDoctors', fn (Builder $doctors) => $doctors->whereKey($doctorId)));
    }

    /** @return BelongsTo<Sponsor, $this> */
    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class);
    }

    /** @return BelongsTo<Package, $this> */
    public function package(): BelongsTo
    {
        return $this->belongsTo(Package::class);
    }

    /**
     * Package name as agreed; falls back to the live catalog for deals without a snapshot.
     */
    public function packageLabel(): ?string
    {
        return $this->package_name ?? $this->package?->name;
    }

    /** @return BelongsToMany<Item, $this, DealItem> */
    public function items(): BelongsToMany
    {
        return $this->belongsToMany(Item::class, 'deal_items')
            ->using(DealItem::class)
            ->withPivot(['item_name', 'unit_price', 'requires_material', 'is_addon', 'custom_price', 'quantity'])
            ->withTimestamps();
    }

    /** @return HasMany<PaymentTerm, $this> */
    public function paymentTerms(): HasMany
    {
        return $this->hasMany(PaymentTerm::class);
    }

    /** @return HasMany<MaterialDeadline, $this> */
    public function materialDeadlines(): HasMany
    {
        return $this->hasMany(MaterialDeadline::class);
    }

    /** @return HasMany<ActivityLog, $this> */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /** @return MorphMany<Note, $this> */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'notable');
    }

    /** @return MorphOne<Note, $this> */
    public function latestNote(): MorphOne
    {
        return $this->morphOne(Note::class, 'notable')->latestOfMany();
    }

    /** @return HasMany<DealAsset, $this> */
    public function assets(): HasMany
    {
        return $this->hasMany(DealAsset::class);
    }

    /**
     * An amount of this deal in its own currency: "Rp 1.000.000" / "USD 12,500.00".
     */
    public function money(string|int|float|null $amount): string
    {
        return $this->currency->format($amount);
    }

    protected function casts(): array
    {
        return [
            'status' => DealStatus::class,
            'finalized_at' => 'datetime',
            'currency' => Currency::class,
            'final_price' => 'decimal:2',
        ];
    }
}
