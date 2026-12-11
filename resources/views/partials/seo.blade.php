{{--
    Blok <head> SEO bersama: title, description, canonical, Open Graph,
    Twitter Card, favicon set, manifest, meta PWA (Safari iOS), dan JSON-LD.

    Override per halaman:
        @section('title', 'Trip Saya')           → "Trip Saya | Itenerary Tata"
        @section('meta_description', '...')
        @section('og_image', asset('...'))
        @section('robots', 'noindex, nofollow')

    Halaman auth/aplikasi/admin/error & seluruh situs non-production otomatis noindex.
--}}
@php
    $siteName = $brand['name'] ?? config('app.name');
    $pageTitle = trim($__env->yieldContent('title'));
    $fullTitle = $pageTitle !== '' ? $pageTitle . ' | ' . $siteName : $siteName . ' | ' . ($brand['tagline'] ?? config('seo.tagline'));
    $metaDescription = \Illuminate\Support\Str::limit(trim($__env->yieldContent('meta_description')) ?: ($brand['description'] ?? config('app.description')), 160, '…');
    $canonical = url()->current();
    $ogImage = trim($__env->yieldContent('og_image')) ?: ($brand['og_image_url'] ?? asset('og-image.png'));

    $noindexRoute = request()->route() && request()->routeIs(...config('seo.noindex_routes', []));
    $robots = trim($__env->yieldContent('robots'))
        ?: (! app()->isProduction() || $noindexRoute ? 'noindex, nofollow' : ($brand['robots'] ?? 'index, follow'));
    $indexable = str_starts_with($robots, 'index');
@endphp

<meta charset="utf-8" />
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover" />
<meta name="theme-color" content="{{ $brand['theme_color'] ?? config('seo.theme_color') }}" />
<meta name="color-scheme" content="light" />
<meta name="format-detection" content="telephone=no" />

<title>{{ $fullTitle }}</title>

<meta name="description" content="{{ $metaDescription }}" />
<meta name="keywords" content="{{ $brand['keywords'] ?? config('seo.keywords') }}" />
<meta name="author" content="{{ $brand['author'] ?? config('seo.author') }}" />
<meta name="robots" content="{{ $robots }}" />
<meta name="referrer" content="strict-origin-when-cross-origin" />
<link rel="canonical" href="{{ $canonical }}" />

@if (! empty($brand['google_verification']))
    <meta name="google-site-verification" content="{{ $brand['google_verification'] }}" />
@endif

{{-- Open Graph --}}
<meta property="og:type" content="website" />
<meta property="og:locale" content="{{ config('seo.locale', 'id_ID') }}" />
<meta property="og:site_name" content="{{ $siteName }}" />
<meta property="og:title" content="{{ $fullTitle }}" />
<meta property="og:description" content="{{ $metaDescription }}" />
<meta property="og:url" content="{{ $canonical }}" />
<meta property="og:image" content="{{ $ogImage }}" />
<meta property="og:image:width" content="1200" />
<meta property="og:image:height" content="630" />
<meta property="og:image:alt" content="{{ $siteName }} — {{ $brand['tagline'] ?? config('seo.tagline') }}" />

{{-- Twitter / X --}}
<meta name="twitter:card" content="summary_large_image" />
<meta name="twitter:title" content="{{ $fullTitle }}" />
<meta name="twitter:description" content="{{ $metaDescription }}" />
<meta name="twitter:image" content="{{ $ogImage }}" />
@if (! empty($brand['twitter']))
    <meta name="twitter:site" content="{{ \Illuminate\Support\Str::start($brand['twitter'], '@') }}" />
@endif

{{-- Favicon & ikon aplikasi --}}
<link rel="icon" href="{{ $brand['favicon_url'] ?? asset('favicon.ico') }}" sizes="48x48" />
<link rel="icon" type="image/svg+xml" href="{{ $brand['favicon_svg_url'] ?? asset('favicon.svg') }}" />
<link rel="icon" type="image/png" sizes="32x32" href="{{ $brand['favicon_png_url'] ?? asset('favicon-32x32.png') }}" />
<link rel="apple-touch-icon" sizes="180x180" href="{{ $brand['apple_icon_url'] ?? asset('apple-touch-icon.png') }}" />
<link rel="manifest" href="{{ $brand['manifest_url'] ?? asset('site.webmanifest') }}" />

{{-- Bisa "Tambahkan ke Layar Utama" di Safari iPhone & tampil seperti aplikasi. --}}
<meta name="application-name" content="{{ $siteName }}" />
<meta name="apple-mobile-web-app-title" content="{{ $brand['short_name'] ?? $siteName }}" />
<meta name="apple-mobile-web-app-capable" content="yes" />
<meta name="mobile-web-app-capable" content="yes" />
<meta name="apple-mobile-web-app-status-bar-style" content="default" />

@if ($indexable)
    <script type="application/ld+json">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => url('/') . '#organization',
                    'name' => $siteName,
                    'url' => url('/'),
                    'logo' => asset('android-chrome-512x512.png'),
                ],
                [
                    '@type' => 'WebSite',
                    '@id' => url('/') . '#website',
                    'name' => $siteName,
                    'url' => url('/'),
                    'inLanguage' => 'id-ID',
                    'publisher' => ['@id' => url('/') . '#organization'],
                ],
                [
                    '@type' => 'WebApplication',
                    'name' => $siteName,
                    'url' => url('/'),
                    'description' => $metaDescription,
                    'applicationCategory' => 'TravelApplication',
                    'operatingSystem' => 'Web, iOS, Android',
                    'offers' => ['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'IDR'],
                ],
            ],
        ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
@endif
