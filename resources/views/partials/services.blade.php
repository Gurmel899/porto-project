@if($services->isNotEmpty())
    <section id="services" aria-labelledby="services-title">
        <h2 id="services-title">Layanan profesional</h2>
        <div class="service-grid">
            @foreach($services as $service)
                <article @class(['service-card', 'service-featured' => $service->featured])>
                    <div class="service-mark">
                        <span><x-footer-icon :name="$service->icon" /></span>
                        @if($service->featured)<small>Unggulan</small>@endif
                    </div>
                    <h3>{{ $service->title }}</h3>
                    <p>{{ $service->description }}</p>
                    @if($service->scope)
                        <ul>
                            @foreach($service->items() as $item)<li>{{ $item }}</li>@endforeach
                        </ul>
                    @endif
                    <div class="service-bottom">
                        @if($service->price)<strong>{{ $service->price }}</strong>@endif
                        @if($service->duration)<span>Estimasi {{ $service->duration }}</span>@endif
                        <a href="#contact" data-service="{{ $service->title }}" aria-label="Diskusikan layanan {{ $service->title }}">
                            Diskusikan layanan <span aria-hidden="true">&nearr;</span>
                        </a>
                    </div>
                </article>
            @endforeach
        </div>
    </section>
@endif
