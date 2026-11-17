<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePendudukRequest;
use App\Http\Requests\UpdatePendudukRequest;
use App\Models\Penduduk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PendudukController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $isKetua = $user && ($user->isSuperAdmin() || $user->isKetuaRT());

        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status');

        if ($status === 'Lokal') {
            $status = 'Tetap';
        }

        $query = Penduduk::query()
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('nik', 'like', "%{$search}%")
                        ->orWhere('no_kk', 'like', "%{$search}%")
                        ->orWhere('alamat_domisili', 'like', "%{$search}%")
                        ->orWhere('alamat_ktp', 'like', "%{$search}%")
                        ->orWhere('alamat_rumah', 'like', "%{$search}%")
                        ->orWhere('nama_pemilik_hunian', 'like', "%{$search}%")
                        ->orWhere('no_hp', 'like', "%{$search}%");
                });
            })
            ->when($status, function ($q) use ($status) {
                if ($status === 'Menunggu Validasi') {
                    $q->where('status_aktif', 'Menunggu Validasi');
                } else {
                    $q->where('status_warga', $status)
                        ->where('status_aktif', '!=', 'Menunggu Validasi');
                }
            })
            ->orderByRaw("CASE WHEN status_aktif = 'Menunggu Validasi' THEN 0 ELSE 1 END")
            ->orderBy('nama_lengkap');

        // Perhitungan Total KK & Statistik Penduduk dalam 1 query agregasi efisien
        $statsRow = Penduduk::selectRaw("
            COUNT(CASE WHEN status_aktif != 'Menunggu Validasi' THEN 1 END) as total_penduduk,
            COUNT(CASE WHEN status_aktif != 'Menunggu Validasi' AND status_warga IN ('Tetap', 'Lokal') THEN 1 END) as total_tetap,
            COUNT(CASE WHEN status_aktif != 'Menunggu Validasi' AND status_warga = 'Pendatang' THEN 1 END) as total_pendatang,
            COUNT(CASE WHEN status_aktif = 'Menunggu Validasi' THEN 1 END) as total_menunggu_validasi,
            COUNT(DISTINCT CASE WHEN status_aktif != 'Menunggu Validasi' AND no_kk IS NOT NULL AND TRIM(no_kk) != '' THEN no_kk END) as kk_with_no,
            COUNT(CASE WHEN status_aktif != 'Menunggu Validasi' AND (no_kk IS NULL OR TRIM(no_kk) = '') AND hubungan_keluarga = 'Kepala Keluarga' THEN 1 END) as kk_without_no,
            COUNT(DISTINCT CASE WHEN no_kk IS NOT NULL AND TRIM(no_kk) != '' THEN no_kk END) as total_kk_fallback
        ")->first();

        $totalKkWithNoKk = (int) ($statsRow->kk_with_no ?? 0);
        $totalKkWithoutNoKk = (int) ($statsRow->kk_without_no ?? 0);
        $totalKk = $totalKkWithNoKk + $totalKkWithoutNoKk;
        $totalKkFallback = (int) ($statsRow->total_kk_fallback ?? 0);

        return Inertia::render('Admin/Penduduk/Index', [
            'penduduk' => $query->paginate(15)->withQueryString(),
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'stats' => [
                'total_penduduk' => (int) ($statsRow->total_penduduk ?? 0),
                'total_tetap' => (int) ($statsRow->total_tetap ?? 0),
                'total_pendatang' => (int) ($statsRow->total_pendatang ?? 0),
                'total_kk' => $totalKk > 0 ? $totalKk : $totalKkFallback,
                'total_menunggu_validasi' => (int) ($statsRow->total_menunggu_validasi ?? 0),
            ],
            'is_ketua_rt' => $isKetua,
        ]);
    }

    public function store(StorePendudukRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $isKetua = $user && ($user->isSuperAdmin() || $user->isKetuaRT());

        // Validasi status warga: Jika diinput Ketua RT -> langsung Aktif, jika Staf/Pengurus -> Menunggu Validasi
        if ($isKetua) {
            $data['status_aktif'] = $data['status_aktif'] ?? 'Aktif';
        } else {
            $data['status_aktif'] = 'Menunggu Validasi';
        }

        if ($request->hasFile('foto_ktp')) {
            $path = $request->file('foto_ktp')->store('ktp', 'public');
            $data['foto_ktp'] = $path;
        }

        if ($request->hasFile('foto_kk')) {
            $path = $request->file('foto_kk')->store('kk', 'public');
            $data['foto_kk'] = $path;
        }

        Penduduk::create($data);

        $msg = $data['status_aktif'] === 'Menunggu Validasi'
            ? 'Data pendaftaran warga baru berhasil diajukan dan sedang menunggu validasi oleh Ketua RT.'
            : 'Data sensus warga berhasil disimpan dan aktif.';

        return redirect()->back()->with('success', $msg);
    }

    public function update(UpdatePendudukRequest $request, Penduduk $penduduk): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('foto_ktp')) {
            if ($penduduk->foto_ktp && Storage::disk('public')->exists($penduduk->foto_ktp)) {
                Storage::disk('public')->delete($penduduk->foto_ktp);
            }

            $path = $request->file('foto_ktp')->store('ktp', 'public');
            $data['foto_ktp'] = $path;
        }

        if ($request->hasFile('foto_kk')) {
            if ($penduduk->foto_kk && Storage::disk('public')->exists($penduduk->foto_kk)) {
                Storage::disk('public')->delete($penduduk->foto_kk);
            }

            $path = $request->file('foto_kk')->store('kk', 'public');
            $data['foto_kk'] = $path;
        }

        $penduduk->update($data);

        return redirect()->back()->with('success', 'Data sensus warga berhasil diperbarui.');
    }

    public function destroy(Penduduk $penduduk): RedirectResponse
    {
        if ($penduduk->foto_ktp && Storage::disk('public')->exists($penduduk->foto_ktp)) {
            Storage::disk('public')->delete($penduduk->foto_ktp);
        }

        if ($penduduk->foto_kk && Storage::disk('public')->exists($penduduk->foto_kk)) {
            Storage::disk('public')->delete($penduduk->foto_kk);
        }

        $penduduk->delete();

        return redirect()->back()->with('success', 'Data warga berhasil dihapus.');
    }

    public function validasi(Request $request, Penduduk $penduduk): RedirectResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isSuperAdmin() && ! $user->isKetuaRT())) {
            abort(403, 'Hanya Ketua RT atau Super Admin yang berwenang memvalidasi pendaftaran warga.');
        }

        $request->validate([
            'action' => ['required', 'string', 'in:setujui,tolak'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        if ($request->input('action') === 'setujui') {
            $penduduk->update([
                'status_aktif' => 'Aktif',
                'catatan' => $request->input('catatan') ?: $penduduk->catatan,
            ]);

            return redirect()->back()->with('success', "Data warga {$penduduk->nama_lengkap} berhasil divalidasi dan resmi aktif.");
        }

        $penduduk->update([
            'status_aktif' => 'Ditolak',
            'catatan' => $request->input('catatan') ?: 'Pendaftaran ditolak oleh Ketua RT.',
        ]);

        return redirect()->back()->with('success', "Pendaftaran warga {$penduduk->nama_lengkap} telah ditolak.");
    }
}
