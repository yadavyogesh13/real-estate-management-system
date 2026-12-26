<title>{{ $seo['title'] ?? config('app.name') }}</title>

<meta name="description" content="{{ $seo['description'] ?? '' }}">

@if (!empty($seo['keywords']))
    <meta name="keywords" content="{{ $seo['keywords'] }}">
@endif

<meta name="robots" content="{{ $seo['robots'] ?? 'index,follow' }}">

@if (!empty($seo['canonical']))
    <link rel="canonical" href="{{ $seo['canonical'] }}">
@endif

<meta property="og:type" content="{{ $seo['type'] ?? 'website' }}">
<meta property="og:title" content="{{ $seo['title'] ?? config('app.name') }}">
<meta property="og:description" content="{{ $seo['description'] ?? '' }}">

@if (!empty($seo['canonical']))
    <meta property="og:url" content="{{ $seo['canonical'] }}">
@endif

@if (!empty($seo['image']))
    <meta property="og:image" content="{{ $seo['image'] }}">
@endif

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seo['title'] ?? config('app.name') }}">
<meta name="twitter:description" content="{{ $seo['description'] ?? '' }}">

@if (!empty($seo['image']))
    <meta name="twitter:image" content="{{ $seo['image'] }}">
@endif