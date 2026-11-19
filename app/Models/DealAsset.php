<?php

namespace App\Models;

use Database\Factories\DealAssetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Number;
use Illuminate\Support\Str;

/**
 * A file the admin attaches to a deal for the sponsor to use
 * (contract, artwork, video, …).
 *
 * @property int $id
 * @property int $deal_id
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string|null $name
 * @property string|null $mime_type
 * @property int $size
 * @property int|null $uploaded_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['deal_id', 'disk', 'path', 'original_name', 'name', 'mime_type', 'size', 'uploaded_by_id'])]
class DealAsset extends Model
{
    /** @use HasFactory<DealAssetFactory> */
    use HasFactory;

    /**
     * Private disk (storage/app/private): files are never web-accessible and
     * are only served through the authorized download actions.
     */
    public const DISK = 'local';

    public const MAX_KILOBYTES = 51200; // 50 MB

    /**
     * Upload whitelist: documents, images, design sources, archives, video.
     * Executable/markup types (php, html, svg, js, …) are never accepted.
     *
     * @var list<string>
     */
    public const ALLOWED_EXTENSIONS = [
        'pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'csv', 'txt',
        'jpg', 'jpeg', 'png', 'webp', 'gif',
        'ai', 'eps', 'psd',
        'zip', 'rar',
        'mp4', 'mov',
    ];

    /**
     * Validation rules for a single uploaded asset.
     *
     * @return list<string>
     */
    public static function uploadRules(): array
    {
        return ['file', 'max:'.self::MAX_KILOBYTES, 'extensions:'.implode(',', self::ALLOWED_EXTENSIONS)];
    }

    /**
     * Value for the file input's `accept` attribute.
     */
    public static function acceptAttribute(): string
    {
        return implode(',', array_map(fn (string $ext): string => '.'.$ext, self::ALLOWED_EXTENSIONS));
    }

    /** @return BelongsTo<Deal, $this> */
    public function deal(): BelongsTo
    {
        return $this->belongsTo(Deal::class);
    }

    /** @return BelongsTo<User, $this> */
    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_id');
    }

    /**
     * Friendly label shown in the UI (falls back to the original filename).
     */
    public function displayName(): string
    {
        return ($this->name !== null && $this->name !== '') ? $this->name : $this->original_name;
    }

    /**
     * Filename used when downloading — the display name with the original
     * extension appended when it is missing.
     */
    public function downloadName(): string
    {
        $display = $this->displayName();
        $ext = pathinfo($this->original_name, PATHINFO_EXTENSION);

        if ($ext !== '' && ! Str::endsWith(Str::lower($display), '.'.Str::lower($ext))) {
            return $display.'.'.$ext;
        }

        return $display;
    }

    /**
     * Human-readable size (e.g. "34.2 MB").
     */
    public function humanSize(): string
    {
        return Number::fileSize($this->size, precision: 1);
    }

    protected function casts(): array
    {
        return [
            'size' => 'integer',
        ];
    }
}
