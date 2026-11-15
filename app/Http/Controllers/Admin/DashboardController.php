<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\KeuanganResource;
use App\Http\Resources\PengaduanResource;
use App\Models\Keuangan;
use App\Models\Penduduk;
use App\Models\Pengaduan;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response|RedirectResponse
    {
        $user = auth()->user();
        if ($user?->isSuperAdmin()) {
            return redirect()->route('admin.super.rts.index');
        }
        $totalPenduduk = Penduduk::count();
        $totalLokal = Penduduk::where('status_warga', 'Lokal')->count();
        $totalPendatang = Penduduk::where('status_warga', 'Pendatang')->count();

        $totalMasuk = (float) Keuangan::where('jenis_transaksi', 'Masuk')->sum('nominal');
        $totalKeluar = (float) Keuangan::where('jenis_transaksi', 'Keluar')->sum('nominal');
        $saldoKas = $totalMasuk - $totalKeluar;

        $aduanMenunggu = Pengaduan::where('status', 'Menunggu')->count();
        $aduanDiproses = Pengaduan::where('status', 'Diproses')->count();
        $aduanSelesai = Pengaduan::where('status', 'Selesai')->count();

        $recentPengaduan = Pengaduan::with('penduduk')->latest()->limit(5)->get();
        $recentKeuangan = Keuangan::latest('tanggal_transaksi')->limit(5)->get();

        return Inertia::render('Admin/Dashboard', [
            'metrics' => [
                'total_penduduk' => $totalPenduduk,
                'total_lokal' => $totalLokal,
                'total_pendatang' => $totalPendatang,
                'total_masuk' => $totalMasuk,
                'total_keluar' => $totalKeluar,
                'saldo_kas' => $saldoKas,
                'saldo_kas_formatted' => 'Rp ' . number_format($saldoKas, 0, ',', '.'),
                'aduan_menunggu' => $aduanMenunggu,
                'aduan_diproses' => $aduanDiproses,
                'aduan_selesai' => $aduanSelesai,
            ],
            'recent_pengaduan' => PengaduanResource::collection($recentPengaduan)->resolve(),
            'recent_keuangan' => KeuanganResource::collection($recentKeuangan)->resolve(),
        ]);
    }
}
