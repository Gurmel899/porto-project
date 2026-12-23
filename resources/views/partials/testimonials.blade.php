@if($testimonials->isNotEmpty())
    <section id="testimonials">
        <h2 id="testimonials-title">Testimoni klien</h2>
        <x-card-slider track="testimonial-track" label="Testimoni" heading="testimonials-title" :categories="[]">
            @foreach($testimonials as $testimonial)
                <article>
                    <div class="review-stars" role="img" aria-label="{{ $testimonial->rating }} dari 5 bintang">
                        <span>{{ str_repeat('★', $testimonial->rating) }}</span>{{ str_repeat('☆', 5 - $testimonial->rating) }}
                    </div>
                    <blockquote>{{ $testimonial->review }}</blockquote>
                    <div class="review-author">
                        @if($testimonial->photo_path)
                            <img loading="lazy" src="{{ route('testimonials.photo', $testimonial) }}" width="48" height="48" alt="">
                        @else
                            <span aria-hidden="true">{{ mb_strtoupper(mb_substr($testimonial->name, 0, 1)) }}</span>
                        @endif
                        <div>
                            <strong>{{ $testimonial->name }}</strong>
                            @if($testimonial->company)
                                <small>{{ $testimonial->company }}</small>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </x-card-slider>
    </section>
@endif
