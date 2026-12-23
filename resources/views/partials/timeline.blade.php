@if($timeline->isNotEmpty())
    <section id="timeline" aria-labelledby="timeline-heading">
        <h2 id="timeline-heading">Perjalanan saya</h2>
        <div class="timeline-columns">
            @foreach($timeline as $kind => $entries)
                <div class="timeline-group">
                    <h3>
                        <x-footer-icon :name="$kind === 'work' ? 'portfolio' : 'education'" />
                        {{ $entries->first()->label() }}
                    </h3>
                    <ol>
                        @foreach($entries as $entry)
                            <li @class(['ongoing' => !$entry->ended_at])>
                                <div class="timeline-panel">
                                    <div class="timeline-period"><x-timeline-period :entry="$entry" /></div>
                                    <h4>{{ $entry->title }}</h4>
                                    <div class="timeline-place">{{ $entry->organization }}@if($entry->location) &middot; {{ $entry->location }}@endif</div>
                                    @if($entry->description)<p>{{ $entry->description }}</p>@endif
                                </div>
                            </li>
                        @endforeach
                    </ol>
                </div>
            @endforeach
        </div>
    </section>
@endif
