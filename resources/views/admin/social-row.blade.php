<fieldset class="social-row">
    <legend>Akun {{ $index + 1 }}</legend>
    <label>Nama akun
        <input name="socials[{{ $index }}][label]" required maxlength="60" value="{{ $social['label'] ?? '' }}">
    </label>
    <label>Ikon
        <select name="socials[{{ $index }}][icon]">
            @foreach(config('footer.icons') as $icon)
                <option @selected(($social['icon'] ?? $social['label'] ?? '') === $icon)>{{ $icon }}</option>
            @endforeach
        </select>
    </label>
    <label class="social-url">Tautan profil
        <input type="url" name="socials[{{ $index }}][url]" maxlength="1000" placeholder="https://" value="{{ $social['url'] ?? '' }}">
    </label>
    <label>Urutan
        <input type="number" required min="0" max="9999" name="socials[{{ $index }}][position]" value="{{ $social['position'] ?? ($index + 1) * 10 }}">
    </label>
    <input type="hidden" name="socials[{{ $index }}][visible]" value="0">
    <label class="choice">
        <input type="checkbox" name="socials[{{ $index }}][visible]" value="1" @checked($social['visible'] ?? true)>Tampilkan
    </label>
</fieldset>
