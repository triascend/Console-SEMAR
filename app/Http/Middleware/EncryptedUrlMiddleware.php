<?php

namespace App\Http\Middleware;

use App\Support\UrlMasker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class EncryptedUrlMiddleware
{
    /**
     * Dekripsi incoming URL /~<token> sebelum routing Laravel,
     * serta enkripsi outgoing redirect & akses URL langsung di browser.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $rawUri = (string) $request->server('REQUEST_URI', $request->getRequestUri());
        $rawPath = (string) (parse_url($rawUri, PHP_URL_PATH) ?: $request->getPathInfo());

        // 1. Jika request masuk menggunakan URL terenkripsi (/~<token>), dekripsi secara transparan
        if (str_starts_with($rawPath, UrlMasker::PREFIX)) {
            $decodedUri = UrlMasker::decode(substr($rawPath, strlen(UrlMasker::PREFIX)));

            if ($decodedUri === null) {
                throw new NotFoundHttpException();
            }

            $extraQuery = (string) (parse_url($rawUri, PHP_URL_QUERY) ?? '');
            $finalUri = $this->mergeQueryStrings($decodedUri, $extraQuery);

            $this->rewriteRequestUri($request, $finalUri);
        } elseif (
            UrlMasker::isEnabled()
            && $request->isMethod('GET')
            && ! $request->header('X-Inertia')
            && ! $request->expectsJson()
            && ! $request->ajax()
            && UrlMasker::shouldMask($request->getRequestUri())
        ) {
            // 2. Jika user mengetik URL polos langsung di browser (mis. /admin/dashboard), alihkan ke URL terenkripsi
            return new RedirectResponse(UrlMasker::encode($request->getRequestUri()), 302);
        }

        $response = $next($request);

        if (! UrlMasker::isEnabled()) {
            return $response;
        }

        // 3. Enkripsi tujuan RedirectResponse (setelah login, logout, simpan form, dsb.)
        if ($response instanceof RedirectResponse) {
            $maskedTarget = $this->maskTargetUrl($response->getTargetUrl(), $request);
            if ($maskedTarget !== null) {
                $response->setTargetUrl($maskedTarget);
            }
        }

        // 4. Enkripsi header X-Inertia-Location (hard redirect 409 Inertia)
        if ($response->headers->has('X-Inertia-Location')) {
            $inertiaLoc = (string) $response->headers->get('X-Inertia-Location');
            $maskedLoc = $this->maskTargetUrl($inertiaLoc, $request);
            if ($maskedLoc !== null) {
                $response->headers->set('X-Inertia-Location', $maskedLoc);
            }
        }

        return $response;
    }

    /**
     * Gabungkan query string dari dalam token dengan query string tambahan (bila ada).
     */
    private function mergeQueryStrings(string $decodedUri, string $extraQuery): string
    {
        if ($extraQuery === '') {
            return $decodedUri;
        }

        $path = (string) (parse_url($decodedUri, PHP_URL_PATH) ?: '/');
        $baseQuery = (string) (parse_url($decodedUri, PHP_URL_QUERY) ?? '');

        $baseParams = [];
        $extraParams = [];
        if ($baseQuery !== '') {
            parse_str($baseQuery, $baseParams);
        }
        parse_str($extraQuery, $extraParams);

        $merged = array_replace_recursive($baseParams, $extraParams);
        $queryStr = http_build_query($merged);

        return $queryStr !== '' ? "{$path}?{$queryStr}" : $path;
    }

    /**
     * Tulis ulang URI internal pada instance Request tanpa kehilangan headers/body/cookies.
     */
    private function rewriteRequestUri(Request $request, string $targetUri): void
    {
        $realPath = (string) (parse_url($targetUri, PHP_URL_PATH) ?: '/');
        $realQuery = (string) (parse_url($targetUri, PHP_URL_QUERY) ?? '');

        $queryParams = [];
        if ($realQuery !== '') {
            parse_str($realQuery, $queryParams);
        }

        $existingHeaders = $request->headers->all();
        $attributes = $request->attributes->all();
        $attributes['_masked_request'] = true;

        $server = $request->server->all();
        $server['REQUEST_URI'] = $targetUri;
        $server['PATH_INFO'] = $realPath;
        $server['QUERY_STRING'] = $realQuery;
        $server['SCRIPT_NAME'] = '/index.php';
        $server['PHP_SELF'] = '/index.php';

        $request->initialize(
            $queryParams,
            $request->request->all(),
            $attributes,
            $request->cookies->all(),
            $request->files->all(),
            $server,
            $request->getContent()
        );

        $request->headers->replace($existingHeaders);
    }

    /**
     * Enkripsi URL tujuan redirect apabila mengarah ke host internal aplikasi.
     */
    private function maskTargetUrl(string $targetUrl, Request $request): ?string
    {
        $targetUrl = trim($targetUrl);
        if ($targetUrl === '') {
            return null;
        }

        // URL relatif internal
        if (str_starts_with($targetUrl, '/') && ! str_starts_with($targetUrl, '//')) {
            return UrlMasker::shouldMask($targetUrl)
                ? UrlMasker::encode($targetUrl)
                : null;
        }

        // URL absolut: pastikan host sama dengan host aplikasi saat ini
        if (preg_match('#^https?://#i', $targetUrl)) {
            $parts = parse_url($targetUrl);
            if ($parts === false || empty($parts['host'])) {
                return null;
            }

            $targetHost = strtolower($parts['host']);
            $currentHost = strtolower($request->getHost());
            $appHost = strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST));

            if ($targetHost !== $currentHost && ($appHost === '' || $targetHost !== $appHost)) {
                return null;
            }

            $path = $parts['path'] ?? '/';
            $query = isset($parts['query']) && $parts['query'] !== '' ? '?' . $parts['query'] : '';
            $fragment = isset($parts['fragment']) && $parts['fragment'] !== '' ? '#' . $parts['fragment'] : '';
            $relUri = (str_starts_with($path, '/') ? $path : '/' . $path) . $query;

            if (! UrlMasker::shouldMask($relUri)) {
                return null;
            }

            $scheme = $parts['scheme'] ?? $request->getScheme();
            $port = isset($parts['port']) ? ':' . $parts['port'] : '';

            return "{$scheme}://{$parts['host']}{$port}" . UrlMasker::encode($relUri) . $fragment;
        }

        return null;
    }
}
