<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Portofolio | Full-stack Developer</title>
    @include('partials.styles')
</head>
<body>
    @include('partials.navbar')
    <main>@yield('content')</main>
    <footer>Portofolio &copy; {{ date('Y') }}
        @foreach($socialLinks as $label => $url)
            @if($url)<a href="{{ $url }}">{{ $label }}</a>
            @else<span title="Tautan belum tersedia">{{ $label }}</span>@endif
        @endforeach
        <a href="#home">Kembali ke atas &uarr;</a>
    </footer>
    @include('partials.interactions')
</body>
</html>
