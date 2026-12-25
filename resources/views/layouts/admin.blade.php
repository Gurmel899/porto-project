<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>@yield('title') | Admin Portofolio</title>
    <link rel="stylesheet" href="{{ asset('admin.css') }}">
    <script src="{{ asset('admin.js') }}" defer></script>
</head>
<body class="{{ auth()->user()?->is_admin ? 'panel' : 'guest' }}">
@if(auth()->user()?->is_admin)
    <dialog id="drawer" aria-label="Navigasi admin"></dialog>
    <aside id="sidebar">
        <button type="button" id="closeMenu">Tutup</button>
        <a class="logo" href="{{ route('admin.dashboard') }}">GS <span>Portofolio</span></a>
        @include('admin.navigation')
        <form method="post" action="{{ route('admin.logout') }}">
            @csrf
            <button>Keluar</button>
        </form>
    </aside>
@endif
<div class="workspace">
    <header>
        @if(auth()->user()?->is_admin)
            <button id="menu" aria-controls="sidebar" aria-expanded="false">Menu</button>
            <span>Admin / @yield('title')</span>
            <a class="owner" href="{{ route('admin.account') }}">{{ auth()->user()->name }}</a>
        @else
            <a href="{{ route('portfolio.index') }}">&larr; Portofolio</a>
        @endif
        <button id="theme" hidden>Ubah tema</button>
    </header>
    <main>
        @if(session('success'))<p role="status">{{ session('success') }}</p>@endif
        @if($errors->any())
            <div role="alert">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif
        @yield('content')
    </main>
</div>
</body>
</html>
