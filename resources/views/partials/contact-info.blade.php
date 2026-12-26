<div class="contact-info">
    <span class="contact-badge">{{ config('footer.availability') ?? 'Kontak langsung' }}</span>
    <h2>{{ $contact['heading'] }}</h2>
    <p>{{ $contact['intro'] }}</p>
    <div class="contact-links">
        @if(!empty($contact['email']))
            <div class="contact-link">
                <span class="contact-icon"><x-footer-icon name="mail" /></span>
                <a href="mailto:{{ rawurlencode(\Illuminate\Support\Str::beforeLast($contact['email'], '@')).'@'.rawurlencode(\Illuminate\Support\Str::afterLast($contact['email'], '@')) }}">Email<small id="public-email">{{ $contact['email'] }}</small></a>
                <button id="copy-email" type="button"><x-footer-icon name="copy" /><span aria-live="polite">Salin</span></button>
            </div>
        @endif
        @foreach(['linkedin' => 'LinkedIn', 'github' => 'GitHub'] as $key => $label)
            @continue(empty($contact[$key]))
            <a class="contact-link" href="{{ $contact[$key] }}" data-event="social" data-target="{{ $label }}" target="_blank" rel="noopener noreferrer">
                <span class="contact-icon"><x-social-icon :social="['label' => $label]" /></span>
                <span>{{ $label }}<small>{{ preg_replace('~^https://~i', '', $contact[$key]) }}</small></span>
            </a>
        @endforeach
        @if(!empty($contact['city']))
            <div class="contact-link">
                <span class="contact-icon"><x-footer-icon name="pin" /></span>
                <span>Kota<small>{{ $contact['city'] }}</small></span>
            </div>
        @endif
        @if(!empty($contact['phone']))
            <a class="contact-link" href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}">
                <span class="contact-icon"><x-footer-icon name="phone" /></span>
                <span>Nomor HP<small>{{ $contact['phone'] }}</small></span>
            </a>
        @endif
    </div>
</div>
