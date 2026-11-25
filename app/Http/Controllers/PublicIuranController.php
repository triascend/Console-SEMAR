<?php

namespace App\Http\Controllers;

use App\Models\Rt;
use App\Services\IuranService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicIuranController extends Controller
{
    public function __construct(
        protected IuranService $iuranService
    ) {}

    protected function transformRt(?Rt $rt): ?array
    {
        if (! $rt) {
            return null;
        }

        return [
            'id' => $rt->id,
            'nama_rt' => $rt->nama_rt,
            'nama_rw' => $rt->nama_rw,
            'nomor_rt' => $rt->nomor_rt,
            'nomor_rw' => $rt->nomor_rw,
            'nama_lingkungan' => $rt->nama_lingkungan,
            'kelurahan' => $rt->kelurahan,
            'kecamatan' => $rt->kecamatan,
            'kota' => $rt->kota,
            'kabupaten_kota' => $rt->kota,
            'provinsi' => $rt->provinsi,
            'slug' => $rt->slug,
            'logo' => $rt->logo,
            'status_aktif' => (bool) $rt->status_aktif,
            'modules' => $rt->modules ?? [],
        ];
    }

    public function index(Request $request, ?Rt $rt = null): Response
    {
        $isTenantRoute = (bool) $request->route('rt');
        $rt = $rt ?? Rt::where('slug', 'rt14')->first() ?? Rt::first();

        if ($rt && ! $rt->status_aktif) {
            return Inertia::render('Public/RtInactive', [
                'rt' => $this->transformRt($rt),
            ]);
        }

        if ($rt && ! $rt->isModuleEnabled('iuran')) {
            abort(403, 'Modul Iuran belum diaktifkan untuk RT ini.');
        }

        $tahun = (int) $request->input('tahun', date('Y'));
        $search = trim((string) $request->input('search', ''));

        $matrix = $this->iuranService->getMatrixData(
            $tahun,
            $search ?: null,
            null,
            $isTenantRoute ? $rt?->id : null,
            true // isPublic: hapus no_hp dan data sensitif dari payload publik
        );

        return Inertia::render('Public/CekIuran', [
            'rt' => $this->transformRt($rt),
            'matrix' => $matrix,
            'filters' => [
                'tahun' => $tahun,
                'search' => $search,
            ],
            'availableYears' => range((int) date('Y') - 2, (int) date('Y') + 1),
        ]);
    }
}
