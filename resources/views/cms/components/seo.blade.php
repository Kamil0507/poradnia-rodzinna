{{-- Metadane strony. Wszystko pochodzi z SeoBuilder, tu tylko wypisujemy. --}}
<title>{{ $seo->title }}</title>

@if ($seo->description)
    <meta name="description" content="{{ $seo->description }}">
@endif

<link rel="canonical" href="{{ $seo->canonical }}">
<meta name="robots" content="{{ $seo->robots }}">

<meta property="og:type" content="{{ $seo->type }}">
<meta property="og:locale" content="{{ $seo->locale }}">
<meta property="og:site_name" content="{{ $seo->siteName }}">
<meta property="og:title" content="{{ $seo->ogTitle }}">
<meta property="og:url" content="{{ $seo->ogUrl }}">

@if ($seo->ogDescription)
    <meta property="og:description" content="{{ $seo->ogDescription }}">
@endif

@if ($seo->ogImage)
    <meta property="og:image" content="{{ $seo->ogImage->fullUrl() }}">

    @if ($seo->ogImage->width)
        <meta property="og:image:width" content="{{ $seo->ogImage->width }}">
    @endif

    @if ($seo->ogImage->height)
        <meta property="og:image:height" content="{{ $seo->ogImage->height }}">
    @endif

    @if ($seo->ogImage->alt !== '')
        <meta property="og:image:alt" content="{{ $seo->ogImage->alt }}">
    @endif
@endif

<meta name="twitter:card" content="{{ $seo->ogImage ? 'summary_large_image' : 'summary' }}">
