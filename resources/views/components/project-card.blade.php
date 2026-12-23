@props(['project', 'number'])
<article data-category="{{ $project['category'] }}">
    <div class="cover" aria-hidden="true">
        @if(!empty($project['thumbnail_url']))
            <img loading="lazy" src="{{ $project['thumbnail_url'] }}" alt="">
        @elseif($project['title'] === 'Ruang Baca')
            <div class="books"><i>Ruang</i><i>Baca</i></div>
        @else
            <div class="print"><span>{{ $project['title'] }}</span></div>
        @endif
    </div>
    <h3>{{ $project['title'] }}</h3>
    <p>{{ $project['description'] }}</p>
    <button hidden data-open="project-{{ $number }}" aria-label="Detail {{ $project['title'] }}">Lihat detail</button>
    <noscript>{{ $project['stack'] }}</noscript>
    <dialog id="project-{{ $number }}" aria-labelledby="title-{{ $number }}">
        <form method="dialog"><button>Tutup</button></form>
        <h2 id="title-{{ $number }}">{{ $project['title'] }}</h2>
        <p>{{ $project['description'] }}</p>
        <p>{{ $project['stack'] }}</p>
    </dialog>
</article>
