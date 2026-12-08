<?php

namespace App\Models;

use App\Enums\Currency;
use App\Support\Money;
use Database\Factories\SponsorFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property string $company_name
 * @property string $normalized_name Matching key, kept in sync with company_name on save (unique).
 * @property string $pic_name
 * @property string $pic_contact
 * @property string|null $drive_url Google Drive folder shared with the sponsor for materials.
 * @property string|null $legal_name
 * @property string|null $address
 * @property string|null $npwp
 * @property string|null $billing_address
 * @property string|null $company_notes
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['company_name', 'pic_name', 'pic_contact', 'drive_url', 'legal_name', 'address', 'npwp', 'billing_address', 'company_notes'])]
class Sponsor extends Model
{
    /** @use HasFactory<SponsorFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::saving(function (Sponsor $sponsor): void {
            $sponsor->normalized_name = self::normalizeName($sponsor->company_name);
        });
    }

    /**
     * Matching key for a company name: case, punctuation and extra spaces are
     * ignored, so "PT. Kalbe  Farma" and "pt kalbe farma" are the same sponsor.
     */
    public static function normalizeName(string $companyName): string
    {
        return (string) Str::of($companyName)
            ->lower()
            ->replaceMatches('/[^\pL\pN]+/u', ' ')
            ->squish();
    }

    /**
     * The sponsor for a company name (normalized match), or a new unsaved one
     * that will keep the name as typed. An existing sponsor keeps its
     * original display name.
     */
    public static function forCompanyName(string $companyName): self
    {
        return self::query()->firstOrNew(
            ['normalized_name' => self::normalizeName($companyName)],
            ['company_name' => trim($companyName)],
        );
    }

    /** @return HasMany<SponsorEmail, $this> */
    public function emails(): HasMany
    {
        return $this->hasMany(SponsorEmail::class)->orderBy('id');
    }

    /** @return HasMany<SponsorContact, $this> */
    public function contacts(): HasMany
    {
        return $this->hasMany(SponsorContact::class)->orderBy('id');
    }

    /** @return HasMany<SponsorDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(SponsorDocument::class)->latest('id');
    }

    /** @return HasMany<Deal, $this> */
    public function deals(): HasMany
    {
        return $this->hasMany(Deal::class);
    }

    /**
     * Committed value per currency across the loaded deals (never converted):
     * "Rp 1.000.000 · USD 12,500.00". Eager-load `deals` to avoid N+1.
     */
    public function dealsValueLabel(): string
    {
        return Money::formatTotals(Money::totals(
            $this->deals,
            fn (Deal $deal): string => $deal->final_price,
            fn (Deal $deal): Currency => $deal->currency,
        ));
    }

    /** @return MorphMany<Note, $this> */
    public function notes(): MorphMany
    {
        return $this->morphMany(Note::class, 'notable');
    }

    /**
     * Ledger entries recorded against the sponsor itself (not one deal).
     *
     * @return HasMany<ActivityLog, $this>
     */
    public function activityLogs(): HasMany
    {
        return $this->hasMany(ActivityLog::class);
    }

    /**
     * The sponsor's tier/level — the highest-priced package across its deals.
     * Reads the loaded `deals.package` relation; eager-load it to avoid N+1.
     */
    public function topPackage(): ?Package
    {
        return $this->deals
            ->map(fn (Deal $deal): ?Package => $deal->package)
            ->filter()
            ->sortByDesc(fn (Package $package): float => (float) $package->default_price)
            ->first();
    }
}
