<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\BayarIuranRequest;
use App\Models\IuranWarga;
use App\Models\Penduduk;
use App\Models\TarifIuran;
use App\Services\IuranService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class IuranController extends Controller
{
    public function __construct(
        protected IuranService $iuranService
    ) {}

    public function index(Request $request): Response
    {
        $tahun = (int) $request->input('tahun', date('Y'));
        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status');

        $matrix = $this->iuranService->getMatrixData($tahun, $search ?: null, $status ?: null);
        $tarifList = TarifIuran::orderBy('target_warga')->get();

        return Inertia::render('Admin/Iuran/Index', [
            'matrix' => $matrix,
            'tarifList' => $tarifList,
            'filters' => [
                'tahun' => $tahun,
                'search' => $search,
                'status' => $status,
            ],
            'availableYears' => range((int) date('Y') - 2, (int) date('Y') + 1),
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
            'success' => 'Pembayaran iuran berhasil dicatat dan disinkronkan ke buku kas RT!',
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

        return redirect()->back()->with('success', 'Pembayaran iuran berhasil dibatalkan dan buku kas telah disinkronkan.');
    }

    public function updateTarifWarga(Request $request, Penduduk $penduduk): RedirectResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isSuperAdmin() && $user->rt_id !== $penduduk->rt_id)) {
            abort(403, 'Anda tidak berwenang mengubah tarif iuran warga di luar unit RT Anda.');
        }

        $validated = $request->validate([
            'mode' => ['required', 'string', 'in:auto,kategori,custom'],
            'tarif_iuran_id' => ['nullable', 'required_if:mode,kategori', 'integer', 'exists:tarif_iuran,id'],
            'nominal_iuran_custom' => ['nullable', 'required_if:mode,custom', 'numeric', 'min:0'],
            'catatan_iuran_custom' => ['nullable', 'string', 'max:255'],
            'tahun' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'apply_to_unpaid' => ['nullable', 'boolean'],
        ]);

        $tahun = (int) ($validated['tahun'] ?? date('Y'));
        $this->iuranService->updateTarifWarga($penduduk, $validated, $tahun, $user, $request);

        return redirect()->back()->with('success', "Penetapan iuran untuk {$penduduk->nama_lengkap} berhasil diperbarui.");
    }
}
