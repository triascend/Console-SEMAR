<?php

namespace App\Http\Controllers;

use App\Http\Requests\LaporRequest;
use App\Http\Resources\PendudukAutocompleteResource;
use App\Http\Resources\PengaduanResource;
use App\Models\Penduduk;
use App\Models\Pengaduan;
use App\Models\Rt;
use App\Services\PengaduanService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicLaporController extends Controller
{
    public function __construct(
        protected PengaduanService $pengaduanService
    ) {}

    /**
     * Helper untuk mentransformasikan data RT ke format publik yang aman.
     */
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

    /**
     * Tampilkan halaman portal lapor aduan.
     */
    public function index(?Rt $rt = null): Response
    {
        $rt = $rt ?? Rt::where('slug', 'rt14')->first() ?? Rt::first();

        if ($rt && ! $rt->status_aktif) {
            return Inertia::render('Public/RtInactive', [
                'rt' => $this->transformRt($rt),
            ]);
        }

        return Inertia::render('Public/Lapor', [
            'rt' => $this->transformRt($rt),
        ]);
    }

    /**
     * Endpoint API Autocomplete nama warga (Public).
     * Dibatasi hanya mengembalikan data nama & blok rumah (menjaga privasi nomor HP)
     * dan difilter khusus untuk RT yang bersangkutan.
     */
    public function searchPenduduk(Request $request, ?Rt $rt = null): JsonResponse
    {
        $query = trim((string) $request->input('q', ''));

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $rt = $rt ?? Rt::where('slug', 'rt14')->first() ?? Rt::first();

        $queryBuilder = Penduduk::withoutGlobalScopes();
        if ($request->route('rt') && $rt) {
            $queryBuilder->where('rt_id', $rt->id);
        } elseif ($rt) {
            $queryBuilder->where(function ($sub) use ($rt) {
                $sub->where('rt_id', $rt->id)->orWhereNull('rt_id');
            });
        }

        $penduduk = $queryBuilder
            ->where('nama_lengkap', 'like', "%{$query}%")
            ->orderBy('nama_lengkap')
            ->limit(10)
            ->get();

        return response()->json(PendudukAutocompleteResource::collection($penduduk));
    }

    /**
     * Submit pengaduan warga.
     */
    public function store(LaporRequest $request, ?Rt $rt = null): RedirectResponse
    {
        $rt = $rt ?? Rt::where('slug', 'rt14')->first() ?? Rt::first();

        $data = $request->validated();
        if ($rt) {
            $data['rt_id'] = $rt->id;
        }

        $pengaduan = $this->pengaduanService->createComplaint(
            $data,
            $request->file('foto_bukti')
        );

        if ($request->route('rt') && $rt) {
            return redirect()->route('tenant.tracking.show', [
                'rt' => $rt->slug,
                'tracking_id' => $pengaduan->tracking_id,
            ])->with('success', 'Laporan berhasil dikirim! Simpan Tracking ID Anda untuk memantau status tindak lanjut.');
        }

        return redirect()->route('public.tracking.show', $pengaduan->tracking_id)
            ->with('success', 'Laporan berhasil dikirim! Simpan Tracking ID Anda untuk memantau status tindak lanjut.');
    }

    /**
     * Tampilkan halaman pencarian resi pelacakan.
     */
    public function trackingIndex(?Rt $rt = null): Response
    {
        $rt = $rt ?? Rt::where('slug', 'rt14')->first() ?? Rt::first();

        if ($rt && ! $rt->status_aktif) {
            return Inertia::render('Public/RtInactive', [
                'rt' => $this->transformRt($rt),
            ]);
        }

        return Inertia::render('Public/Tracking', [
            'rt' => $this->transformRt($rt),
            'pengaduan' => null,
            'searchQuery' => '',
        ]);
    }

    /**
     * Tampilkan detail status pelacakan berdasarkan tracking_id.
     */
    public function trackingShow(Request $request, ?Rt $rt = null, ?string $tracking_id = null): Response
    {
        $trackingId = $tracking_id ?? $request->route('tracking_id') ?? '';
        $rt = $rt ?? ($request->route('rt') instanceof Rt ? $request->route('rt') : (Rt::where('slug', 'rt14')->first() ?? Rt::first()));

        if ($rt && ! $rt->status_aktif) {
            return Inertia::render('Public/RtInactive', [
                'rt' => $this->transformRt($rt),
            ]);
        }

        $query = Pengaduan::withoutGlobalScopes()
            ->with('penduduk')
            ->where('tracking_id', strtoupper(trim((string) $trackingId)));

        if ($request->route('rt') && $rt) {
            $query->where('rt_id', $rt->id);
        } elseif ($rt) {
            $query->where(function ($sub) use ($rt) {
                $sub->where('rt_id', $rt->id)->orWhereNull('rt_id');
            });
        }

        $pengaduan = $query->first();

        return Inertia::render('Public/Tracking', [
            'rt' => $this->transformRt($rt),
            'pengaduan' => $pengaduan ? (new PengaduanResource($pengaduan))->resolve() : null,
            'searchQuery' => strtoupper(trim((string) $trackingId)),
            'notFound' => is_null($pengaduan),
        ]);
    }
}
