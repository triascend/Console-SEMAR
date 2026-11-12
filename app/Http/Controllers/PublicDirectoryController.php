<?php

namespace App\Http\Controllers;

use App\Models\Rt;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicDirectoryController extends Controller
{
    /**
     * Tampilkan halaman direktori pencarian RT di root (/).
     */
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));

        $rts = Rt::query()
            ->where('status_aktif', true)
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama_rt', 'like', "%{$search}%")
                        ->orWhere('nomor_rt', 'like', "%{$search}%")
                        ->orWhere('nama_lingkungan', 'like', "%{$search}%")
                        ->orWhere('kelurahan', 'like', "%{$search}%")
                        ->orWhere('kecamatan', 'like', "%{$search}%")
                        ->orWhere('kabupaten_kota', 'like', "%{$search}%");
                });
            })
            ->orderBy('nomor_rt')
            ->get()
            ->map(function ($rt) {
                return [
                    'id' => $rt->id,
                    'nama_rt' => $rt->nama_rt,
                    'nomor_rt' => $rt->nomor_rt,
                    'nomor_rw' => $rt->nomor_rw,
                    'nama_lingkungan' => $rt->nama_lingkungan,
                    'kelurahan' => $rt->kelurahan,
                    'kecamatan' => $rt->kecamatan,
                    'kabupaten_kota' => $rt->kabupaten_kota,
                    'slug' => $rt->slug,
                    'logo' => $rt->logo,
                    'modules' => $rt->modules ?? [],
                ];
            });

        return Inertia::render('Public/Directory', [
            'rts' => $rts,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }
}
