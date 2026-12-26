<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\CatalogFilterRequest;
use App\Http\Requests\Admin\TimelineRequest;
use App\Models\TimelineEntry;
use App\Services\CatalogFilter;
use App\Services\ExperienceDocument;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class TimelineController
{
    public function index(CatalogFilterRequest $request, CatalogFilter $filter, string $kind): View
    {
        $filters = $request->filters();
        $query = TimelineEntry::where('kind', $kind);
        $counts = (clone $query)->selectRaw('count(*) as total, count(case when archived = false and published = true then 1 end) as public_count, count(case when archived = false and published = false then 1 end) as draft_count, count(case when archived = true then 1 end) as archive_count')->first();
        $entries = $filter->apply($query, $filters, ['title', 'organization', 'location'])
            ->orderBy('archived')->ordered()->simplePaginate(15)->appends($filters);

        return view('admin.timeline.index', [
            'kind' => $kind, 'label' => TimelineEntry::LABELS[$kind], 'entries' => $entries,
            'filters' => $filters, 'counts' => $counts,
        ]);
    }

    public function form(string $kind, ?TimelineEntry $entry = null): View
    {
        if ($entry) {
            abort_unless($entry->kind === $kind && ! $entry->archived, 404);
        }

        return view('admin.timeline.form', ['kind' => $kind, 'label' => TimelineEntry::LABELS[$kind], 'entry' => $entry ?? new TimelineEntry, 'documentsReady' => $kind === 'work' && Schema::hasColumn('timeline_entries', 'document_path')]);
    }

    public function save(TimelineRequest $request, ExperienceDocument $documents, string $kind, ?TimelineEntry $entry = null): RedirectResponse
    {
        if ($entry) {
            abort_unless($entry->kind === $kind && ! $entry->archived, 404);
        }
        $upload = $kind === 'work' ? $request->file('document') : null;
        if ($upload && ! Schema::hasColumn('timeline_entries', 'document_path')) {
            throw ValidationException::withMessages(['document' => 'Penyimpanan dokumen belum siap. Hubungi administrator.']);
        }
        $newPath = $upload ? $documents->store($upload) : null;
        $oldPath = null;

        try {
            DB::transaction(function () use ($request, $kind, $entry, $upload, $newPath, &$oldPath): void {
                $record = $entry ? TimelineEntry::lockForUpdate()->findOrFail($entry->id) : new TimelineEntry;
                if ($record->exists) {
                    abort_unless($record->kind === $kind && ! $record->archived, 404);
                }
                $record->kind = $kind;
                $record->fill($request->entryData());
                if ($kind === 'work') {
                    if ($newPath) {
                        $oldPath = $record->document_path;
                        $record->document_path = $newPath;
                        $record->document_name = Str::limit(basename(str_replace('\\', '/', $upload->getClientOriginalName())), 200, '');
                        // Replacement and new uploads are always private, even when the previous document was public.
                        $record->document_public = false;
                    } elseif ($request->boolean('remove_document') && $record->hasDocument()) {
                        $oldPath = $record->document_path;
                        $record->document_path = null;
                        $record->document_name = null;
                        $record->document_public = false;
                    } elseif ($record->hasDocument() && $request->has('document_public')) {
                        $record->document_public = $record->published && $request->boolean('document_public');
                    } elseif ($record->hasDocument() && ! $record->published) {
                        $record->document_public = false;
                    }
                }
                $record->save();
            });
        } catch (Throwable $exception) {
            $documents->delete($newPath);
            throw $exception;
        }
        $documents->delete($oldPath);

        return to_route('admin.timeline.index', $kind)->with('success', TimelineEntry::LABELS[$kind].' berhasil disimpan.');
    }

    public function archive(string $kind, TimelineEntry $entry): RedirectResponse
    {
        abort_unless($entry->kind === $kind, 404);
        DB::transaction(function () use ($kind, $entry): void {
            $record = TimelineEntry::lockForUpdate()->findOrFail($entry->id);
            abort_unless($record->kind === $kind, 404);
            $record->published = false;
            $record->archived = true;
            if ($record->hasDocument()) {
                $record->document_public = false;
            }
            $record->save();
        });

        return to_route('admin.timeline.index', $kind)->with('success', 'Entri diarsipkan.');
    }

    public function restore(string $kind, TimelineEntry $entry): RedirectResponse
    {
        abort_unless($entry->kind === $kind && $entry->archived, 404);
        DB::transaction(function () use ($kind, $entry): void {
            $record = TimelineEntry::lockForUpdate()->findOrFail($entry->id);
            abort_unless($record->kind === $kind && $record->archived, 404);
            $record->published = false;
            $record->archived = false;
            if ($record->hasDocument()) {
                $record->document_public = false;
            }
            $record->save();
        });

        return to_route('admin.timeline.index', $kind)->with('success', 'Entri dipulihkan sebagai draf.');
    }
}
