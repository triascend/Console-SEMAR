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
        $pendudukStats = Penduduk::selectRaw("
            COUNT(*) as total,
            COUNT(CASE WHEN status_warga = 'Lokal' THEN 1 END) as lokal,
            COUNT(CASE WHEN status_warga = 'Pendatang' THEN 1 END) as pendatang
        ")->first();

        $totalPenduduk = (int) ($pendudukStats->total ?? 0);
        $totalLokal = (int) ($pendudukStats->lokal ?? 0);
        $totalPendatang = (int) ($pendudukStats->pendatang ?? 0);

        $keuanganStats = Keuangan::selectRaw("
            COALESCE(SUM(CASE WHEN jenis_transaksi = 'Masuk' THEN nominal ELSE 0 END), 0) as total_masuk,
            COALESCE(SUM(CASE WHEN jenis_transaksi = 'Keluar' THEN nominal ELSE 0 END), 0) as total_keluar
        ")->first();

        $totalMasuk = (float) ($keuanganStats->total_masuk ?? 0);
        $totalKeluar = (float) ($keuanganStats->total_keluar ?? 0);
        $saldoKas = $totalMasuk - $totalKeluar;

        $pengaduanStats = Pengaduan::selectRaw("
            COUNT(CASE WHEN status = 'Menunggu' THEN 1 END) as menunggu,
            COUNT(CASE WHEN status = 'Diproses' THEN 1 END) as diproses,
            COUNT(CASE WHEN status = 'Selesai' THEN 1 END) as selesai
        ")->first();

        $aduanMenunggu = (int) ($pengaduanStats->menunggu ?? 0);
        $aduanDiproses = (int) ($pengaduanStats->diproses ?? 0);
        $aduanSelesai = (int) ($pengaduanStats->selesai ?? 0);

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
