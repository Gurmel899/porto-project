@props(['track', 'label', 'categories', 'heading'])
<div data-slider="{{ strtolower($label) }}">
    @if(count($categories) > 1)
        <div class="slider-filters" hidden>
            @foreach(['Semua', ...$categories] as $category)
                <button data-filter="{{ $loop->first ? '' : $category }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $category }}</button>
            @endforeach
        </div>
        <p class="slider-count" aria-live="polite"></p>
    @elseif(count($categories) === 1)
        <p class="category">{{ reset($categories) }}</p>
    @endif
    <div class="project-controls" hidden>
        <span class="project-position"></span>
        <button type="button" data-slide="prev" aria-label="{{ $label }} sebelumnya" aria-controls="{{ $track }}">&larr;</button>
        <button type="button" data-slide="play" aria-controls="{{ $track }}">Jeda</button>
        <button type="button" data-slide="next" aria-label="{{ $label }} berikutnya" aria-controls="{{ $track }}">&rarr;</button>
    </div>
    <div class="card-track" id="{{ $track }}" role="region" aria-labelledby="{{ $heading }}" aria-roledescription="karusel">
        {{ $slot }}
    </div>
</div>
