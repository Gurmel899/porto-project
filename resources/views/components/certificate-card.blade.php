@props(['certificate'])
<article data-category="{{ $certificate->category }}">
    <div class="cover certificate-cover" aria-hidden="true">
        @if($certificate->extension === 'pdf')
            <x-footer-icon name="certificate" />
            <span>PDF</span>
        @else
            <img loading="lazy" src="{{ route('certificates.image', $certificate) }}" alt="">
        @endif
    </div>
    <h3>{{ $certificate->title }}</h3>
    <p>{{ $certificate->issuer }} &middot; {{ $certificate->issued_on->format('Y') }}
        @if($certificate->expired()) &middot; Kedaluwarsa @endif
    </p>
    <button hidden data-open="cert-{{ $certificate->id }}" data-event="certificate" data-target="{{ $certificate->title }}"
            aria-label="Detail {{ $certificate->title }}">Lihat detail</button>
    <noscript><a href="{{ route('certificates.download', $certificate) }}">Unduh sertifikat</a></noscript>
    <dialog id="cert-{{ $certificate->id }}" aria-labelledby="cert-name-{{ $certificate->id }}">
        <form method="dialog"><button>Tutup</button></form>
        <h2 id="cert-name-{{ $certificate->id }}">{{ $certificate->title }}</h2>
        @if($certificate->extension !== 'pdf')
            <img class="case-image" loading="lazy" src="{{ route('certificates.image', $certificate) }}" alt="{{ $certificate->title }}">
        @endif
        <p>{{ $certificate->issuer }} &middot; {{ $certificate->category }}</p>
        <p>Terbit {{ $certificate->issued_on->format('d/m/Y') }}</p>
        @if($certificate->expires_on)
            <p>{{ $certificate->expired() ? 'Kedaluwarsa pada' : 'Berlaku hingga' }} {{ $certificate->expires_on->format('d/m/Y') }}</p>
        @endif
        @if($certificate->credential)<p>ID kredensial {{ $certificate->credential }}</p>@endif
        <div class="actions">
            <a class="cta" href="{{ route('certificates.download', $certificate) }}" download>Unduh sertifikat</a>
            @if($certificate->verification_url)
                <a href="{{ $certificate->verification_url }}" target="_blank" rel="noopener noreferrer">Verifikasi</a>
            @endif
        </div>
    </dialog>
</article>
