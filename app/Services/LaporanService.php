<?php

namespace App\Services;

use App\Models\Keuangan;
use App\Models\Penduduk;
use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanService
{
    public const NAMA_BULAN = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    public function __construct(
        protected IuranService $iuranService
    ) {}

    /**
     * Ambil data Laporan Pertanggungjawaban (LPJ) Kas RT.
     */
    public function getKeuanganLpj(int $tahun, ?int $bulan = null): array
    {
        $query = Keuangan::query()
            ->whereYear('tanggal_transaksi', $tahun)
            ->when($bulan, fn ($q) => $q->whereMonth('tanggal_transaksi', $bulan))
            ->orderBy('tanggal_transaksi', 'asc')
            ->orderBy('id', 'asc');

        $transaksi = $query->get();

        $totalMasuk = (float) $transaksi->where('jenis_transaksi', 'Masuk')->sum('nominal');
        $totalKeluar = (float) $transaksi->where('jenis_transaksi', 'Keluar')->sum('nominal');
        $saldoBersih = $totalMasuk - $totalKeluar;

        // Breakdown per kategori
        $kategoriMasuk = $transaksi->where('jenis_transaksi', 'Masuk')
            ->groupBy('kategori')
            ->map(fn ($group) => (float) $group->sum('nominal'))
            ->toArray();

        $kategoriKeluar = $transaksi->where('jenis_transaksi', 'Keluar')
            ->groupBy('kategori')
            ->map(fn ($group) => (float) $group->sum('nominal'))
            ->toArray();

        $periodeLabel = $bulan
            ? (self::NAMA_BULAN[$bulan] ?? "Bulan {$bulan}") . " {$tahun}"
            : "Tahun {$tahun}";

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'periode_label' => $periodeLabel,
            'total_masuk' => $totalMasuk,
            'total_keluar' => $totalKeluar,
            'saldo_bersih' => $saldoBersih,
            'kategori_masuk' => $kategoriMasuk,
            'kategori_keluar' => $kategoriKeluar,
            'transaksi' => $transaksi,
        ];
    }

    /**
     * Ambil data rekapitulasi iuran warga tahunan.
     */
    public function getIuranRecap(int $tahun, ?string $statusFilter = null): array
    {
        return $this->iuranService->getMatrixData($tahun, null, $statusFilter);
    }

    /**
     * Ambil data demografi buku induk penduduk RT.
     */
    public function getPendudukRecap(?string $statusWarga = null): array
    {
        $all = Penduduk::query()->orderBy('nama_lengkap', 'asc')->get();

        if ($statusWarga === 'Lokal') {
            $statusWarga = 'Tetap';
        }

        $filtered = $statusWarga
            ? $all->whereIn('status_warga', [$statusWarga, $statusWarga === 'Tetap' ? 'Lokal' : $statusWarga])->values()
            : $all;

        $totalTetap = $all->whereIn('status_warga', ['Tetap', 'Lokal'])->count();

        return [
            'total_penduduk' => $all->count(),
            'total_tetap' => $totalTetap,
            'total_lokal' => $totalTetap, // backward compatibility
            'total_pendatang' => $all->where('status_warga', 'Pendatang')->count(),
            'status_filter' => $statusWarga,
            'residents' => $filtered,
        ];
    }

    /**
     * Bersihkan teks dari karakter CSV Formula Injection (=, +, -, @, tab, newline).
     */
    public function sanitizeForCsv(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        $str = (string) $value;
        if ($str === '') {
            return '';
        }

        $dangerousPrefixes = ['=', '+', '-', '@', "\t", "\r"];
        if (in_array($str[0], $dangerousPrefixes, true)) {
            return "'" . $str;
        }

        return $str;
    }

    /**
     * Stream file CSV dengan UTF-8 BOM untuk kompatibilitas penuh Microsoft Excel.
     */
    public function streamCsv(string $filename, array $headers, iterable $rows): StreamedResponse
    {
        $responseHeaders = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return response()->stream(function () use ($headers, $rows) {
            $handle = fopen('php://output', 'w');

            // Write UTF-8 BOM so Excel opens with correct characters
            fwrite($handle, "\xEF\xBB\xBF");

            // Write headers
            fputcsv($handle, $headers);

            // Write rows
            foreach ($rows as $row) {
                $sanitized = array_map([$this, 'sanitizeForCsv'], (array) $row);
                fputcsv($handle, $sanitized);
            }

            fclose($handle);
        }, 200, $responseHeaders);
    }
}
