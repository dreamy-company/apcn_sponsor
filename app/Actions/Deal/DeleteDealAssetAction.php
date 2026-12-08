<?php

namespace App\Actions\Deal;

use App\DTOs\Activity\ActivityContext;
use App\Models\DealAsset;
use App\Support\ActivityLogger;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class DeleteDealAssetAction
{
    /**
     * Remove the record, log it, and delete the stored file once committed.
     */
    public function execute(DealAsset $asset, ActivityContext $context): void
    {
        ActivityLogger::withContext($context, fn () => DB::transaction(function () use ($asset): void {
            $disk = $asset->disk;
            $path = $asset->path;

            $asset->delete();

            ActivityLogger::log($asset->deal_id, 'deal.asset_deleted', [
                'file' => ['old' => $asset->displayName(), 'new' => null],
            ]);

            DB::afterCommit(fn () => Storage::disk($disk)->delete($path));
        }));
    }
}
