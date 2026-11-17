<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreKeuanganRequest;
use App\Http\Resources\KeuanganResource;
use App\Models\Keuangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class KeuanganController extends Controller
{
    public function index(Request $request): Response
    {
        $jenis = $request->input('jenis_transaksi');
        $search = trim((string) $request->input('search', ''));

        $stats = Keuangan::selectRaw("
            COALESCE(SUM(CASE WHEN jenis_transaksi = 'Masuk' THEN nominal ELSE 0 END), 0) as total_masuk,
            COALESCE(SUM(CASE WHEN jenis_transaksi = 'Keluar' THEN nominal ELSE 0 END), 0) as total_keluar
        ")->first();

        $totalMasuk = (float) ($stats->total_masuk ?? 0);
        $totalKeluar = (float) ($stats->total_keluar ?? 0);
        $saldo = $totalMasuk - $totalKeluar;

        $query = Keuangan::with('user')
            ->when($jenis, fn ($q) => $q->where('jenis_transaksi', $jenis))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('kategori', 'like', "%{$search}%")
                        ->orWhere('keterangan', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id');

        return Inertia::render('Admin/Keuangan/Index', [
            'transaksi' => KeuanganResource::collection($query->paginate(15)->withQueryString()),
            'summary' => [
                'total_masuk' => $totalMasuk,
                'total_keluar' => $totalKeluar,
                'saldo' => $saldo,
                'saldo_formatted' => 'Rp ' . number_format($saldo, 0, ',', '.'),
            ],
            'filters' => [
                'jenis_transaksi' => $jenis,
                'search' => $search,
            ],
        ]);
    }

    public function store(StoreKeuanganRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $validated['user_id'] = $request->user()->id;

        Keuangan::create($validated);

        return redirect()->back()->with('success', 'Catatan keuangan kas RT berhasil disimpan.');
    }

    public function destroy(Keuangan $keuangan): RedirectResponse
    {
        $keuangan->delete();

        return redirect()->back()->with('success', 'Catatan transaksi kas berhasil dihapus.');
    }
}
