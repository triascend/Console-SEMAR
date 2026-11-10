<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LaporanService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanController extends Controller
{
    public function __construct(
        protected LaporanService $laporanService
    ) {}

    public function index(Request $request): Response
    {
        $tahun = (int) $request->input('tahun', date('Y'));
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        $tab = $request->input('tab', 'keuangan');
        $statusWarga = $request->input('status_warga');

        $keuanganLpj = $this->laporanService->getKeuanganLpj($tahun, $bulan);
        $iuranRecap = $this->laporanService->getIuranRecap($tahun);
        $pendudukRecap = $this->laporanService->getPendudukRecap($statusWarga ?: null);

        return Inertia::render('Admin/Laporan/Index', [
            'keuanganLpj' => $keuanganLpj,
            'iuranRecap' => $iuranRecap,
            'pendudukRecap' => $pendudukRecap,
            'filters' => [
                'tahun' => $tahun,
                'bulan' => $bulan,
                'tab' => $tab,
                'status_warga' => $statusWarga,
            ],
            'availableYears' => range((int) date('Y') - 2, (int) date('Y') + 1),
        ]);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $type = $request->input('type', 'keuangan');
        $tahun = (int) $request->input('tahun', date('Y'));
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;

        if ($type === 'keuangan') {
            $lpj = $this->laporanService->getKeuanganLpj($tahun, $bulan);
            $filename = "laporan-kas-rt-{$tahun}" . ($bulan ? "-bulan-{$bulan}" : '') . '.csv';

            $headers = ['No', 'Tanggal', 'Jenis Transaksi', 'Kategori', 'Pemasukan (Rp)', 'Pengeluaran (Rp)', 'Keterangan'];
            $rows = [];
            $no = 1;

            foreach ($lpj['transaksi'] as $tx) {
                $masuk = $tx->jenis_transaksi === 'Masuk' ? $tx->nominal : 0;
                $keluar = $tx->jenis_transaksi === 'Keluar' ? $tx->nominal : 0;

                $rows[] = [
                    $no++,
                    $tx->tanggal_transaksi?->format('d/m/Y') ?? '-',
                    $tx->jenis_transaksi,
                    $tx->kategori,
                    $masuk,
                    $keluar,
                    $tx->keterangan ?? '-',
                ];
            }

            return $this->laporanService->streamCsv($filename, $headers, $rows);
        }

        if ($type === 'iuran') {
            $recap = $this->laporanService->getIuranRecap($tahun);
            $filename = "rekap-iuran-warga-{$tahun}.csv";

            $headers = [
                'No', 'Nama Warga', 'Status Warga', 'Alamat Rumah', 'No HP',
                'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
                'Total Bulan Lunas', 'Nominal Terkumpul (Rp)'
            ];

            $rows = [];
            $no = 1;

            foreach ($recap['residents'] as $res) {
                $row = [
                    $no++,
                    $res['nama_lengkap'],
                    $res['status_warga'],
                    $res['alamat_rumah'] ?? '-',
                    $res['no_hp'] ?? '-',
                ];

                for ($b = 1; $b <= 12; $b++) {
                    $item = $res['iuran_bulanan'][$b] ?? null;
                    $row[] = ($item && $item['status'] === 'Lunas') ? 'LUNAS' : 'BELUM';
                }

                $row[] = "{$res['total_bulan_lunas']} / 12";
                $row[] = $res['total_nominal_lunas'];

                $rows[] = $row;
            }

            return $this->laporanService->streamCsv($filename, $headers, $rows);
        }

        // Default type === 'penduduk'
        $recap = $this->laporanService->getPendudukRecap($request->input('status_warga'));
        $filename = 'buku-induk-penduduk.csv';

        $headers = ['No', 'Nama Lengkap', 'Status Warga', 'Alamat Rumah', 'No HP / WhatsApp'];
        $rows = [];
        $no = 1;

        foreach ($recap['residents'] as $p) {
            $rows[] = [
                $no++,
                $p->nama_lengkap,
                $p->status_warga,
                $p->alamat_rumah ?? '-',
                $p->no_hp ?? '-',
            ];
        }

        return $this->laporanService->streamCsv($filename, $headers, $rows);
    }

    public function cetak(Request $request)
    {
        $type = $request->input('type', 'keuangan');
        $tahun = (int) $request->input('tahun', date('Y'));
        $bulan = $request->filled('bulan') ? (int) $request->input('bulan') : null;
        $statusWarga = $request->input('status_warga');

        // Pengurus signatories
        $ketua = User::where('jabatan', 'Ketua RT')->first() ?? (object) ['name' => 'Bambang Irawan', 'jabatan' => 'Ketua RT 02'];
        $bendahara = User::where('jabatan', 'Bendahara')->first() ?? (object) ['name' => 'Siti Nurhaliza', 'jabatan' => 'Bendahara RT 02'];

        if ($type === 'iuran') {
            $data = $this->laporanService->getIuranRecap($tahun);
            return view('laporan.iuran', array_merge($data, [
                'ketua' => $ketua,
                'bendahara' => $bendahara,
                'printed_at' => now()->translatedFormat('d F Y, H:i') . ' WIB',
            ]));
        }

        if ($type === 'penduduk') {
            $data = $this->laporanService->getPendudukRecap($statusWarga ?: null);
            return view('laporan.penduduk', array_merge($data, [
                'ketua' => $ketua,
                'bendahara' => $bendahara,
                'printed_at' => now()->translatedFormat('d F Y, H:i') . ' WIB',
            ]));
        }

        // Default: LPJ Keuangan
        $data = $this->laporanService->getKeuanganLpj($tahun, $bulan);
        return view('laporan.keuangan', array_merge($data, [
            'ketua' => $ketua,
            'bendahara' => $bendahara,
            'printed_at' => now()->translatedFormat('d F Y, H:i') . ' WIB',
        ]));
    }
}
