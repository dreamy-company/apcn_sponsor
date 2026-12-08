<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $sponsor_id
 * @property string $name
 * @property string|null $position
 * @property string|null $phone
 * @property string|null $email
 */
class SponsorContact extends Model
{
    protected $guarded = ['id'];

    /** @return BelongsTo<Sponsor, $this> */
    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class);
    }
}
