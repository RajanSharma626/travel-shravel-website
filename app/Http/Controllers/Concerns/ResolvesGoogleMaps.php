<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Support\Facades\Http;

trait ResolvesGoogleMaps
{
    /**
     * Resolve Google Maps short links or place links into an embeddable iframe URL.
     */
    protected function convertGoogleMapsToEmbed(?string $rawUrl): array
    {
        $url = trim((string) $rawUrl);
        if ($url === '') {
            return ['embed_url' => null, 'status' => 'empty'];
        }

        if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $url, $matches)) {
            $url = trim($matches[1]);
        }

        if ($this->isEmbeddableGoogleUrl($url)) {
            return ['embed_url' => $url, 'status' => 'embed'];
        }

        $parsed = parse_url($url);
        $host = strtolower($parsed['host'] ?? '');
        $scheme = strtolower($parsed['scheme'] ?? '');

        if (!in_array($scheme, ['http', 'https'], true)) {
            return ['embed_url' => null, 'status' => 'invalid'];
        }

        // Follow short Google Maps share links (maps.app.goo.gl / goo.gl)
        if (in_array($host, ['maps.app.goo.gl', 'goo.gl'], true)) {
            $url = $this->followGoogleShortLink($url);
        }

        $embedUrl = $this->extractEmbedFromGoogleUrl($url);
        if ($embedUrl) {
            return ['embed_url' => $embedUrl, 'resolved_url' => $url, 'status' => 'converted'];
        }

        return ['embed_url' => null, 'resolved_url' => $url, 'status' => 'unembeddable'];
    }

    protected function isEmbeddableGoogleUrl(string $url): bool
    {
        return (bool) preg_match('#^https?://(www\.)?(google\.[a-z.]+|maps\.google\.[a-z.]+)/maps/embed#i', $url)
            || (bool) preg_match('#^https?://(www\.)?(google\.[a-z.]+|maps\.google\.[a-z.]+)/maps\?.*output=embed#i', $url);
    }

    protected function followGoogleShortLink(string $url): string
    {
        $current = $url;
        for ($i = 0; $i < 5; $i++) {
            $parsed = parse_url($current);
            $host = strtolower($parsed['host'] ?? '');
            $scheme = strtolower($parsed['scheme'] ?? '');

            $isAllowedHost = in_array($host, ['maps.app.goo.gl', 'goo.gl'], true)
                || str_ends_with($host, '.google.com')
                || $host === 'google.com'
                || str_starts_with($host, 'maps.google.');

            if (!in_array($scheme, ['http', 'https'], true) || !$isAllowedHost) {
                break;
            }

            try {
                $response = Http::timeout(5)
                    ->withoutRedirecting()
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0'])
                    ->get($current);

                $location = $response->header('Location');
                if (!$location) {
                    break;
                }
                if (str_starts_with($location, '/')) {
                    $location = $scheme . '://' . $host . $location;
                }
                $current = $location;

                if (!in_array(strtolower(parse_url($current, PHP_URL_HOST) ?? ''), ['maps.app.goo.gl', 'goo.gl'], true)) {
                    if (str_contains($current, 'google.') && !str_contains($current, '@') && !str_contains($current, '/place/')) {
                        continue;
                    }
                    break;
                }
            } catch (\Throwable $e) {
                break;
            }
        }

        return $current;
    }

    protected function extractEmbedFromGoogleUrl(string $url): ?string
    {
        if ($this->isEmbeddableGoogleUrl($url)) {
            return $url;
        }

        if (preg_match('/!3d(-?\d+\.\d+)!4d(-?\d+\.\d+)/', $url, $m)) {
            return 'https://maps.google.com/maps?q=' . $m[1] . ',' . $m[2] . '&z=14&output=embed';
        }

        if (preg_match('/@(-?\d+\.\d+),(-?\d+\.\d+)/', $url, $m)) {
            return 'https://maps.google.com/maps?q=' . $m[1] . ',' . $m[2] . '&z=13&output=embed';
        }

        $query = parse_url($url, PHP_URL_QUERY);
        if ($query) {
            parse_str($query, $params);
            $q = $params['q'] ?? $params['query'] ?? null;
            if (!empty($q)) {
                return 'https://maps.google.com/maps?q=' . urlencode((string) $q) . '&z=13&output=embed';
            }
        }

        if (preg_match('#/maps/place/([^/?]+)#i', $url, $m)) {
            $place = urldecode(str_replace('+', ' ', $m[1]));
            if ($place !== '') {
                return 'https://maps.google.com/maps?q=' . urlencode($place) . '&z=13&output=embed';
            }
        }

        return null;
    }
}
