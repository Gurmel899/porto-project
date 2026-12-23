<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\Admin\TimelineRequest;
use App\Models\TimelineEntry;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class TimelineController
{
    public function index(string $kind): View
    {
        $entries = TimelineEntry::where('kind', $kind)->orderBy('archived')->ordered()
            ->simplePaginate(15, ['id', 'title', 'organization', 'started_at', 'ended_at', 'position', 'published', 'archived']);

        return view('admin.timeline.index', ['kind' => $kind, 'label' => TimelineEntry::LABELS[$kind], 'entries' => $entries]);
    }

    public function form(string $kind, ?TimelineEntry $entry = null): View
    {
        if ($entry) {
            abort_unless($entry->kind === $kind && ! $entry->archived, 404);
        }

        return view('admin.timeline.form', ['kind' => $kind, 'label' => TimelineEntry::LABELS[$kind], 'entry' => $entry ?? new TimelineEntry]);
    }

    public function save(TimelineRequest $request, string $kind, ?TimelineEntry $entry = null): RedirectResponse
    {
        if ($entry) {
            abort_unless($entry->kind === $kind && ! $entry->archived, 404);
        }
        $entry ??= new TimelineEntry;
        $entry->kind = $kind;
        $entry->fill($request->entryData())->save();

        return to_route('admin.timeline.index', $kind)->with('success', $entry->label().' berhasil disimpan.');
    }

    public function archive(string $kind, TimelineEntry $entry): RedirectResponse
    {
        abort_unless($entry->kind === $kind, 404);
        $entry->published = false;
        $entry->archived = true;
        $entry->save();

        return to_route('admin.timeline.index', $kind)->with('success', 'Entri diarsipkan.');
    }

    public function restore(string $kind, TimelineEntry $entry): RedirectResponse
    {
        abort_unless($entry->kind === $kind && $entry->archived, 404);
        $entry->published = false;
        $entry->archived = false;
        $entry->save();

        return to_route('admin.timeline.index', $kind)->with('success', 'Entri dipulihkan sebagai draf.');
    }
}
