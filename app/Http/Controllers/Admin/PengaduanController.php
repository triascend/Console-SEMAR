<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\UpdatePengaduanStatusRequest;
use App\Http\Resources\PengaduanResource;
use App\Models\Pengaduan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PengaduanController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->input('status');
        $search = trim((string) $request->input('search', ''));

        $rawCounts = Pengaduan::selectRaw("
            COUNT(*) as semua,
            COUNT(CASE WHEN status = 'Menunggu' THEN 1 END) as menunggu,
            COUNT(CASE WHEN status = 'Diproses' THEN 1 END) as diproses,
            COUNT(CASE WHEN status = 'Selesai' THEN 1 END) as selesai,
            COUNT(CASE WHEN status = 'Ditolak' THEN 1 END) as ditolak
        ")->first();

        $counts = [
            'semua' => (int) ($rawCounts->semua ?? 0),
            'menunggu' => (int) ($rawCounts->menunggu ?? 0),
            'diproses' => (int) ($rawCounts->diproses ?? 0),
            'selesai' => (int) ($rawCounts->selesai ?? 0),
            'ditolak' => (int) ($rawCounts->ditolak ?? 0),
        ];

        $query = Pengaduan::with('penduduk')
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('tracking_id', 'like', "%{$search}%")
                        ->orWhere('judul_laporan', 'like', "%{$search}%")
                        ->orWhereHas('penduduk', fn ($p) => $p->where('nama_lengkap', 'like', "%{$search}%"));
                });
            })
            ->latest();

        return Inertia::render('Admin/Pengaduan/Index', [
            'pengaduan' => PengaduanResource::collection($query->paginate(12)->withQueryString()),
            'counts' => $counts,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    public function updateStatus(UpdatePengaduanStatusRequest $request, Pengaduan $pengaduan): RedirectResponse
    {
        $pengaduan->update($request->validated());

        return redirect()->back()->with('success', "Status pengaduan [{$pengaduan->tracking_id}] berhasil diperbarui.");
    }

    public function destroy(Pengaduan $pengaduan): RedirectResponse
    {
        $pengaduan->delete();

        return redirect()->back()->with('success', 'Laporan pengaduan berhasil dihapus.');
    }
}
