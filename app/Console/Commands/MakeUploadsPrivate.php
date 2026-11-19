<?php

namespace App\Console\Commands;

use App\Models\DealAsset;
use App\Models\PaymentTerm;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * One-off migration of uploads stored before Phase 1: moves deal assets and
 * transfer proofs from the web-accessible `public` disk to the private disk
 * and repoints their rows. Dry run unless --force is given; safe to re-run.
 */
class MakeUploadsPrivate extends Command
{
    protected $signature = 'uploads:make-private {--force : Move the files instead of a dry run}';

    protected $description = 'Move deal assets and transfer proofs from the public disk to private storage';

    private int $moved = 0;

    private int $missing = 0;

    public function handle(): int
    {
        DealAsset::query()->where('disk', 'public')->chunkById(100, function ($assets): void {
            foreach ($assets as $asset) {
                if ($this->move($asset->path, DealAsset::DISK)) {
                    $asset->forceFill(['disk' => DealAsset::DISK])->saveQuietly();
                }
            }
        });

        PaymentTerm::query()
            ->whereNotNull('proof_path')
            ->where(fn ($q) => $q->where('proof_disk', 'public')->orWhereNull('proof_disk'))
            ->chunkById(100, function ($terms): void {
                foreach ($terms as $term) {
                    if ($this->move((string) $term->proof_path, PaymentTerm::PROOF_DISK)) {
                        // Quiet: a storage move is not a business change for the ledger.
                        $term->forceFill(['proof_disk' => PaymentTerm::PROOF_DISK])->saveQuietly();
                    }
                }
            });

        $verb = $this->option('force') ? 'Moved' : 'Would move';
        $this->info("{$verb} {$this->moved} file(s); {$this->missing} missing on the public disk (rows left unchanged).");

        if (! $this->option('force') && $this->moved > 0) {
            $this->line('Run again with --force to apply.');
        }

        return self::SUCCESS;
    }

    /**
     * Copy a file from the public disk to the target disk, then delete the
     * public copy. Returns true when the row should be repointed.
     */
    private function move(string $path, string $targetDisk): bool
    {
        $public = Storage::disk('public');

        if (! $public->exists($path)) {
            $this->missing++;
            $this->warn("Missing on public disk: {$path}");

            return false;
        }

        $this->moved++;

        if (! $this->option('force')) {
            return false;
        }

        $stream = $public->readStream($path);
        $written = $stream !== null && Storage::disk($targetDisk)->writeStream($path, $stream);

        if (is_resource($stream)) {
            fclose($stream);
        }

        // Never delete the original unless the private copy is confirmed.
        if (! $written || ! Storage::disk($targetDisk)->exists($path)) {
            $this->moved--;
            $this->error("Could not copy {$path}; left on the public disk.");

            return false;
        }

        $public->delete($path);

        return true;
    }
}
