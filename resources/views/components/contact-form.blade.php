@if(session('contact_success'))<p role="status">{{ session('contact_success') }}</p>@endif
@if(session('contact_error'))<p role="alert">{{ session('contact_error') }}</p>@endif
<form id="message-form" method="post" action="{{ route('contact.store') }}">
    @csrf
    @foreach([
        'name' => ['Nama Lengkap', 100, 'profile', 'Masukkan nama Anda'],
        'email' => ['Alamat Email', 255, 'mail', 'nama@email.com'],
        'subject' => ['Subjek', 150, 'tag', 'Tulis topik pembicaraan'],
        'message' => ['Pesan', 3000, 'chat', 'Ceritakan proyek atau ide Anda'],
    ] as $key => [$label, $limit, $icon, $placeholder])
        <label for="{{ $key }}">{{ $label }}</label>
        @php($value = is_string(old($key)) ? old($key) : '')
        <div class="contact-field">
            <x-footer-icon :name="$icon" />
            @if($key === 'message')
                <textarea id="message" name="message" rows="4" placeholder="{{ $placeholder }}" minlength="10" maxlength="{{ $limit }}" required
                    @error($key) aria-invalid="true" aria-describedby="error-message" @enderror>{{ $value }}</textarea>
            @else
                <input id="{{ $key }}" name="{{ $key }}" type="{{ $key === 'email' ? 'email' : 'text' }}"
                    placeholder="{{ $placeholder }}" autocomplete="{{ $key === 'subject' ? 'off' : $key }}" value="{{ $value }}" maxlength="{{ $limit }}" required
                    @error($key) aria-invalid="true" aria-describedby="error-{{ $key }}" @enderror>
            @endif
        </div>
        @error($key)<span role="alert" id="error-{{ $key }}">{{ $message }}</span>@enderror
    @endforeach
    <button type="submit" class="cta"><x-footer-icon name="send" /><span>Kirim pesan</span></button>
</form>
