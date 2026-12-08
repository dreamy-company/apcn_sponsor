<?php

namespace App\Actions\Sponsor;

use App\DTOs\Activity\ActivityContext;
use App\Enums\SponsorDocumentType;
use App\Models\Sponsor;
use App\Models\SponsorDocument;
use App\Support\ActivityLogger;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class StoreSponsorDocumentAction
{
    /**
     * Store a supporting document on the private disk and attach it to the
     * company (J4U only).
     */
    public function store(Sponsor $sponsor, UploadedFile $file, SponsorDocumentType $type, ?string $name, ?int $uploadedBy = null): SponsorDocument
    {
        return DB::transaction(function () use ($sponsor, $file, $type, $name, $uploadedBy): SponsorDocument {
            $extension = Str::lower($file->getClientOriginalExtension());
            $filename = Str::random(40).($extension !== '' ? '.'.$extension : '');
            $path = $file->storeAs("sponsor-documents/{$sponsor->id}", $filename, SponsorDocument::DISK);

            $document = $sponsor->documents()->create([
                'type' => $type,
                'name' => $name !== null && trim($name) !== '' ? trim($name) : null,
                'disk' => SponsorDocument::DISK,
                'path' => (string) $path,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => (int) $file->getSize(),
                'uploaded_by_id' => $uploadedBy,
            ]);

            ActivityLogger::logSponsor($sponsor->id, 'sponsor.document_uploaded', [
                'document' => ['old' => null, 'new' => $type->label().': '.$document->displayName()],
            ]);

            return $document;
        });
    }

    /**
     * Remove a document (J4U only, reason required). The file is deleted after commit.
     */
    public function delete(SponsorDocument $document, ActivityContext $context): void
    {
        ActivityLogger::withContext($context, fn () => DB::transaction(function () use ($document): void {
            $label = $document->type->label().': '.$document->displayName();
            $disk = $document->disk;
            $path = $document->path;

            $document->delete();

            ActivityLogger::logSponsor($document->sponsor_id, 'sponsor.document_deleted', [
                'document' => ['old' => $label, 'new' => null],
            ]);

            DB::afterCommit(fn () => Storage::disk($disk)->delete($path));
        }));
    }
}
