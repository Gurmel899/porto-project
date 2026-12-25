@extends('layouts.admin')
@section('title', 'SEO & Website')
@section('content')
    <div class="heading">
        <h1>SEO &amp; Website</h1>
        <a href="{{ route('portfolio.index') }}" target="_blank" rel="noopener">Lihat website &nearr;</a>
    </div>
    <p>Atur identitas website, metadata mesin pencari, dan pratinjau saat portofolio dibagikan. Kosongkan pengaturan teks untuk mengikuti profil publik.</p>
    <div class="seo-grid">
        <form class="card fields project-editor seo-editor" method="post" action="{{ route('admin.seo.update') }}" enctype="multipart/form-data">
            @csrf
            @method('PATCH')
            <fieldset>
                <legend>Identitas website</legend>
                <label>Nama website
                    <input name="site_name" maxlength="80" value="{{ old('site_name', $settings['site_name'] ?? '') }}" placeholder="{{ $defaults['site_name'] }}" @error('site_name') aria-invalid="true" @enderror>
                </label>
                <label>Inisial brand
                    <input name="brand" maxlength="4" value="{{ old('brand', $settings['brand'] ?? '') }}" placeholder="{{ $defaults['brand'] }}" @error('brand') aria-invalid="true" @enderror>
                </label>
            </fieldset>
            <fieldset>
                <legend>Metadata pencarian</legend>
                <label>Judul halaman (maks. 100 karakter)
                    <input name="title" maxlength="100" value="{{ old('title', $settings['title'] ?? '') }}" placeholder="{{ $defaults['title'] }}" @error('title') aria-invalid="true" @enderror>
                </label>
                <small>Disarankan ringkas, sekitar 50–60 karakter.</small>
                <label>Deskripsi (maks. 300 karakter)
                    <textarea name="description" rows="4" maxlength="300" placeholder="{{ $defaults['description'] }}" @error('description') aria-invalid="true" @enderror>{{ old('description', $settings['description'] ?? '') }}</textarea>
                </label>
                <small>Ringkas dan relevan; sekitar 150–160 karakter biasanya nyaman dibaca.</small>
                <label>URL kanonis
                    <input type="url" value="{{ route('portfolio.index') }}" readonly>
                </label>
            </fieldset>
            <fieldset>
                <legend>Gambar website</legend>
                @if($defaults['favicon'])
                    <div class="current-photo"><img class="seo-favicon" src="{{ route('seo.image', ['image'=>'favicon','v'=>pathinfo($defaults['favicon'], PATHINFO_FILENAME)]) }}" alt="Favicon saat ini">Favicon tersimpan</div>
                @endif
                <label>Favicon PNG persegi
                    <input type="file" name="favicon" accept="image/png" @error('favicon') aria-invalid="true" @enderror>
                </label>
                <small>32–1024 piksel; maksimal 512 KB.</small>
                @if($defaults['cover'])
                    <a class="dashboard-link" href="{{ route('seo.image', ['image'=>'cover','v'=>pathinfo($defaults['cover'], PATHINFO_FILENAME)]) }}" target="_blank" rel="noopener">Lihat cover saat ini</a>
                @endif
                <label>Cover Open Graph (JPG/PNG)
                    <input type="file" name="cover" accept="image/jpeg,image/png" @error('cover') aria-invalid="true" @enderror>
                </label>
                <small>Disarankan 1200 × 630. Maksimal 2 MB, dimensi hingga 4096 piksel. Gambar lama tetap digunakan jika tidak diunggah ulang.</small>
            </fieldset>
            <button class="primary" type="submit">Simpan SEO &amp; Website</button>
        </form>
        <section class="card seo-preview" aria-label="Pratinjau metadata tersimpan">
            <h2>Kesiapan SEO</h2>
            <p><a class="dashboard-link" href="{{ route('seo.sitemap') }}" target="_blank" rel="noopener">Buka sitemap.xml &nearr;</a> &middot; <a class="dashboard-link" href="{{ route('seo.robots') }}" target="_blank" rel="noopener">Buka robots.txt &nearr;</a></p>
            <p>Judul: {{ mb_strlen($defaults['title']) }} karakter &middot; Deskripsi: {{ mb_strlen($defaults['description']) }} karakter.</p>
            <p>Sitemap hanya mencantumkan halaman portofolio publik. URL sitemap mengikuti APP_URL; gunakan domain HTTPS resmi saat deployment.</p>
            <h2>Pratinjau pencarian</h2>
            <p>Simulasi berdasarkan pengaturan tersimpan; hasil aktual mesin pencari dapat berbeda.</p>
            <div class="seo-snippet">
                <span>{{ $defaults['site_name'] }}</span>
                <span>{{ route('portfolio.index') }}</span>
                <strong>{{ $defaults['title'] }}</strong>
                <p>{{ $defaults['description'] }}</p>
            </div>
            <h2>Pratinjau berbagi</h2>
            <div class="seo-snippet">
                @if($defaults['cover'])
                    <img class="seo-cover" src="{{ route('seo.image', ['image'=>'cover','v'=>pathinfo($defaults['cover'], PATHINFO_FILENAME)]) }}" alt="Cover portofolio tersimpan">
                @else
                    <div class="seo-cover-placeholder">Belum ada cover</div>
                @endif
                <span>{{ $defaults['site_name'] }}</span>
                <strong>{{ $defaults['title'] }}</strong>
                <p>{{ $defaults['description'] }}</p>
            </div>
        </section>
    </div>
@endsection
