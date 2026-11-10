<?php

namespace App\Http\Middleware;

use App\Services\ModuleManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureModuleEnabled
{
    public function __construct(
        protected ModuleManager $moduleManager
    ) {}

    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next, string $moduleKey): Response
    {
        if (! $this->moduleManager->isEnabled($moduleKey)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => "Modul '{$moduleKey}' sedang nonaktif atau belum termasuk dalam paket lisensi Anda.",
                ], 403);
            }

            abort(403, "Modul '{$moduleKey}' sedang nonaktif atau belum termasuk dalam paket lisensi Anda.");
        }

        return $next($request);
    }
}
