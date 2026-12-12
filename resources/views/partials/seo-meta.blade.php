@php
    $toAbsoluteSeoUrl = static function (?string $path): string {
        $path = trim((string) $path);
        if ($path === '') {
            return '';
        }
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }
        return asset(ltrim($path, '/'));
    };

    $seo = is_array($seoData ?? null) ? $seoData : [];
    $resolvedTitle = trim((string) ($seo['meta_title'] ?? '')) ?: $defaultTitle;
    $resolvedDesc = trim((string) ($seo['meta_description'] ?? '')) ?: \Illuminate\Support\Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags((string) ($defaultDescription ?? '')))), 160);
    $resolvedKeywords = trim((string) ($seo['meta_keywords'] ?? ''));
    $resolvedPageUrl = url()->current();

    $resolvedOgTitle = trim((string) ($seo['og_title'] ?? '')) ?: $resolvedTitle;
    $resolvedOgDesc = trim((string) ($seo['og_description'] ?? '')) ?: $resolvedDesc;
    $resolvedOgType = trim((string) ($seo['og_type'] ?? '')) ?: 'website';
    $resolvedOgImage = $toAbsoluteSeoUrl(trim((string) ($seo['og_image'] ?? '')) ?: ($defaultImage ?? ''));

    $resolvedTwCard = trim((string) ($seo['twitter_card'] ?? '')) ?: 'summary_large_image';
    $resolvedTwTitle = trim((string) ($seo['twitter_title'] ?? '')) ?: $resolvedOgTitle;
    $resolvedTwDesc = trim((string) ($seo['twitter_description'] ?? '')) ?: $resolvedOgDesc;
    $resolvedTwImage = $toAbsoluteSeoUrl(trim((string) ($seo['twitter_image'] ?? '')) ?: $resolvedOgImage);
@endphp

<meta name="title" content="{{ $resolvedTitle }}">
@if ($resolvedDesc !== '')
    <meta name="description" content="{{ $resolvedDesc }}">
@endif
@if ($resolvedKeywords !== '')
    <meta name="keywords" content="{{ $resolvedKeywords }}">
@endif

<meta property="og:title" content="{{ $resolvedOgTitle }}">
@if ($resolvedOgDesc !== '')
    <meta property="og:description" content="{{ $resolvedOgDesc }}">
@endif
<meta property="og:type" content="{{ $resolvedOgType }}">
<meta property="og:url" content="{{ $resolvedPageUrl }}">
@if ($resolvedOgImage !== '')
    <meta property="og:image" content="{{ $resolvedOgImage }}">
@endif

<meta name="twitter:card" content="{{ $resolvedTwCard }}">
<meta name="twitter:title" content="{{ $resolvedTwTitle }}">
@if ($resolvedTwDesc !== '')
    <meta name="twitter:description" content="{{ $resolvedTwDesc }}">
@endif
@if ($resolvedTwImage !== '')
    <meta name="twitter:image" content="{{ $resolvedTwImage }}">
@endif
