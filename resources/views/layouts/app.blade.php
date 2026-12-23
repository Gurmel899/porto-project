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
    <div class="shell">
        <main>@yield('content')</main>
    </div>
    @include('partials.footer')
    @include('partials.interactions')
    @include('partials.motion')
</body>
</html>
