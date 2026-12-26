@foreach($timeline as $kind => $entries)
    @php($sectionId = $kind === 'work' || !$timeline->has('work') ? 'timeline' : 'education')
    <section id="{{ $sectionId }}" class="journey-section" aria-labelledby="{{ $sectionId }}-heading">
        <div class="journey-heading">
            <div>
                <span class="journey-kicker"><x-footer-icon :name="$kind === 'work' ? 'portfolio' : 'education'" /> {{ $kind === 'work' ? 'Karier profesional' : 'Latar belakang akademik' }}</span>
                <h2 id="{{ $sectionId }}-heading">{{ $entries->first()->label() }}</h2>
                <p>{{ $kind === 'work' ? 'Peran, tanggung jawab, dan pencapaian dari perjalanan profesional saya.' : 'Riwayat pendidikan, pembelajaran, dan prestasi akademik.' }}</p>
            </div>
            <span class="journey-count">{{ $entries->count() }} {{ $kind === 'work' ? 'pengalaman' : 'riwayat' }}</span>
        </div>
        <div class="timeline-group">
            <ol>
                @foreach($entries as $entry)
                    <li @class(['ongoing' => !$entry->ended_at])>
                        <article class="timeline-panel">
                            <div class="timeline-meta">
                                <div class="timeline-period"><x-timeline-period :entry="$entry" /></div>
                                @unless($entry->ended_at)
                                    <span class="timeline-status">Aktif saat ini</span>
                                @endunless
                            </div>
                            <div class="timeline-content">
                                <h3>{{ $entry->title }}</h3>
                                <div class="timeline-place">{{ $entry->organization }}@if($entry->location) <span>&middot; {{ $entry->location }}</span>@endif</div>
                                @if($entry->description)<p>{{ $entry->description }}</p>@endif
                                @if($kind === 'work' && $entry->document_public && $entry->hasDocument())
                                    <a class="timeline-document" href="{{ route('experience.document', $entry) }}"><x-footer-icon name="certificate" /> Unduh dokumen pendukung <span aria-hidden="true">&darr;</span></a>
                                @endif
                            </div>
                        </article>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>
@endforeach
