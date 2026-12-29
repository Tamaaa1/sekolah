@php
    $seoData = $seo ?? \App\Support\SeoMetadata::defaultForRequest($page['props']['settings'] ?? []);
    $isAdminRoute = request()->is('admin', 'admin/*', 'dashboard', 'settings', 'settings/*', 'user/*');
    $fontsHref = $isAdminRoute
        ? 'https://fonts.googleapis.com/css2?family=Newsreader:ital,opsz,wght@0,6..72,400..700;1,6..72,400..700&family=Plus+Jakarta+Sans:ital,wght@0,300..800;1,300..800&family=JetBrains+Mono:wght@400..600&display=swap'
        : 'https://fonts.googleapis.com/css2?family=Newsreader:ital,wght@0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'light') == 'dark'])>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#163038">
        <meta name="format-detection" content="telephone=no">

        {{-- Server-side SEO & Social Metadata (diselaraskan dengan head-key Inertia SeoHead) --}}
        <meta name="title" content="{{ $seoData['title'] }}" data-inertia="meta-title">
        <meta name="description" content="{{ $seoData['description'] }}" data-inertia="meta-description">
        <meta name="keywords" content="{{ $seoData['keywords'] }}" data-inertia="meta-keywords">
        <meta name="author" content="{{ $seoData['author'] }}" data-inertia="meta-author">
        <meta name="robots" content="{{ $seoData['robots'] }}" data-inertia="meta-robots">
        <meta name="googlebot" content="{{ $seoData['robots'] }}" data-inertia="meta-googlebot">
        @if(config('services.google.site_verification'))
            <meta name="google-site-verification" content="{{ config('services.google.site_verification') }}">
        @endif
        <link rel="canonical" href="{{ $seoData['canonical'] }}" data-inertia="link-canonical">

        <meta property="og:type" content="{{ $seoData['ogType'] }}" data-inertia="og:type">
        <meta property="og:url" content="{{ $seoData['canonical'] }}" data-inertia="og:url">
        <meta property="og:title" content="{{ $seoData['title'] }}" data-inertia="og:title">
        <meta property="og:description" content="{{ $seoData['description'] }}" data-inertia="og:description">
        <meta property="og:site_name" content="{{ $seoData['siteName'] }}" data-inertia="og:site_name">
        <meta property="og:locale" content="id_ID" data-inertia="og:locale">
        @if(!empty($seoData['ogImage']))
            <meta property="og:image" content="{{ $seoData['ogImage'] }}" data-inertia="og:image">
        @endif
        @if(($seoData['ogType'] ?? 'website') === 'article' && !empty($seoData['publishedAt']))
            <meta property="article:published_time" content="{{ $seoData['publishedAt'] }}" data-inertia="article:published_time">
        @endif
        @if(($seoData['ogType'] ?? 'website') === 'article' && !empty($seoData['updatedAt']))
            <meta property="article:modified_time" content="{{ $seoData['updatedAt'] }}" data-inertia="article:modified_time">
        @endif
        @if(($seoData['ogType'] ?? 'website') === 'article' && !empty($seoData['author']))
            <meta property="article:author" content="{{ $seoData['author'] }}" data-inertia="article:author">
        @endif

        <meta name="twitter:card" content="summary_large_image" data-inertia="twitter:card">
        <meta name="twitter:url" content="{{ $seoData['canonical'] }}" data-inertia="twitter:url">
        <meta name="twitter:title" content="{{ $seoData['title'] }}" data-inertia="twitter:title">
        <meta name="twitter:description" content="{{ $seoData['description'] }}" data-inertia="twitter:description">
        @if(!empty($seoData['ogImage']))
            <meta name="twitter:image" content="{{ $seoData['ogImage'] }}" data-inertia="twitter:image">
        @endif

        @if(!empty($seoData['jsonLd']))
            <script type="application/ld+json" data-inertia="json-ld">{!! json_encode($seoData['jsonLd'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endif

        {{-- Default theme is Light Mode. Never follow OS/system color scheme; only activate Dark Mode if explicitly selected by user --}}
        <script>
            (function() {
                try {
                    const stored = localStorage.getItem('appearance');
                    if (stored === 'dark') {
                        document.documentElement.classList.add('dark');
                    } else {
                        document.documentElement.classList.remove('dark');
                    }
                } catch (e) {}
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #F6F5F0;
            }

            html.dark {
                background-color: #111417;
            }
        </style>

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="preload" as="style" href="{{ $fontsHref }}">
        <link href="{{ $fontsHref }}" rel="stylesheet" media="print" onload="this.media='all'">
        <noscript><link href="{{ $fontsHref }}" rel="stylesheet"></noscript>

        <link rel="icon" href="/images/logo.png" type="image/png">
        <link rel="apple-touch-icon" href="/images/logo.png">

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ $seoData['title'] }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        @php
            $ssrState = app(\Inertia\Ssr\SsrState::class);
            $ssrResponse = $ssrState->dispatch();
            $pagePayload = $ssrState->page ?? ($page ?? []);
        @endphp
        @if($ssrResponse)
            {!! $ssrResponse->body !!}
        @else
            <script data-page="app" type="application/json">{!! json_encode($pagePayload, JSON_HEX_TAG) !!}</script><div id="app">@if(($pagePayload['component'] ?? '') === 'welcome')@include('partials.welcome-shell', ['props' => $pagePayload['props'] ?? []])@endif</div>
        @endif
    </body>
</html>
