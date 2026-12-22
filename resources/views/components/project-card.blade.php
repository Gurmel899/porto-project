@props(['project', 'number'])
<article data-category="{{ $project['category'] }}">
    <div class="cover">0{{ $number }}</div>
    <small>{{ $project['category'] }}</small>
    <h3>{{ $project['title'] }}</h3>
    <p>{{ $project['stack'] }}</p>
    <button hidden data-open="project-{{ $number }}">Detail &nearr;</button>
    <noscript>{{ $project['description'] }}</noscript>
    <dialog id="project-{{ $number }}" aria-labelledby="title-{{ $number }}">
        <form method="dialog"><button>Tutup &times;</button></form>
        <h2 id="title-{{ $number }}">{{ $project['title'] }}</h2>
        <p>{{ $project['description'] }}</p>
        <small>{{ $project['stack'] }}</small>
    </dialog>
</article>
