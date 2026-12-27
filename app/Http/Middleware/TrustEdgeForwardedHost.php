<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

class TrustEdgeForwardedHost
{
    /**
     * Pertahankan domain asli (misal semar.cloud / gr14.web.id) saat diteruskan
     * oleh Cloudflare Worker ke container backend (Hugging Face Spaces / Docker).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $forwardedHost = $request->header('X-Semar-Forwarded-Host');

        if ($forwardedHost && preg_match('/^[a-zA-Z0-9.-]+(?::[0-9]+)?$/', $forwardedHost)) {
            $expectedSecret = env('EDGE_PROXY_SECRET');
            if (empty($expectedSecret) || hash_equals((string) $expectedSecret, (string) $request->header('X-Semar-Edge-Secret'))) {
                $request->headers->set('X-Forwarded-Host', $forwardedHost);
                $request->headers->set('X-Forwarded-Proto', 'https');
                $request->headers->set('Host', $forwardedHost);
                URL::forceRootUrl('https://' . $forwardedHost);
                URL::forceScheme('https');
            }
        }

        return $next($request);
    }
}
