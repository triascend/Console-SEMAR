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
            'app_branding' => function () {
                return \Illuminate\Support\Facades\Cache::remember('app_branding_settings', 3600, function () {
                    return [
                        'name' => \App\Models\AppSetting::get('app_name', 'SEMAR'),
                        'tagline' => \App\Models\AppSetting::get('app_tagline', 'by Triascend'),
                        'tagline_bottom' => \App\Models\AppSetting::get('app_tagline_bottom', 'SISTEM INFORMASI WARGA'),
                        'logo' => \App\Models\AppSetting::getLogoUrl(),
                    ];
                });
            },
            'flash' => [
                'success' => fn () => $request->session()->get('success'),
                'error' => fn () => $request->session()->get('error'),
                'kwitansi' => fn () => $request->session()->get('kwitansi'),
            ],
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
            'pending_validasi_count' => function () use ($request) {
                $user = $request->user();
                if (! $user) {
                    return 0;
                }

                return \App\Models\Penduduk::withoutGlobalScopes()
                    ->when(! $user->isSuperAdmin() && $user->rt_id, fn ($q) => $q->where('rt_id', $user->rt_id))
                    ->whereIn('status_aktif', ['Menunggu Validasi', 'Menunggu Verifikasi'])
                    ->count();
            },
            'current_rt' => function () use ($request) {
                $user = $request->user();
                if (! $user) {
                    return null;
                }

                $rtId = $user->rt_id;
                $rtName = $user->rt;
                $cacheKey = $rtId ? "rt_profile_{$rtId}" : 'rt_profile_name_' . md5($rtName ?? '');

                return \Illuminate\Support\Facades\Cache::remember($cacheKey, 3600, function () use ($rtId, $rtName) {
                    $rt = null;
                    if ($rtId) {
                        $rt = \App\Models\Rt::find($rtId);
                    } elseif (! empty($rtName)) {
                        $rt = \App\Models\Rt::where('nama_rt', 'like', "%{$rtName}%")->first();
                    }

                    if (! $rt) {
                        return null;
                    }

                    return [
                        'id' => $rt->id,
                        'nama_rt' => $rt->nama_rt,
                        'singkatan' => $rt->singkatan,
                        'nama_rw' => $rt->nama_rw,
                        'nomor_rt' => $rt->nomor_rt,
                        'nomor_rw' => $rt->nomor_rw,
                        'nama_lingkungan' => $rt->nama_lingkungan,
                        'kelurahan' => $rt->kelurahan,
                        'kecamatan' => $rt->kecamatan,
                        'kota' => $rt->kota,
                        'kabupaten_kota' => $rt->kota,
                        'provinsi' => $rt->provinsi,
                        'kode_pos' => $rt->kode_pos,
                        'slug' => $rt->slug,
                        'logo' => $rt->logo,
                    ];
                });
            },
            'active_modules' => fn () => app(\App\Services\ModuleManager::class)->getActiveKeys(),
            'masked_routes' => function () {
                $m = fn (string $path) => \App\Support\UrlMasker::maskIfEnabled($path);

                return [
                    'login' => $m('/login'),
                    'dashboard' => $m('/admin/dashboard'),
                    'penduduk' => $m('/admin/penduduk'),
                    'iuran' => $m('/admin/iuran'),
                    'keuangan' => $m('/admin/keuangan'),
                    'pengaduan' => $m('/admin/pengaduan'),
                    'bank_sampah' => $m('/admin/bank-sampah'),
                    'laporan' => $m('/admin/laporan'),
                    'pengurus' => $m('/admin/pengurus'),
                    'super_rts' => $m('/admin/super/rts'),
                    'super_branding' => $m('/admin/super/branding'),
                    'pengaturan_modul' => $m('/admin/pengaturan/modul'),
                    'directory' => $m('/directory'),
                    'lapor' => $m('/lapor'),
                    'tracking' => $m('/tracking'),
                    'cek_iuran' => $m('/cek-iuran'),
                ];
            },
        ];
    }
}
