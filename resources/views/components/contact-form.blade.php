@if(session('contact_success'))<p role="status">{{ session('contact_success') }}</p>@endif
@if(session('contact_error'))<p role="alert">{{ session('contact_error') }}</p>@endif
<form id="message-form" method="post" action="{{ route('contact.store') }}">
    @csrf
    @foreach(['name'=>['Nama',100], 'email'=>['Email',255], 'subject'=>['Subjek',150], 'message'=>['Pesan',3000]] as $key => [$label,$limit])
        <label for="{{ $key }}">{{ $label }}</label>
        @php($value = is_string(old($key)) ? old($key) : '')
        @if($key === 'message')
            <textarea id="message" name="message" rows="5" minlength="10" maxlength="{{ $limit }}" required
                @error($key) aria-invalid="true" aria-describedby="error-message" @enderror>{{ $value }}</textarea>
        @else
            <input id="{{ $key }}" name="{{ $key }}" type="{{ $key === 'email' ? 'email' : 'text' }}"
                value="{{ $value }}" maxlength="{{ $limit }}" required
                @error($key) aria-invalid="true" aria-describedby="error-{{ $key }}" @enderror>
        @endif
        @error($key)<span role="alert" id="error-{{ $key }}">{{ $message }}</span>@enderror
    @endforeach
    <button class="cta">Kirim pesan</button>
</form>
