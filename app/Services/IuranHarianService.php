<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\IuranHarian;
use App\Models\Keuangan;
use App\Models\Penduduk;
use App\Models\TarifIuran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class IuranHarianService
{
    /**
     * Ambil daftar tarif harian default (Tetap & Pendatang) beserta map tarif harian per RT.
     */
    public function getDefaultTarifs(?int $rtId = null): array
    {
        if ($rtId === null && auth()->check() && ! auth()->user()?->isSuperAdmin() && ! empty(auth()->user()?->rt_id)) {
            $rtId = (int) auth()->user()->rt_id;
        }

        $tarifQuery = TarifIuran::withoutGlobalScopes()
            ->when($rtId, fn ($q) => $q->where('rt_id', $rtId))
            ->where('jenis_periode', 'harian');

        $allTarifs = (clone $tarifQuery)->get();

        $tarifTetap = $allTarifs->first(fn ($t) => $t->is_active && in_array($t->target_warga, ['Tetap', 'Lokal'], true))
            ?? TarifIuran::withoutGlobalScopes()->firstOrCreate(
                ['nama_tarif' => 'Iuran Harian Warga Tetap', 'rt_id' => $rtId, 'jenis_periode' => 'harian'],
                ['nominal' => 2000, 'target_warga' => 'Lokal', 'keterangan' => 'Tarif standar harian warga tetap', 'is_active' => true]
            );

        $tarifPendatang = $allTarifs->first(fn ($t) => $t->is_active && $t->target_warga === 'Pendatang')
            ?? TarifIuran::withoutGlobalScopes()->firstOrCreate(
                ['nama_tarif' => 'Iuran Harian Warga Pendatang', 'rt_id' => $rtId, 'jenis_periode' => 'harian'],
                ['nominal' => 3000, 'target_warga' => 'Pendatang', 'keterangan' => 'Tarif standar harian warga pendatang / kos', 'is_active' => true]
            );

        $allById = $allTarifs->keyBy('id')
            ->put($tarifTetap->id, $tarifTetap)
            ->put($tarifPendatang->id, $tarifPendatang);

        return [
            'tetap' => $tarifTetap,
            'pendatang' => $tarifPendatang,
            'all_by_id' => $allById,
        ];
    }

    /**
     * Tentukan tarif & nominal harian efektif seorang warga (Custom > Kategori Tarif Harian > Default Status).
     */
    public function resolveTarifForPenduduk(
        Penduduk $penduduk,
        Collection $tarifsById,
        TarifIuran $tarifTetap,
        TarifIuran $tarifPendatang
    ): array {
        $isPendatang = str_starts_with((string) $penduduk->status_warga, 'Pendatang');
        $fallbackTarif = $isPendatang ? $tarifPendatang : $tarifTetap;
        $assignedTarif = $penduduk->tarif_harian_id ? $tarifsById->get($penduduk->tarif_harian_id) : null;

        if ($penduduk->nominal_harian_custom !== null) {
            return [
                'tarif' => $assignedTarif ?? $fallbackTarif,
                'nominal' => (float) $penduduk->nominal_harian_custom,
                'label' => 'Tarif Custom',
                'mode' => 'custom',
            ];
        }

        if ($assignedTarif) {
            return [
                'tarif' => $assignedTarif,
                'nominal' => (float) $assignedTarif->nominal,
                'label' => $assignedTarif->nama_tarif,
                'mode' => 'kategori',
            ];
        }

        return [
            'tarif' => $fallbackTarif,
            'nominal' => (float) $fallbackTarif->nominal,
            'label' => $isPendatang ? 'Pendatang (Auto)' : 'Tetap (Auto)',
            'mode' => 'auto',
        ];
    }

    /**
     * Simpan penetapan tarif harian custom warga.
     */
    public function updateTarifWarga(
        Penduduk $penduduk,
        array $data,
        User $petugas,
        ?Request $request = null
    ): void {
        DB::transaction(function () use ($penduduk, $data, $petugas, $request) {
            $mode = $data['mode'];

            $updatePayload = match ($mode) {
                'kategori' => [
                    'tarif_harian_id' => $data['tarif_iuran_id'],
                    'nominal_harian_custom' => null,
                    'catatan_harian_custom' => $data['catatan_iuran_custom'] ?? null,
                ],
                'custom' => [
                    'tarif_harian_id' => $data['tarif_iuran_id'] ?? null,
                    'nominal_harian_custom' => $data['nominal_iuran_custom'],
                    'catatan_harian_custom' => $data['catatan_iuran_custom'] ?? null,
                ],
                default => [
                    'tarif_harian_id' => null,
                    'nominal_harian_custom' => null,
                    'catatan_harian_custom' => null,
                ],
            };

            $penduduk->update($updatePayload);

            AuditLog::record(
                'UPDATE_TARIF_HARIAN_WARGA',
                $penduduk,
                "{$petugas->name} mengubah penetapan iuran harian {$penduduk->nama_lengkap} (mode: {$mode})",
                $request
            );
        });
    }

    /**
     * Ambil matriks iuran harian (Sparse Matrix: hanya hari Lunas disimpan di DB, hari Belum Lunas dirender ringan).
     */
    public function getMatrixData(
        int $tahun,
        int $bulan,
        ?string $search = null,
        ?string $statusFilter = null,
        ?int $rtId = null
    ): array {
        if ($rtId === null && auth()->check() && ! auth()->user()?->isSuperAdmin() && ! empty(auth()->user()?->rt_id)) {
            $rtId = (int) auth()->user()->rt_id;
        }

        $bulan = max(1, min(12, $bulan));
        $daysInMonth = Carbon::createFromDate($tahun, $bulan, 1)->daysInMonth;
        $defaults = $this->getDefaultTarifs($rtId);

        // Ambil seluruh warga aktif di RT untuk kalkulasi KPI akurat + pemetaan baris
        $allActivePenduduk = Penduduk::query()
            ->when($rtId, fn ($q) => $q->withoutGlobalScopes()->where('rt_id', $rtId))
            ->where(function ($q) {
                $q->whereNull('status_aktif')->orWhere('status_aktif', 'Aktif');
            })
            ->with(['iuranHarians' => function ($q) use ($tahun, $bulan, $rtId) {
                if ($rtId) {
                    $q->withoutGlobalScopes()->where('rt_id', $rtId);
                }
                $q->where('tahun', $tahun)
                    ->where('bulan', $bulan)
                    ->where('status', 'Lunas')
                    ->orderBy('hari');
            }])
            ->orderBy('nama_lengkap')
            ->get();

        $totalTerkumpulAll = 0.0;
        $totalEstimasiAll = 0.0;
        $totalSlotsAll = $allActivePenduduk->count() * $daysInMonth;
        $countLunasAll = 0;

        $needle = $search !== null && trim($search) !== '' ? mb_strtolower(trim($search)) : null;

        $residents = collect();

        foreach ($allActivePenduduk as $p) {
            $resolvedTarif = $this->resolveTarifForPenduduk(
                $p,
                $defaults['all_by_id'],
                $defaults['tetap'],
                $defaults['pendatang']
            );

            $dailyRate = (float) $resolvedTarif['nominal'];
            $paidMap = [];
            $paidDaysCount = 0;
            $paidNominalSum = 0.0;

            foreach ($p->iuranHarians as $item) {
                $dayNum = (int) $item->hari;
                if ($dayNum < 1 || $dayNum > $daysInMonth) {
                    continue;
                }

                $paidMap[$dayNum] = [
                    'id' => $item->id,
                    'hari' => $dayNum,
                    'tanggal' => $item->tanggal?->format('d M Y'),
                    'nominal' => (float) $item->nominal,
                    'status' => 'Lunas',
                    'metode_pembayaran' => $item->metode_pembayaran,
                    'tanggal_bayar' => $item->tanggal_bayar?->format('d M Y'),
                    'nomor_kwitansi' => $item->nomor_kwitansi,
                ];

                $paidDaysCount++;
                $paidNominalSum += (float) $item->nominal;
            }

            $unpaidDaysCount = max(0, $daysInMonth - $paidDaysCount);
            $residentEstimasi = $paidNominalSum + ($unpaidDaysCount * $dailyRate);

            // Akumulasi KPI keseluruhan RT
            $totalTerkumpulAll += $paidNominalSum;
            $totalEstimasiAll += $residentEstimasi;
            $countLunasAll += $paidDaysCount;

            // Filter pencarian teks (nama / alamat)
            if ($needle !== null) {
                $haystack = mb_strtolower(
                    $p->nama_lengkap . ' ' . ($p->alamat_domisili ?? '') . ' ' . ($p->alamat_rumah ?? '')
                );
                if (! str_contains($haystack, $needle)) {
                    continue;
                }
            }

            // Filter status lunas / tunggakan
            if ($statusFilter === 'semua_lunas' && $paidDaysCount < $daysInMonth) {
                continue;
            }
            if ($statusFilter === 'ada_tunggakan' && $paidDaysCount >= $daysInMonth) {
                continue;
            }

            $residents->push([
                'id' => $p->id,
                'nama_lengkap' => $p->nama_lengkap,
                'status_warga' => $p->status_warga,
                'alamat_rumah' => $p->alamat_domisili ?: $p->alamat_rumah,
                'no_hp' => $p->no_hp,
                'iuran_harian' => (object) $paidMap,
                'total_hari_lunas' => $paidDaysCount,
                'total_nominal_lunas' => $paidNominalSum,
                'tarif_mode' => $resolvedTarif['mode'],
                'tarif_label' => $resolvedTarif['label'],
                'tarif_nominal' => $dailyRate,
                'tarif_iuran_id' => $p->tarif_harian_id,
                'nominal_iuran_custom' => $p->nominal_harian_custom !== null ? (float) $p->nominal_harian_custom : null,
                'catatan_iuran_custom' => $p->catatan_harian_custom,
            ]);
        }

        $persentase = $totalSlotsAll > 0 ? round(($countLunasAll / $totalSlotsAll) * 100, 1) : 0;

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'bulan_nama' => IuranService::NAMA_BULAN[$bulan] ?? 'Bulan',
            'days_in_month' => $daysInMonth,
            'residents' => $residents->values(),
            'stats' => [
                'total_terkumpul' => $totalTerkumpulAll,
                'total_estimasi' => $totalEstimasiAll,
                'total_tunggakan' => max(0, $totalEstimasiAll - $totalTerkumpulAll),
                'persentase_lunas' => $persentase,
            ],
            'nama_bulan' => IuranService::NAMA_BULAN,
        ];
    }

    /**
     * Proses pembayaran 1 atau beberapa tanggal sekaligus dan sinkronkan ke Buku Kas RT.
     */
    public function bayarHarian(
        Penduduk $penduduk,
        array $hariList,
        int $bulan,
        int $tahun,
        string $metode,
        User $petugas,
        ?string $catatan = null
    ): array {
        $daysInMonth = Carbon::createFromDate($tahun, $bulan, 1)->daysInMonth;
        $validDays = collect($hariList)
            ->map(fn ($d) => (int) $d)
            ->filter(fn ($d) => $d >= 1 && $d <= $daysInMonth)
            ->unique()
            ->sort()
            ->values();

        if ($validDays->isEmpty()) {
            throw new \InvalidArgumentException('Pilih minimal satu tanggal yang valid pada bulan tersebut.');
        }

        return DB::transaction(function () use ($penduduk, $validDays, $bulan, $tahun, $metode, $petugas, $catatan) {
            $alreadyPaidDays = IuranHarian::withoutGlobalScopes()
                ->where('penduduk_id', $penduduk->id)
                ->where('tahun', $tahun)
                ->where('bulan', $bulan)
                ->whereIn('hari', $validDays->all())
                ->where('status', 'Lunas')
                ->pluck('hari')
                ->map(fn ($d) => (int) $d)
                ->all();

            $daysToPay = $validDays->reject(fn ($d) => in_array($d, $alreadyPaidDays, true))->values();

            if ($daysToPay->isEmpty()) {
                throw new \InvalidArgumentException('Tanggal yang dipilih sudah tercatat lunas.');
            }

            $defaults = $this->getDefaultTarifs($penduduk->rt_id);
            $resolved = $this->resolveTarifForPenduduk(
                $penduduk,
                $defaults['all_by_id'],
                $defaults['tetap'],
                $defaults['pendatang']
            );

            $dailyNominal = (float) $resolved['nominal'];
            $totalNominal = $dailyNominal * $daysToPay->count();
            $now = Carbon::now();

            $nomorKwitansi = sprintf(
                'KWH-%s-%04d',
                $now->format('ymd'),
                mt_rand(1000, 9999)
            );

            $bulanNama = IuranService::NAMA_BULAN[$bulan] ?? (string) $bulan;
            $hariSummary = $this->formatDayRanges($daysToPay->all());
            $alamat = $penduduk->alamat_domisili ?: ($penduduk->alamat_rumah ?: '-');

            $keuangan = Keuangan::create([
                'rt_id' => $penduduk->rt_id,
                'jenis_transaksi' => 'Masuk',
                'kategori' => 'Iuran Harian Warga',
                'nominal' => $totalNominal,
                'keterangan' => "Iuran Harian a.n. {$penduduk->nama_lengkap} ({$alamat}) Tgl {$hariSummary} {$bulanNama} {$tahun} ({$daysToPay->count()} hari). No Kwitansi: {$nomorKwitansi}",
                'tanggal_transaksi' => $now->toDateString(),
                'user_id' => $petugas->id,
            ]);

            $created = [];
            foreach ($daysToPay as $day) {
                $tanggalStr = sprintf('%04d-%02d-%02d', $tahun, $bulan, $day);
                $created[] = IuranHarian::create([
                    'rt_id' => $penduduk->rt_id,
                    'penduduk_id' => $penduduk->id,
                    'tarif_iuran_id' => $resolved['tarif']->id,
                    'tanggal' => $tanggalStr,
                    'hari' => $day,
                    'bulan' => $bulan,
                    'tahun' => $tahun,
                    'nominal' => $dailyNominal,
                    'status' => 'Lunas',
                    'metode_pembayaran' => $metode,
                    'tanggal_bayar' => $now->toDateString(),
                    'nomor_kwitansi' => $nomorKwitansi,
                    'catatan' => $catatan,
                    'user_id' => $petugas->id,
                    'keuangan_id' => $keuangan->id,
                ]);
            }

            return $created;
        });
    }

    /**
     * Batalkan pembayaran 1 tanggal iuran harian dan sinkronkan Buku Kas RT.
     */
    public function batalBayar(IuranHarian $iuran): void
    {
        DB::transaction(function () use ($iuran) {
            $keuanganId = $iuran->keuangan_id;
            $nominalBatal = (float) $iuran->nominal;

            $iuran->delete();

            if ($keuanganId) {
                $keuangan = Keuangan::withoutGlobalScopes()->find($keuanganId);
                if ($keuangan) {
                    $otherPaidCount = IuranHarian::withoutGlobalScopes()->where('keuangan_id', $keuanganId)->count();
                    if ($otherPaidCount === 0) {
                        $keuangan->delete();
                    } else {
                        $sisaNominal = max(0, (float) $keuangan->nominal - $nominalBatal);
                        if ($sisaNominal <= 0) {
                            $keuangan->delete();
                        } else {
                            $keuangan->update(['nominal' => $sisaNominal]);
                        }
                    }
                }
            }
        });
    }

    /**
     * Hasilkan teks kwitansi resmi WhatsApp untuk pembayaran iuran harian.
     */
    public function generateWhatsAppText(array $iurans, Penduduk $penduduk): string
    {
        if (empty($iurans)) {
            return '';
        }

        $first = $iurans[0];
        $days = collect($iurans)->pluck('hari')->map(fn ($d) => (int) $d)->sort()->values()->all();
        $hariSummary = $this->formatDayRanges($days);
        $bulanNama = IuranService::NAMA_BULAN[(int) $first->bulan] ?? '';
        $total = number_format(collect($iurans)->sum('nominal'), 0, ',', '.');
        $tanggalBayar = $first->tanggal_bayar ? Carbon::parse($first->tanggal_bayar)->format('d F Y') : now()->format('d F Y');
        $metode = $first->metode_pembayaran ?? 'Tunai';
        $petugas = $first->petugas?->name ?? 'Pengurus RT';
        $jumlahHari = count($days);

        return "*KWITANSI IURAN HARIAN WARGA*\n"
            . "----------------------------------------\n"
            . "No. Kwitansi : *{$first->nomor_kwitansi}*\n"
            . "Nama Warga   : *{$penduduk->nama_lengkap}*\n"
            . "Alamat       : {$penduduk->alamat_rumah}\n"
            . "Status Warga : {$penduduk->status_warga}\n"
            . "----------------------------------------\n"
            . "Periode      : Tgl {$hariSummary} {$bulanNama} {$first->tahun} ({$jumlahHari} Hari)\n"
            . "Total Bayar  : *Rp {$total}*\n"
            . "Metode Bayar : {$metode}\n"
            . "Tanggal Bayar: {$tanggalBayar}\n"
            . "Diterima Oleh: {$petugas}\n"
            . "----------------------------------------\n"
            . "Terima kasih atas partisipasi Bapak/Ibu dalam mendukung lingkungan RT kita.";
    }

    /**
     * Format deretan angka tanggal menjadi ringkas (misal [1,2,3,5,7,8,9] -> "1-3, 5, 7-9").
     */
    private function formatDayRanges(array $sortedDays): string
    {
        if (empty($sortedDays)) {
            return '-';
        }

        $ranges = [];
        $start = $sortedDays[0];
        $prev = $sortedDays[0];

        for ($i = 1, $len = count($sortedDays); $i < $len; $i++) {
            $curr = $sortedDays[$i];
            if ($curr === $prev + 1) {
                $prev = $curr;
            } else {
                $ranges[] = $start === $prev ? (string) $start : "{$start}-{$prev}";
                $start = $curr;
                $prev = $curr;
            }
        }
        $ranges[] = $start === $prev ? (string) $start : "{$start}-{$prev}";

        return implode(', ', $ranges);
    }
}
