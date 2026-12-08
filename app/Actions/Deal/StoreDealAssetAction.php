<?php

namespace App\Actions\Deal;

use App\DTOs\Activity\ActivityContext;
use App\Models\Deal;
use App\Models\DealAsset;
use App\Support\ActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class StoreDealAssetAction
{
    /**
     * Store an uploaded file on the private disk and record it against the deal.
     * The stored name is random and keeps the (whitelisted) client extension.
     */
    public function execute(Deal $deal, UploadedFile $file, ?int $uploadedBy = null, ?string $name = null, ?ActivityContext $context = null): DealAsset
    {
        return ActivityLogger::withContext($context, fn (): DealAsset => DB::transaction(function () use ($deal, $file, $uploadedBy, $name): DealAsset {
            $extension = Str::lower($file->getClientOriginalExtension());
            $filename = Str::random(40).($extension !== '' ? '.'.$extension : '');

            $path = $file->storeAs("deal-assets/{$deal->id}", $filename, DealAsset::DISK);

            $asset = $deal->assets()->create([
                'disk' => DealAsset::DISK,
                'path' => $path,
                'original_name' => $file->getClientOriginalName(),
                'name' => ($name !== null && trim($name) !== '') ? trim($name) : null,
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'uploaded_by_id' => $uploadedBy,
            ]);

            ActivityLogger::log($deal->id, 'deal.asset_uploaded', [
                'file' => ['old' => null, 'new' => $asset->displayName()],
            ]);

            return $asset;
        }));
    }
}
