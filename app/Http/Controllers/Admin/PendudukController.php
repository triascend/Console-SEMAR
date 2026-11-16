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

        // Perhitungan Total KK (Unik No KK + Kepala Keluarga mandiri)
        $totalKkWithNoKk = Penduduk::whereNotNull('no_kk')
            ->where('no_kk', '!=', '')
            ->where('status_aktif', '!=', 'Menunggu Validasi')
            ->distinct('no_kk')
            ->count('no_kk');

        $totalKkWithoutNoKk = Penduduk::where(function ($q) {
                $q->whereNull('no_kk')->orWhere('no_kk', '');
            })
            ->where('hubungan_keluarga', 'Kepala Keluarga')
            ->where('status_aktif', '!=', 'Menunggu Validasi')
            ->count();

        $totalKk = $totalKkWithNoKk + $totalKkWithoutNoKk;

        return Inertia::render('Admin/Penduduk/Index', [
            'penduduk' => $query->paginate(15)->withQueryString(),
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'stats' => [
                'total_penduduk' => Penduduk::where('status_aktif', '!=', 'Menunggu Validasi')->count(),
                'total_tetap' => Penduduk::whereIn('status_warga', ['Tetap', 'Lokal'])->where('status_aktif', '!=', 'Menunggu Validasi')->count(),
                'total_pendatang' => Penduduk::where('status_warga', 'Pendatang')->where('status_aktif', '!=', 'Menunggu Validasi')->count(),
                'total_kk' => $totalKk > 0 ? $totalKk : Penduduk::whereNotNull('no_kk')->distinct('no_kk')->count('no_kk'),
                'total_menunggu_validasi' => Penduduk::where('status_aktif', 'Menunggu Validasi')->count(),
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
