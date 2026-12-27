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
use Illuminate\Support\Facades\Cache;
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
     * Endpoint API Verifikasi NIK Warga (Anti-Spam Pengaduan & Proteksi Anti-Scraping).
     * Memastikan hanya warga yang NIK-nya terdaftar di unit RT terkait yang dapat melapor.
     * Dilengkapi proteksi anti-brute-force/scraping via IP lockout dan sanitasi NIK mentah.
     */
    public function checkNik(Request $request, ?Rt $rt = null): JsonResponse
    {
        $ip = $request->ip();

        // 1. Cek apakah IP sedang dalam masa penalti lockout (3x NIK salah)
        if (Cache::has("nik_lockout_{$ip}")) {
            $lockoutUntil = (int) Cache::get("nik_lockout_time_{$ip}", now()->timestamp + 600);
            $secondsRemaining = max(1, $lockoutUntil - now()->timestamp);
            $minutesRemaining = (int) ceil($secondsRemaining / 60);

            return response()->json([
                'valid' => false,
                'message' => "Terlalu banyak percobaan NIK tidak valid. Akses verifikasi dibatasi sementara demi keamanan data warga. Silakan coba kembali dalam {$minutesRemaining} menit.",
            ], 429);
        }

        $request->validate([
            'nik' => ['required', 'string', 'digits:16'],
        ], [
            'nik.required' => 'Nomor Induk Kependudukan (NIK) wajib diisi.',
            'nik.digits' => 'NIK harus berjumlah 16 digit angka.',
        ]);

        $nik = trim((string) $request->input('nik'));
        $rt = $rt ?? ($request->route('rt') instanceof Rt ? $request->route('rt') : (Rt::where('slug', 'rt14')->first() ?? Rt::first()));

        $query = Penduduk::withoutGlobalScopes()->whereNik($nik);

        if ($request->route('rt') && $rt) {
            $query->where('rt_id', $rt->id);
        } elseif ($rt) {
            $query->where(function ($sub) use ($rt) {
                $sub->where('rt_id', $rt->id)->orWhereNull('rt_id');
            });
        }

        $penduduk = $query->first();

        if (! $penduduk) {
            // Catat kegagalan per IP untuk mencegah enumerasi/scraping data warga
            $fails = (int) Cache::get("nik_fails_{$ip}", 0) + 1;
            Cache::put("nik_fails_{$ip}", $fails, now()->addMinutes(15));

            if ($fails >= 3) {
                // Kunci IP selama 10 menit jika gagal 3 kali berturut-turut
                Cache::put("nik_lockout_{$ip}", true, now()->addMinutes(10));
                Cache::put("nik_lockout_time_{$ip}", now()->addMinutes(10)->timestamp, now()->addMinutes(10));
                Cache::forget("nik_fails_{$ip}");

                return response()->json([
                    'valid' => false,
                    'message' => 'Terlalu banyak percobaan NIK tidak valid. Akses verifikasi dibatasi sementara selama 10 menit.',
                ], 429);
            }

            return response()->json([
                'valid' => false,
                'message' => 'Data warga dengan NIK tersebut tidak ditemukan di sistem. Pastikan NIK Anda sesuai data kependudukan RT.',
            ], 404);
        }

        // Reset fail counter jika verifikasi berhasil
        Cache::forget("nik_fails_{$ip}");

        // Cek status validasi warga oleh Ketua RT
        if (in_array($penduduk->status_aktif, ['Menunggu Validasi', 'Menunggu Verifikasi'])) {
            return response()->json([
                'valid' => false,
                'message' => 'Data kependudukan dengan NIK ini saat ini masih dalam proses peninjauan/validasi oleh Ketua RT. Pengaduan baru dapat diajukan setelah disetujui.',
            ], 403);
        }

        if ($penduduk->status_aktif === 'Ditolak') {
            return response()->json([
                'valid' => false,
                'message' => 'Pendaftaran data warga dengan NIK ini belum disetujui oleh Ketua RT. Silakan hubungi pengurus RT setempat.',
            ], 403);
        }

        if ($penduduk->status_aktif === 'Pindah Keluar') {
            return response()->json([
                'valid' => false,
                'message' => 'Data warga dengan NIK ini tercatat telah pindah keluar dari lingkungan RT.',
            ], 403);
        }

        if ($penduduk->status_aktif === 'Meninggal Dunia') {
            return response()->json([
                'valid' => false,
                'message' => 'Data warga dengan NIK ini tercatat telah meninggal dunia.',
            ], 403);
        }

        // Masked NIK untuk privasi tampilan publik (contoh: 347101******0001)
        $maskedNik = strlen($nik) >= 10
            ? substr($nik, 0, 6) . '******' . substr($nik, -4)
            : '******';

        $alamat = $penduduk->alamat_rumah ?? $penduduk->blok_rumah ?? '-';

        return response()->json([
            'valid' => true,
            'message' => 'NIK warga berhasil diverifikasi.',
            'penduduk' => [
                'id' => $penduduk->id,
                'nama_lengkap' => $penduduk->nama_lengkap,
                'nik_masked' => $maskedNik,
                'alamat_rumah' => $alamat,
                'blok_rumah' => $alamat,
            ],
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

        $needle = '%' . mb_strtolower($query) . '%';
        $penduduk = $queryBuilder
            ->whereRaw('LOWER(nama_lengkap) LIKE ?', [$needle])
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
        $rt = $rt ?? ($request->route('rt') instanceof Rt ? $request->route('rt') : (Rt::where('slug', 'rt14')->first() ?? Rt::first()));

        $data = $request->validated();
        if ($rt) {
            $data['rt_id'] = $rt->id;
        }

        // Resolusi penduduk berdasarkan NIK jika penduduk_id belum terisi
        if (empty($data['penduduk_id']) && ! empty($data['nik'])) {
            $pendudukQuery = Penduduk::withoutGlobalScopes()->whereNik($data['nik']);
            if ($rt) {
                $pendudukQuery->where('rt_id', $rt->id);
            }
            $penduduk = $pendudukQuery->first();
            if ($penduduk) {
                if (in_array($penduduk->status_aktif, ['Menunggu Validasi', 'Menunggu Verifikasi', 'Ditolak', 'Pindah Keluar', 'Meninggal Dunia'])) {
                    return redirect()->back()->withErrors(['nik' => 'Data kependudukan tidak aktif atau telah diarsipkan.']);
                }
                $data['penduduk_id'] = $penduduk->id;
            }
        } elseif (! empty($data['penduduk_id']) && empty($data['nik'])) {
            $nik = Penduduk::withoutGlobalScopes()->find($data['penduduk_id'])?->nik;
            if ($nik) {
                $data['nik'] = $nik;
            }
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
