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
                        ->orWhere('no_hp', 'like', "%{$search}%");
                });
            })
            ->when($status, fn ($q) => $q->where('status_warga', $status))
            ->orderBy('nama_lengkap');

        return Inertia::render('Admin/Penduduk/Index', [
            'penduduk' => $query->paginate(15)->withQueryString(),
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'stats' => [
                'total_penduduk' => Penduduk::count(),
                'total_tetap' => Penduduk::whereIn('status_warga', ['Tetap', 'Lokal'])->count(),
                'total_pendatang' => Penduduk::where('status_warga', 'Pendatang')->count(),
                'total_kk' => Penduduk::whereNotNull('no_kk')->distinct('no_kk')->count('no_kk'),
            ],
        ]);
    }

    public function store(StorePendudukRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('foto_ktp')) {
            $path = $request->file('foto_ktp')->store('ktp', 'public');
            $data['foto_ktp'] = $path;
        }

        Penduduk::create($data);

        return redirect()->back()->with('success', 'Data sensus warga berhasil disimpan.');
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

        $penduduk->update($data);

        return redirect()->back()->with('success', 'Data sensus warga berhasil diperbarui.');
    }

    public function destroy(Penduduk $penduduk): RedirectResponse
    {
        if ($penduduk->foto_ktp && Storage::disk('public')->exists($penduduk->foto_ktp)) {
            Storage::disk('public')->delete($penduduk->foto_ktp);
        }

        $penduduk->delete();

        return redirect()->back()->with('success', 'Data warga berhasil dihapus.');
    }
}
