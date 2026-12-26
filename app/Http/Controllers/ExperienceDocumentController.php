<?php

namespace App\Http\Controllers;

use App\Models\TimelineEntry;
use App\Services\ExperienceDocument;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExperienceDocumentController
{
    public function __invoke(TimelineEntry $entry, ExperienceDocument $documents): StreamedResponse
    {
        abort_unless($entry->kind === 'work', 404);
        if (! request()->routeIs('admin.timeline.document')) {
            abort_unless($entry->published && ! $entry->archived && $entry->document_public, 404);
        }
        abort_unless($documents->exists($entry->document_path), 404);

        $name = (Str::slug($entry->title) ?: 'pengalaman').'.'.pathinfo($entry->document_path, PATHINFO_EXTENSION);

        return Storage::disk('local')->download($entry->document_path, $name, [
            'Content-Type' => 'application/octet-stream',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
