<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

/**
 * Security headers of every web, panel and API response (Phase 9 contract §7.1, ADR P9-F): a first-party
 * Content-Security-Policy built from `asr.security.csp` (plus the Vite dev server origin in the local environment
 * while `public/hot` exists), framing limited to the same origin, no MIME sniffing, a strict referrer policy, a
 * Permissions-Policy that keeps only the camera (ticket scanner) and a same-origin opener policy. HSTS is sent only in
 * production over HTTPS. A header the response already carries (downloads, exports) is never overwritten.
 */
class SecurityHeaders
{
    /**
     * Directives that may load from the Vite dev server in the local environment.
     *
     * @var list<string>
     */
    private const array VITE_DIRECTIVES = ['script-src', 'style-src', 'img-src', 'font-src', 'connect-src'];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        $headers = [
            'Content-Security-Policy' => $this->contentSecurityPolicy(),
            'X-Frame-Options' => 'SAMEORIGIN',
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(self), microphone=(), geolocation=(), payment=(), usb=()',
            'Cross-Origin-Opener-Policy' => 'same-origin',
        ];

        if (app()->isProduction() && $request->isSecure()) {
            $headers['Strict-Transport-Security'] = 'max-age='.(int) config('asr.security.hsts_max_age', 31536000).'; includeSubDomains';
        }

        foreach ($headers as $name => $value) {
            if ($value !== '' && ! $response->headers->has($name)) {
                $response->headers->set($name, $value);
            }
        }

        return $response;
    }

    /**
     * `directive value; directive value`, from the configuration.
     */
    public function contentSecurityPolicy(): string
    {
        /** @var array<string, string> $directives */
        $directives = (array) config('asr.security.csp', []);
        $viteOrigin = $this->viteDevServerOrigin();

        $parts = [];

        foreach ($directives as $directive => $value) {
            $value = trim((string) $value);

            if ($viteOrigin !== null && in_array($directive, self::VITE_DIRECTIVES, true)) {
                $value .= ' '.$viteOrigin;

                if ($directive === 'connect-src') {
                    $value .= ' '.preg_replace('/^http/', 'ws', $viteOrigin);
                }
            }

            $parts[] = trim($directive.' '.$value);
        }

        return implode('; ', $parts);
    }

    /**
     * The origin of the running Vite dev server (`public/hot`), in the local environment only.
     */
    private function viteDevServerOrigin(): ?string
    {
        if (! app()->environment('local')) {
            return null;
        }

        $hotFile = Vite::hotFile();

        if (! is_file($hotFile)) {
            return null;
        }

        $url = trim((string) file_get_contents($hotFile));
        $parts = parse_url($url);

        if (! is_array($parts) || ! in_array($parts['scheme'] ?? null, ['http', 'https'], true) || ! isset($parts['host'])) {
            return null;
        }

        $host = str_contains($parts['host'], ':') && ! str_starts_with($parts['host'], '[') ? '['.$parts['host'].']' : $parts['host'];

        return $parts['scheme'].'://'.$host.(isset($parts['port']) ? ':'.$parts['port'] : '');
    }
}
