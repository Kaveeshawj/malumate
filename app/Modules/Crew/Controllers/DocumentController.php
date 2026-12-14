<?php

namespace App\Modules\Crew\Controllers;

use App\Modules\Crew\Models\WorkerDocument;
use App\Support\Logging\BusinessLog;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;

class DocumentController
{
    public function download(WorkerDocument $document)
    {
        try {
            Gate::authorize('download-document', $document);
        } catch (AuthorizationException $exception) {
            BusinessLog::warning('document.download_denied', 'Document download denied', ['document_id' => $document->id, 'reason' => 'owner mismatch']);
            throw $exception;
        }
        $document->loadMissing('file');

        abort_unless($document->file && Storage::disk('local')->exists($document->file->stored_path), 404);
        BusinessLog::info('document.download_allowed', 'Document download allowed', ['document_id' => $document->id]);

        return Storage::disk('local')->download(
            $document->file->stored_path,
            $document->file->original_name,
            ['Content-Type' => $document->file->mime_type]
        );
    }
}
