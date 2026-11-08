<?php

namespace App\Http\Controllers;

use App\Http\Requests\LaporRequest;
use App\Http\Resources\PendudukAutocompleteResource;
use App\Http\Resources\PengaduanResource;
use App\Models\Penduduk;
use App\Models\Pengaduan;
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
     * Tampilkan halaman portal lapor aduan.
     */
    public function index(): Response
    {
        return Inertia::render('Public/Lapor');
    }

    /**
     * Endpoint API Autocomplete nama warga (Public).
     * Dibatasi hanya mengembalikan data nama & blok rumah (menjaga privasi nomor HP).
     */
    public function searchPenduduk(Request $request): JsonResponse
    {
        $query = trim((string) $request->input('q', ''));

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $penduduk = Penduduk::query()
            ->where('nama_lengkap', 'like', "%{$query}%")
            ->orderBy('nama_lengkap')
            ->limit(10)
            ->get();

        return response()->json(PendudukAutocompleteResource::collection($penduduk));
    }

    /**
     * Submit pengaduan warga.
     */
    public function store(LaporRequest $request): RedirectResponse
    {
        $pengaduan = $this->pengaduanService->createComplaint(
            $request->validated(),
            $request->file('foto_bukti')
        );

        return redirect()->route('public.tracking.show', $pengaduan->tracking_id)
            ->with('success', 'Laporan berhasil dikirim! Simpan Tracking ID Anda untuk memantau status tindak lanjut.');
    }

    /**
     * Tampilkan halaman pencarian resi pelacakan.
     */
    public function trackingIndex(): Response
    {
        return Inertia::render('Public/Tracking', [
            'pengaduan' => null,
            'searchQuery' => '',
        ]);
    }

    /**
     * Tampilkan detail status pelacakan berdasarkan tracking_id.
     */
    public function trackingShow(string $tracking_id): Response
    {
        $pengaduan = Pengaduan::with('penduduk')
            ->where('tracking_id', strtoupper(trim($tracking_id)))
            ->first();

        return Inertia::render('Public/Tracking', [
            'pengaduan' => $pengaduan ? (new PengaduanResource($pengaduan))->resolve() : null,
            'searchQuery' => strtoupper(trim($tracking_id)),
            'notFound' => is_null($pengaduan),
        ]);
    }
}
