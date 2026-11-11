<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckMenuPermission
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string $menu): Response
    {
        $user = $request->user();

        if (! $user) {
            abort(403, 'Akses ditolak. Silakan login terlebih dahulu.');
        }

        if (! $user->hasPermission($menu)) {
            abort(403, "Akses ditolak. Akun Anda tidak memiliki hak akses untuk menu '{$menu}'.");
        }

        return $next($request);
    }
}
