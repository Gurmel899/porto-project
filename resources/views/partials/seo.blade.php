@php($canonical = \App\Services\PublicSiteUrl::base())
<title>{{ $seo['title'] }}</title>
<meta name="description" content="{{ $seo['description'] }}">
<link rel="canonical" href="{{ $canonical.'/' }}">
<meta property="og:type" content="website">
<meta property="og:locale" content="id_ID">
<meta property="og:url" content="{{ $canonical.'/' }}">
<meta property="og:site_name" content="{{ $seo['site_name'] }}">
<meta property="og:title" content="{{ $seo['title'] }}">
<meta property="og:description" content="{{ $seo['description'] }}">
<meta name="twitter:card" content="{{ $seo['cover'] ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $seo['title'] }}">
<meta name="twitter:description" content="{{ $seo['description'] }}">
@if($seo['favicon'])
    <link rel="icon" type="image/png" href="{{ route('seo.image', ['image'=>'favicon', 'v'=>pathinfo($seo['favicon'], PATHINFO_FILENAME)], false) }}">
@endif
@if($seo['cover'])
    <meta property="og:image" content="{{ $canonical.route('seo.image', ['image'=>'cover', 'v'=>pathinfo($seo['cover'], PATHINFO_FILENAME)], false) }}">
    <meta property="og:image:alt" content="{{ $seo['site_name'] }}">
    <meta name="twitter:image" content="{{ $canonical.route('seo.image', ['image'=>'cover', 'v'=>pathinfo($seo['cover'], PATHINFO_FILENAME)], false) }}">
    <meta name="twitter:image:alt" content="{{ $seo['site_name'] }}">
@endif
