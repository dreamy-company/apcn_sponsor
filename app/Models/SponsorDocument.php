<?php

namespace App\Models;

use App\Enums\SponsorDocumentType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A supporting document (Letter of Agreement, …) of a company, uploaded by
 * J4U for tracing. Private disk only.
 *
 * @property int $id
 * @property int $sponsor_id
 * @property SponsorDocumentType $type
 * @property string|null $name
 * @property string $disk
 * @property string $path
 * @property string $original_name
 * @property string|null $mime_type
 * @property int $size
 * @property int|null $uploaded_by_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['sponsor_id', 'type', 'name', 'disk', 'path', 'original_name', 'mime_type', 'size', 'uploaded_by_id'])]
class SponsorDocument extends Model
{
    public const DISK = 'local';

    public const MAX_KILOBYTES = 51200;

    /** @var list<string> */
    public const ALLOWED_EXTENSIONS = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'jpg', 'jpeg', 'png', 'webp'];

    /** @return BelongsTo<Sponsor, $this> */
    public function sponsor(): BelongsTo
    {
        return $this->belongsTo(Sponsor::class);
    }

    /**
     * @return list<string>
     */
    public static function uploadRules(): array
    {
        return ['file', 'max:'.self::MAX_KILOBYTES, 'extensions:'.implode(',', self::ALLOWED_EXTENSIONS)];
    }

    public static function acceptAttribute(): string
    {
        return implode(',', array_map(fn (string $ext): string => '.'.$ext, self::ALLOWED_EXTENSIONS));
    }

    public function displayName(): string
    {
        return $this->name ?? $this->original_name;
    }

    public function humanSize(): string
    {
        return Number::fileSize($this->size, precision: 1);
    }

    /**
     * Stream the file. Callers must authorize first.
     */
    public function download(): StreamedResponse
    {
        $name = $this->displayName();
        $ext = pathinfo($this->path, PATHINFO_EXTENSION);

        if ($ext !== '' && ! Str::endsWith(Str::lower($name), '.'.Str::lower($ext))) {
            $name .= '.'.$ext;
        }

        return Storage::disk($this->disk)->download($this->path, $name);
    }

    protected function casts(): array
    {
        return [
            'type' => SponsorDocumentType::class,
            'size' => 'integer',
        ];
    }
}
