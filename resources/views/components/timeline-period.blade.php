@props(['entry'])
<time datetime="{{ $entry->started_at->format('Y-m') }}">{{ $entry->started_at->locale('id')->translatedFormat('M Y') }}</time>
&ndash;
@if($entry->ended_at)
    <time datetime="{{ $entry->ended_at->format('Y-m') }}">{{ $entry->ended_at->locale('id')->translatedFormat('M Y') }}</time>
@else
    <span>Sekarang</span>
@endif
