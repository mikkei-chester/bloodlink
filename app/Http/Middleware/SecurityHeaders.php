<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Outside services pages are allowed to reach: OpenStreetMap map tiles (Leaflet) and its
     * Nominatim place search (new-drive form, Find a Drive). Everything else is this site.
     */
    private const MAP_TILES = 'https://tile.openstreetmap.org https://*.tile.openstreetmap.org';

    private const PLACE_SEARCH = 'https://nominatim.openstreetmap.org';

    /**
     * Headers every page should carry: no MIME sniffing of uploaded files, no framing by
     * other sites (clickjacking), no full addresses leaked to other sites, only this site may
     * ask the browser for a location, HTTPS only once seen over HTTPS, and on HTML pages a
     * Content-Security-Policy that runs only this site's scripts.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $csp = config('security.csp', 'enforce');

        // Made before the page renders, so @vite and every inline <script nonce="..."> carry it.
        if ($csp !== 'off') {
            Vite::useCspNonce();
        }

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'geolocation=(self), camera=(), microphone=(), payment=(), usb=()');
        $response->headers->set('Cross-Origin-Opener-Policy', 'same-origin');
        $response->headers->set('Cross-Origin-Resource-Policy', 'same-origin');
        $response->headers->set('X-Permitted-Cross-Domain-Policies', 'none');

        // The admin side and the sign-in page are never worth a search result (decided 2026-11-22,
        // with the public admin link removed). robots.txt stays empty on purpose: a Disallow line
        // for /admin would list the address for anyone who reads it.
        if ($request->is('admin', 'admin/*', 'login')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($request->isSecure() && config('security.hsts_max_age') > 0) {
            $response->headers->set('Strict-Transport-Security', 'max-age='.config('security.hsts_max_age'));
        }

        if ($this->isHtml($response)) {
            if ($csp !== 'off') {
                $header = $csp === 'report' ? 'Content-Security-Policy-Report-Only' : 'Content-Security-Policy';
                $response->headers->set($header, $this->policy($request, Vite::cspNonce()));
            }

            // Signed-in pages hold personal data: do not keep them in any cache, so the Back
            // button after signing out on a shared computer shows nothing.
            if ($request->user()) {
                $response->headers->set('Cache-Control', 'no-store, private');

                // Tells the service worker (public/sw.js) whose page this is, so the member's own saved
                // pages are deleted if someone else signs in on the same phone. A keyed hash, not the id.
                $response->headers->set('X-BloodLink-Account', substr(hash_hmac('sha256', 'saved-pages:'.$request->user()->getAuthIdentifier(), (string) config('app.key')), 0, 24));
            }
        }

        // Do not advertise the PHP version.
        header_remove('X-Powered-By');

        return $response;
    }

    /**
     * Only HTML gets a policy: a PDF or picture opened in the browser is not a page, and
     * Chrome's PDF viewer stops working under object-src 'none'.
     */
    private function isHtml(Response $response): bool
    {
        $type = (string) $response->headers->get('Content-Type');

        return $type === '' || str_starts_with(strtolower($type), 'text/html');
    }

    private function policy(Request $request, ?string $nonce): string
    {
        $hot = $this->viteDevServer();
        $hotWs = $hot ? preg_replace('#^http#', 'ws', $hot) : '';

        $directives = [
            "default-src 'self'",
            trim("script-src 'self' 'nonce-{$nonce}' {$hot}"),
            // Inline style="" attributes are used throughout the views; styles cannot run code.
            trim("style-src 'self' 'unsafe-inline' {$hot}"),
            "img-src 'self' data: blob: ".self::MAP_TILES,
            trim("font-src 'self' data: {$hot}"),
            trim("connect-src 'self' ".self::PLACE_SEARCH." {$hot} {$hotWs}"),
            "worker-src 'self'",
            "manifest-src 'self'",
            "frame-src 'none'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ];

        if ($request->isSecure()) {
            $directives[] = 'upgrade-insecure-requests';
        }

        return implode('; ', $directives);
    }

    /**
     * While `npm run dev` runs, pages load scripts and styles from the Vite server
     * (public/hot holds its address). Never present on a built site.
     */
    private function viteDevServer(): string
    {
        if (! Vite::isRunningHot()) {
            return '';
        }

        $url = rtrim(trim((string) @file_get_contents(Vite::hotFile())), '/');

        if (! preg_match('#^https?://[^\s;\']+$#', $url)) {
            return '';
        }

        // A policy cannot name an IPv6 address, which Vite on Windows often uses (http://[::1]:5173).
        // Development only, so allow the scheme instead.
        return str_contains($url, '[') ? strtok($url, '/') : $url;
    }
}
