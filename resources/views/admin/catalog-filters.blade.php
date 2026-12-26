<link rel="stylesheet" href="{{ asset('catalog.css') }}">
<form method="get" action="{{ $action }}" class="card catalog-filters" role="search" aria-label="{{ $label }}">
    <label>Cari
        <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" maxlength="120" placeholder="{{ $placeholder }}">
    </label>
    <label>Status publikasi
        <select name="publication">
            @foreach(['all' => 'Semua status', 'published' => 'Publik', 'draft' => 'Draf', 'archived' => 'Arsip'] as $value => $title)
                <option value="{{ $value }}" @selected(($filters['publication'] ?? 'all') === $value)>{{ $title }}</option>
            @endforeach
        </select>
    </label>
    <div class="catalog-actions">
        <button type="submit" class="primary">Terapkan filter</button>
        <a href="{{ $action }}">Reset</a>
    </div>
</form>
