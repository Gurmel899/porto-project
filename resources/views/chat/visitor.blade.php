<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,follow">
    <title>Live Chat | {{ $profile->name }}</title>
    <style>
        *{box-sizing:border-box}
        :root{color-scheme:dark;--bg:#111315;--fg:#faf7f1;--panel:#1b1e21;--soft:#cbc5bf;--accent:#ffad77;--line:#ffffff26}
        body{margin:0;min-height:100dvh;background:radial-gradient(ellipse at 75% 0%,#d9754224,transparent 55%),var(--bg);color:var(--fg);font:16px/1.5 "Segoe UI",sans-serif}
        .visitor-shell{width:min(100% - 32px,730px);margin:28px auto;display:grid;gap:16px}
        .visitor-heading{display:flex;align-items:center;justify-content:space-between;gap:16px;flex-wrap:wrap}
        .visitor-heading a{color:var(--accent);text-decoration:none}
        .visitor-heading h1{font-size:clamp(24px,5vw,38px);margin:0;letter-spacing:-.03em}
        .visitor-description{color:var(--soft);margin:0}
        .visitor-shell #live-chat{position:static;width:100%;height:min(70dvh,620px);min-height:300px;box-shadow:0 16px 44px #0003}
        .visitor-shell button{border:1px solid var(--line);border-radius:10px;cursor:pointer;font:inherit;font-weight:600}
        .visitor-shell button:disabled{opacity:.6;cursor:wait}
        .visitor-shell :focus-visible{outline:2px solid var(--accent);outline-offset:3px}
        .visitor-note{font-size:13px;color:var(--soft);margin:0}
        @media(max-width:520px){.visitor-shell{margin:15px auto;gap:12px}.visitor-shell #live-chat{height:68dvh}}
    </style>
</head>
<body>
    <main class="visitor-shell">
        <header class="visitor-heading">
            <h1>Live Chat Pengunjung</h1>
            <a href="{{ route('portfolio.index') }}">&larr; Kembali ke portofolio</a>
        </header>
        <p class="visitor-description">Percakapan langsung dengan {{ $profile->name }}. Kirim pesan singkat untuk memulai.</p>
        @include('partials.chat', ['standaloneChat' => true])
        <p class="visitor-note">Jika belum mendapat balasan, Anda dapat kembali ke portofolio dan menggunakan formulir Kirim Pesan Langsung.</p>
    </main>
</body>
</html>
