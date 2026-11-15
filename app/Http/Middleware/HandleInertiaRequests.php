<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'auth' => [
                'user' => $request->user() ? array_merge($request->user()->toArray(), [
                    'role' => $request->user()->role ?? 'admin',
                    'permissions' => $request->user()->getAllowedMenus(),
                    'is_super_admin' => $request->user()->isSuperAdmin(),
                    'is_ketua_rt' => $request->user()->isKetuaRT(),
                    'rt' => $request->user()->rt ?? '14',
                    'rt_id' => $request->user()->rt_id,
                ]) : null,
            ],
            'current_rt' => function () use ($request) {
                $user = $request->user();
                if (! $user) {
                    return null;
                }

                $rt = null;
                if ($user->rt_id) {
                    $rt = \App\Models\Rt::find($user->rt_id);
                } elseif (! empty($user->rt)) {
                    $rt = \App\Models\Rt::where('nomor_rt', $user->rt)->first();
                }

                return $rt ? $rt->only([
                    'id', 'nama_rt', 'nomor_rt', 'nomor_rw', 'nama_lingkungan',
                    'kelurahan', 'kecamatan', 'kabupaten_kota', 'provinsi', 'slug', 'logo'
                ]) : null;
            },
            'active_modules' => fn () => app(\App\Services\ModuleManager::class)->getActiveKeys(),
        ];
    }
}
