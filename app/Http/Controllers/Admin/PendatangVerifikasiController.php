<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PendaftaranPendatang;
use App\Models\Penduduk;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PendatangVerifikasiController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->query('status');
        $search = $request->query('search');

        $query = PendaftaranPendatang::query()
            ->when($status, fn($q) => $q->where('status', $status))
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama_lengkap', 'like', "%{$search}%")
                        ->orWhere('kode_registrasi', 'like', "%{$search}%")
                        ->orWhere('alamat_domisili_rt14', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('created_at');

        $pendatangs = $query->paginate(15)->withQueryString();

        $stats = [
            'total' => PendaftaranPendatang::count(),
            'menunggu' => PendaftaranPendatang::where('status', 'Menunggu Verifikasi')->count(),
            'diverifikasi' => PendaftaranPendatang::where('status', 'Diverifikasi')->count(),
            'ditolak' => PendaftaranPendatang::where('status', 'Ditolak')->count(),
        ];

        return Inertia::render('Admin/Pendatang/Index', [
            'pendatangs' => $pendatangs,
            'stats' => $stats,
            'filters' => [
                'status' => $status,
                'search' => $search,
            ],
        ]);
    }

    public function verifikasi(Request $request, PendaftaranPendatang $pendatang): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:Diverifikasi,Ditolak',
            'catatan_admin' => 'nullable|string|max:255',
            'sinkron_ke_penduduk' => 'nullable|boolean',
        ]);

        $pendatang->update([
            'status' => $validated['status'],
            'catatan_admin' => $validated['catatan_admin'] ?? null,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        // Jika diverifikasi dan dicentang untuk sinkronisasi ke tabel master penduduk
        if ($validated['status'] === 'Diverifikasi' && ($validated['sinkron_ke_penduduk'] ?? true)) {
            Penduduk::firstOrCreate(
                [
                    'rt_id' => $pendatang->rt_id,
                    'nama_lengkap' => $pendatang->nama_lengkap,
                    'alamat_rumah' => $pendatang->alamat_domisili_rt14,
                ],
                [
                    'nik' => $pendatang->nik,
                    'status_warga' => 'Pendatang',
                    'alamat_domisili' => $pendatang->alamat_domisili_rt14,
                    'alamat_ktp' => $pendatang->alamat_asal,
                    'no_hp' => $pendatang->no_hp,
                    'jenis_kelamin' => $pendatang->jenis_kelamin,
                    'agama' => $pendatang->agama,
                    'pekerjaan' => $pendatang->pekerjaan,
                    'blok_rumah' => $pendatang->blok_rumah,
                ]
            );
        }

        return back()->with('success', 'Status pendaftaran pendatang berhasil diperbarui.');
    }
}

