{{--
    Link previews, search and answer engines (S22, A22.6). Public website pages
    pass $meta (App\Site\SiteMeta); every other page gets RealPod's defaults.
--}}
@php
    $meta ??= [];
    $metaTitle = $meta['title'] ?? config('app.name');
    $metaDescription = $meta['description'] ?? __('siteDefaults.home.meta.description');
    $metaImage = $meta['image'] ?? url('/og/home.png');
@endphp
<meta name="description" content="{{ $metaDescription }}">
@isset($meta['robots'])
    <meta name="robots" content="{{ $meta['robots'] }}">
@endisset
@isset($meta['canonical'])
    <link rel="canonical" href="{{ $meta['canonical'] }}">
    <meta property="og:url" content="{{ $meta['canonical'] }}">
@endisset
<meta property="og:site_name" content="{{ config('app.name') }}">
<meta property="og:type" content="{{ $meta['type'] ?? 'website' }}">
<meta property="og:title" content="{{ $metaTitle }}">
<meta property="og:description" content="{{ $metaDescription }}">
<meta property="og:image" content="{{ $metaImage }}">
<meta property="og:image:alt" content="{{ $meta['imageAlt'] ?? $metaTitle }}">
@if (str_ends_with(parse_url($metaImage, PHP_URL_PATH) ?? '', '.png') && str_contains($metaImage, '/og/'))
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
@endif
<meta property="og:locale" content="{{ $meta['locale'] ?? 'en_US' }}">
<meta property="og:locale:alternate" content="{{ ($meta['locale'] ?? 'en_US') === 'es_US' ? 'en_US' : 'es_US' }}">
<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $metaTitle }}">
<meta name="twitter:description" content="{{ $metaDescription }}">
<meta name="twitter:image" content="{{ $metaImage }}">
<meta name="theme-color" content="#0B1530">
@isset($meta['jsonLd'])
    <script type="application/ld+json" nonce="{{ Vite::cspNonce() }}">{!! json_encode(['@context' => 'https://schema.org', '@graph' => $meta['jsonLd']], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
@endisset
