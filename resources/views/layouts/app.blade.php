<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    @include('partials.seo')
    @include('partials.styles')
    @include('partials.contact-styles')
    @if($timeline->isNotEmpty())
        <link rel="stylesheet" href="{{ asset('timeline.css') }}">
        <script defer src="{{ asset('timeline.js') }}"></script>
    @endif
    @if($services->isNotEmpty())
        <link rel="stylesheet" href="{{ asset('services.css') }}">
        <script defer src="{{ asset('services.js') }}"></script>
    @endif
    @if($testimonials->isNotEmpty())
        <link rel="stylesheet" href="{{ asset('testimonials.css') }}">
    @endif
</head>
<body>
    @include('partials.navbar')
    <div class="shell">
        <main>@yield('content')</main>
    </div>
    @include('partials.footer')
    @include('partials.interactions')
    @include('partials.motion')
    @unless(auth()->user()?->is_admin)
        @include('partials.chat')
        <script defer src="{{ asset('portfolio-events.js') }}" data-endpoint="{{ route('portfolio.events') }}" data-token="{{ csrf_token() }}"></script>
    @endunless
</body>
</html>
