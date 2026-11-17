<?php

namespace App\Support\PublicSite;

/**
 * Untrusted admin-entered URLs on public pages (contract P3-N, §3.1).
 *
 * Vue does not block `javascript:` or `data:` values bound to `:href`, so every stored URL passes through from()
 * before it reaches a payload: only site-relative paths, in-page anchors and absolute http(s) URLs survive.
 */
final class SafeUrl
{
    /**
     * YouTube hosts accepted by youtubeId().
     *
     * @var list<string>
     */
    public const array YOUTUBE_HOSTS = ['youtube.com', 'www.youtube.com', 'm.youtube.com', 'youtu.be'];

    /**
     * The URL when it is safe to link to, else null: a site-relative path starting with `/` (not `//`), an anchor
     * starting with `#`, or an absolute `http`/`https` URL with a host. Whitespace, control characters and
     * backslashes are refused anywhere (browsers normalise them into other schemes or hosts).
     */
    public static function from(?string $url): ?string
    {
        if ($url === null) {
            return null;
        }

        $url = trim($url);

        if ($url === '' || preg_match('/[\x00-\x20\x7F\\\\]/u', $url) === 1 || preg_match('/\p{Z}|\p{C}/u', $url) === 1) {
            return null;
        }

        if (str_starts_with($url, '#')) {
            return $url;
        }

        if (str_starts_with($url, '/')) {
            return str_starts_with($url, '//') ? null : $url;
        }

        $parts = parse_url($url);

        if (! is_array($parts) || ! isset($parts['scheme'], $parts['host']) || $parts['host'] === '') {
            return null;
        }

        if (! in_array(strtolower($parts['scheme']), ['http', 'https'], true)) {
            return null;
        }

        // `http:evil.test` or `https:/evil` parse oddly; require the authority marker right after the scheme.
        if (! preg_match('#^https?://#i', $url)) {
            return null;
        }

        return $url;
    }

    /**
     * The 11-character video id of a YouTube watch, short, embed or shorts URL, else null.
     */
    public static function youtubeId(?string $url): ?string
    {
        $url = self::from($url);

        if ($url === null || ! str_starts_with(strtolower($url), 'http')) {
            return null;
        }

        $parts = parse_url($url);
        $host = strtolower((string) ($parts['host'] ?? ''));

        if (! in_array($host, self::YOUTUBE_HOSTS, true)) {
            return null;
        }

        $path = (string) ($parts['path'] ?? '');
        $candidate = null;

        if ($host === 'youtu.be') {
            $candidate = explode('/', ltrim($path, '/'))[0];
        } elseif ($path === '/watch') {
            parse_str((string) ($parts['query'] ?? ''), $query);
            $candidate = is_string($query['v'] ?? null) ? $query['v'] : null;
        } elseif (preg_match('#^/(?:embed|shorts|live)/([^/?]+)#', $path, $matches) === 1) {
            $candidate = $matches[1];
        }

        return is_string($candidate) && preg_match('/^[A-Za-z0-9_-]{11}$/', $candidate) === 1 ? $candidate : null;
    }
}
