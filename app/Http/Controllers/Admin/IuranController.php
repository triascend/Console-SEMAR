<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BayarIuranHarianRequest;
use App\Http\Requests\BayarIuranRequest;
use App\Models\IuranHarian;
use App\Models\IuranWarga;
use App\Models\Penduduk;
use App\Models\TarifIuran;
use App\Services\IuranHarianService;
use App\Services\IuranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IuranController extends Controller
{
    public function __construct(
        protected IuranService $iuranService,
        protected IuranHarianService $iuranHarianService
    ) {}

    public function index(Request $request): Response
    {
        $tab = $request->input('tab') === 'harian' ? 'harian' : 'bulanan';
        $tahun = (int) $request->input('tahun', date('Y'));
        $bulan = max(1, min(12, (int) $request->input('bulan', date('n'))));
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status');

        // Pastikan tarif harian default terinisialisasi agar selalu tampil pada modal Kelola Tarif
        $this->iuranHarianService->getDefaultTarifs();

        $matrix = $tab === 'bulanan'
            ? $this->iuranService->getMatrixData($tahun, $search ?: null, $status ?: null)
            : null;

        $matrixHarian = $tab === 'harian'
            ? $this->iuranHarianService->getMatrixData($tahun, $bulan, $search ?: null, $status ?: null)
            : null;

        $tarifList = TarifIuran::orderBy('jenis_periode')->orderBy('target_warga')->get();

        return Inertia::render('Admin/Iuran/Index', [
            'tab' => $tab,
            'matrix' => $matrix,
            'matrixHarian' => $matrixHarian,
            'tarifList' => $tarifList,
            'filters' => [
                'tab' => $tab,
                'tahun' => $tahun,
                'bulan' => $bulan,
                'search' => $search,
                'status' => $status,
            ],
            'availableYears' => range((int) date('Y') - 2, (int) date('Y') + 1),
            'namaBulan' => IuranService::NAMA_BULAN,
        ]);
    }

    public function bayar(BayarIuranRequest $request): RedirectResponse
    {
        $penduduk = Penduduk::findOrFail($request->validated('penduduk_id'));
        $tahun = (int) $request->validated('tahun');
        $bulanList = $request->validated('bulan');
        $metode = $request->validated('metode_pembayaran');
        $catatan = $request->validated('catatan');

        $paidRecords = $this->iuranService->bayarIuran(
            $penduduk,
            $bulanList,
            $tahun,
            $metode,
            $request->user(),
            $catatan
        );

        $waText = $this->iuranService->generateWhatsAppText($paidRecords, $penduduk);

        return redirect()->back()->with([
            'success' => 'Pembayaran iuran bulanan berhasil dicatat dan disinkronkan ke buku kas RT!',
            'kwitansi' => [
                'no_kwitansi' => $paidRecords[0]->nomor_kwitansi,
                'nama_warga' => $penduduk->nama_lengkap,
                'no_hp' => $penduduk->no_hp,
                'wa_text' => $waText,
            ],
        ]);
    }

    public function bayarHarian(BayarIuranHarianRequest $request): RedirectResponse
    {
        $penduduk = Penduduk::findOrFail($request->validated('penduduk_id'));
        $tahun = (int) $request->validated('tahun');
        $bulan = (int) $request->validated('bulan');
        $hariList = $request->validated('hari');
        $metode = $request->validated('metode_pembayaran');
        $catatan = $request->validated('catatan');

        $paidRecords = $this->iuranHarianService->bayarHarian(
            $penduduk,
            $hariList,
            $bulan,
            $tahun,
            $metode,
            $request->user(),
            $catatan
        );

        $waText = $this->iuranHarianService->generateWhatsAppText($paidRecords, $penduduk);

        return redirect()->back()->with([
            'success' => 'Pembayaran iuran harian berhasil dicatat dan disinkronkan ke buku kas RT!',
            'kwitansi' => [
                'no_kwitansi' => $paidRecords[0]->nomor_kwitansi,
                'nama_warga' => $penduduk->nama_lengkap,
                'no_hp' => $penduduk->no_hp,
                'wa_text' => $waText,
            ],
        ]);
    }

    public function batal(IuranWarga $iuran): RedirectResponse
    {
        $this->iuranService->batalBayar($iuran);

        return redirect()->back()->with('success', 'Pembayaran iuran bulanan berhasil dibatalkan dan buku kas telah disinkronkan.');
    }

    public function batalHarian(IuranHarian $iuran): RedirectResponse
    {
        $this->iuranHarianService->batalBayar($iuran);

        return redirect()->back()->with('success', 'Pembayaran iuran harian berhasil dibatalkan dan buku kas telah disinkronkan.');
    }

    public function updateTarifWarga(Request $request, Penduduk $penduduk): RedirectResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isSuperAdmin() && $user->rt_id !== $penduduk->rt_id)) {
            abort(403, 'Anda tidak berwenang mengubah tarif iuran warga di luar unit RT Anda.');
        }

        $validated = $request->validate([
            'jenis_periode' => ['nullable', 'string', 'in:bulanan,harian'],
            'mode' => ['required', 'string', 'in:auto,kategori,custom'],
            'tarif_iuran_id' => ['nullable', 'required_if:mode,kategori', 'integer', 'exists:tarif_iuran,id'],
            'nominal_iuran_custom' => ['nullable', 'required_if:mode,custom', 'numeric', 'min:0'],
            'catatan_iuran_custom' => ['nullable', 'string', 'max:255'],
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'apply_to_unpaid' => ['nullable', 'boolean'],
        ]);

        $jenisPeriode = $validated['jenis_periode'] ?? 'bulanan';

        if ($jenisPeriode === 'harian') {
            $this->iuranHarianService->updateTarifWarga($penduduk, $validated, $user, $request);
        } else {
            $tahun = (int) ($validated['tahun'] ?? date('Y'));
            $this->iuranService->updateTarifWarga($penduduk, $validated, $tahun, $user, $request);
        }

        return redirect()->back()->with('success', "Penetapan iuran untuk {$penduduk->nama_lengkap} berhasil diperbarui.");
    }
}
