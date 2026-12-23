@props(['project', 'number'])
<article data-category="{{ $project['category'] }}">
    <div class="cover" aria-hidden="true">
        @if($project->thumbnail)
            <img loading="lazy" src="{{ route('project.media', [$project, 'cover']) }}" alt="">
        @elseif($project['title'] === 'Ruang Baca')
            <div class="books"><i>Ruang</i><i>Baca</i></div>
        @else
            <div class="print"><span>{{ $project['title'] }}</span></div>
        @endif
    </div>
    @if($project->featured)<span class="category">Unggulan</span>@endif
    <h3>{{ $project['title'] }}</h3>
    <p>{{ $project['description'] }}</p>
    <button hidden data-open="project-{{ $number }}" aria-label="Detail {{ $project['title'] }}">Lihat detail</button>
    <noscript>{{ $project->skills->pluck('name')->push($project->stack)->filter()->join(' / ') }}</noscript>
    <dialog data-project="{{ $project['title'] }}" id="project-{{ $number }}" aria-labelledby="title-{{ $number }}">
        <form method="dialog"><button>Tutup</button></form>
        <h2 id="title-{{ $number }}">{{ $project['title'] }}</h2>
        <p>{{ $project['description'] }}</p>
        <p class="category">{{ $project->category }} &middot; {{ $project->status }} @if($project->year) &middot; {{ $project->year }} @endif</p>
        <div class="project-stack">
            @foreach($project->skills as $skill)
                <span><x-skill-icon :skill="$skill" />{{ $skill->name }}</span>
            @endforeach
            @if($project->stack)<span>{{ $project->stack }}</span>@endif
        </div>
        @foreach(['problem'=>'Masalah','solution'=>'Solusi','outcome'=>'Hasil'] as $key=>$label)
            @if($project->$key)
                <h3>{{ $label }}</h3>
                <p class="case-text">{{ $project->$key }}</p>
            @endif
        @endforeach
        @foreach($project->gallery ?? [] as $index=>$path)
            <a href="{{ route('project.media', [$project, $index]) }}" target="_blank" rel="noopener">
                <img class="case-image" src="{{ route('project.media', [$project, $index]) }}" loading="lazy" alt="{{ $project->title }} - gambar {{ $loop->iteration }}">
            </a>
        @endforeach
        @if($project->github_url || $project->demo_url)
            <div class="actions">
                @if($project->demo_url)<a class="cta" href="{{ $project->demo_url }}" target="_blank" rel="noopener noreferrer">Live Demo</a>@endif
                @if($project->github_url)<a href="{{ $project->github_url }}" target="_blank" rel="noopener noreferrer">GitHub</a>@endif
            </div>
        @endif
    </dialog>
</article>
