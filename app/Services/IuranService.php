<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\IuranWarga;
use App\Models\Keuangan;
use App\Models\Penduduk;
use App\Models\TarifIuran;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class IuranService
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

    /**
     * Pastikan seluruh warga memiliki tagihan 12 bulan untuk tahun bersangkutan.
     */
    public function ensureBillingGenerated(int $tahun, ?int $rtId = null): void
    {
        if ($rtId === null && auth()->check() && ! auth()->user()?->isSuperAdmin() && ! empty(auth()->user()?->rt_id)) {
            $rtId = (int) auth()->user()->rt_id;
        }

        $penduduks = Penduduk::withoutGlobalScopes()
            ->when($rtId, fn ($q) => $q->where('rt_id', $rtId))
            ->where(function ($q) {
                $q->whereNull('status_aktif')->orWhere('status_aktif', 'Aktif');
            })
            ->get();

        if ($penduduks->isEmpty()) {
            return;
        }

        // Ambil tagihan yang sudah ada di database untuk tahun ini (selalu sinkron tanpa bias RtScope)
        $existing = IuranWarga::withoutGlobalScopes()
            ->where('tahun', $tahun)
            ->when($rtId, fn ($q) => $q->where('rt_id', $rtId))
            ->select('penduduk_id', 'bulan')
            ->get()
            ->groupBy('penduduk_id')
            ->map(fn ($group) => $group->pluck('bulan')->toArray())
            ->toArray();

        $missingPenduduks = $penduduks->filter(fn ($p) => count($existing[$p->id] ?? []) < 12);
        if ($missingPenduduks->isEmpty()) {
            return;
        }

        $defaults = $this->getDefaultTarifs($rtId);
        $tarifTetap = $defaults['tetap'];
        $tarifPendatang = $defaults['pendatang'];
        $tarifsById = $defaults['all_by_id'];

        $inserts = [];
        $now = now();
        $columns = array_flip(Schema::getColumnListing('iuran_warga'));
        $hasPeriodeBulan = isset($columns['periode_bulan']);
        $hasPeriodeTahun = isset($columns['periode_tahun']);
        $hasTarifId = isset($columns['tarif_id']);

        foreach ($missingPenduduks as $penduduk) {
            $existingMonths = $existing[$penduduk->id] ?? [];
            $resolved = $this->resolveTarifForPenduduk($penduduk, $tarifsById, $tarifTetap, $tarifPendatang);

            for ($bulan = 1; $bulan <= 12; $bulan++) {
                if (! in_array($bulan, $existingMonths, true)) {
                    $row = [
                        'rt_id' => $penduduk->rt_id ?? $rtId,
                        'penduduk_id' => $penduduk->id,
                        'tarif_iuran_id' => $resolved['tarif']->id,
                        'bulan' => $bulan,
                        'tahun' => $tahun,
                        'nominal' => $resolved['nominal'],
                        'status' => 'Belum Lunas',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];

                    if ($hasPeriodeBulan) {
                        $row['periode_bulan'] = $bulan;
                    }
                    if ($hasPeriodeTahun) {
                        $row['periode_tahun'] = $tahun;
                    }
                    if ($hasTarifId) {
                        $row['tarif_id'] = $resolved['tarif']->id;
                    }

                    $inserts[] = $row;
                }
            }
        }

        if (! empty($inserts)) {
            // Insert chunk to prevent large batch issues
            foreach (array_chunk($inserts, 100) as $chunk) {
                IuranWarga::insert($chunk);
            }
        }
    }

    /**
     * Ambil daftar tarif default (Tetap & Pendatang) beserta map seluruh tarif per RT.
     */
    protected function getDefaultTarifs(?int $rtId = null): array
    {
        $tarifQuery = TarifIuran::query()
            ->where(function ($q) {
                $q->whereNull('jenis_periode')->orWhere('jenis_periode', 'bulanan');
            });
        if ($rtId) {
            $tarifQuery->withoutGlobalScopes()
                ->where('rt_id', $rtId)
                ->where(function ($q) {
                    $q->whereNull('jenis_periode')->orWhere('jenis_periode', 'bulanan');
                });
        }

        $allTarifs = (clone $tarifQuery)->get();

        $tarifTetap = $allTarifs->first(fn ($t) => $t->is_active && in_array($t->target_warga, ['Tetap', 'Lokal'], true))
            ?? TarifIuran::firstOrCreate(
                ['nama_tarif' => 'Iuran Warga Tetap', 'rt_id' => $rtId, 'jenis_periode' => 'bulanan'],
                ['nominal' => 50000, 'target_warga' => 'Tetap', 'is_active' => true]
            );

        $tarifPendatang = $allTarifs->first(fn ($t) => $t->is_active && $t->target_warga === 'Pendatang')
            ?? TarifIuran::firstOrCreate(
                ['nama_tarif' => 'Iuran Warga Pendatang / Kontrak', 'rt_id' => $rtId, 'jenis_periode' => 'bulanan'],
                ['nominal' => 60000, 'target_warga' => 'Pendatang', 'is_active' => true]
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
     * Tentukan tarif & nominal efektif untuk seorang warga (Custom > Kategori Tarif > Default Status).
     */
    public function resolveTarifForPenduduk(
        Penduduk $penduduk,
        Collection $tarifsById,
        TarifIuran $tarifTetap,
        TarifIuran $tarifPendatang
    ): array {
        $isPendatang = str_starts_with((string) $penduduk->status_warga, 'Pendatang');
        $fallbackTarif = $isPendatang ? $tarifPendatang : $tarifTetap;
        $assignedTarif = $penduduk->tarif_iuran_id ? $tarifsById->get($penduduk->tarif_iuran_id) : null;

        if ($penduduk->nominal_iuran_custom !== null) {
            return [
                'tarif' => $assignedTarif ?? $fallbackTarif,
                'nominal' => (float) $penduduk->nominal_iuran_custom,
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
     * Simpan penetapan tarif custom warga dan sinkronkan ke tagihan yang belum lunas.
     */
    public function updateTarifWarga(
        Penduduk $penduduk,
        array $data,
        int $tahun,
        User $petugas,
        ?Request $request = null
    ): void {
        DB::transaction(function () use ($penduduk, $data, $tahun, $petugas, $request) {
            $mode = $data['mode'];

            $updatePayload = match ($mode) {
                'kategori' => [
                    'tarif_iuran_id' => $data['tarif_iuran_id'],
                    'nominal_iuran_custom' => null,
                    'catatan_iuran_custom' => $data['catatan_iuran_custom'] ?? null,
                ],
                'custom' => [
                    'tarif_iuran_id' => $data['tarif_iuran_id'] ?? null,
                    'nominal_iuran_custom' => $data['nominal_iuran_custom'],
                    'catatan_iuran_custom' => $data['catatan_iuran_custom'] ?? null,
                ],
                default => [
                    'tarif_iuran_id' => null,
                    'nominal_iuran_custom' => null,
                    'catatan_iuran_custom' => null,
                ],
            };

            $penduduk->update($updatePayload);
            $penduduk->refresh();

            $applyToUnpaid = $data['apply_to_unpaid'] ?? true;
            if ($applyToUnpaid) {
                $defaults = $this->getDefaultTarifs($penduduk->rt_id);
                $resolved = $this->resolveTarifForPenduduk(
                    $penduduk,
                    $defaults['all_by_id'],
                    $defaults['tetap'],
                    $defaults['pendatang']
                );

                $billUpdate = [
                    'tarif_iuran_id' => $resolved['tarif']->id,
                    'nominal' => $resolved['nominal'],
                    'updated_at' => now(),
                ];
                if (Schema::hasColumn('iuran_warga', 'tarif_id')) {
                    $billUpdate['tarif_id'] = $resolved['tarif']->id;
                }

                IuranWarga::withoutGlobalScopes()
                    ->where('penduduk_id', $penduduk->id)
                    ->where('tahun', $tahun)
                    ->where('status', '!=', 'Lunas')
                    ->update($billUpdate);
            }

            AuditLog::record(
                'UPDATE_TARIF_WARGA',
                $penduduk,
                "{$petugas->name} mengubah penetapan iuran {$penduduk->nama_lengkap} (mode: {$mode})",
                $request
            );
        });
    }

    /**
     * Ambil data matriks iuran per warga lengkap dengan statistik tahunan.
     */
    public function getMatrixData(int $tahun, ?string $search = null, ?string $statusFilter = null, ?int $rtId = null, bool $isPublic = false): array
    {
        $this->ensureBillingGenerated($tahun, $rtId);

        $query = Penduduk::query()
            ->when($rtId, function ($q) use ($rtId) {
                $q->withoutGlobalScopes()->where('rt_id', $rtId);
            })
            ->where(function ($q) {
                $q->whereNull('status_aktif')->orWhere('status_aktif', 'Aktif');
            })
            ->with(['iurans' => function ($q) use ($tahun, $rtId) {
                if ($rtId) {
                    $q->withoutGlobalScopes()->where('rt_id', $rtId);
                }
                $q->where('tahun', $tahun)->orderBy('bulan');
            }])
            ->when($search, function ($q) use ($search) {
                $needle = '%' . mb_strtolower(trim($search)) . '%';
                $q->where(function ($sub) use ($needle) {
                    $sub->whereRaw('LOWER(nama_lengkap) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(COALESCE(alamat_rumah, \'\')) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(COALESCE(alamat_domisili, \'\')) LIKE ?', [$needle]);
                });
            })
            ->orderBy('nama_lengkap');

        $defaults = $this->getDefaultTarifs($rtId);

        $residents = $query->get()->map(function ($p) use ($isPublic, $defaults) {
            $iuranMap = [];
            $totalLunas = 0;
            $totalNominal = 0;

            foreach ($p->iurans as $item) {
                $iuranMap[$item->bulan] = [
                    'id' => $item->id,
                    'bulan' => $item->bulan,
                    'bulan_nama' => self::NAMA_BULAN[$item->bulan],
                    'nominal' => (float) $item->nominal,
                    'status' => $item->status,
                    'metode_pembayaran' => $item->metode_pembayaran,
                    'tanggal_bayar' => $item->tanggal_bayar?->format('d M Y'),
                    'nomor_kwitansi' => $item->nomor_kwitansi,
                ];

                if ($item->status === 'Lunas') {
                    $totalLunas++;
                    $totalNominal += (float) $item->nominal;
                }
            }

            $resolvedTarif = $this->resolveTarifForPenduduk(
                $p,
                $defaults['all_by_id'],
                $defaults['tetap'],
                $defaults['pendatang']
            );

            $residentData = [
                'id' => $p->id,
                'nama_lengkap' => $p->nama_lengkap,
                'status_warga' => $p->status_warga,
                'alamat_rumah' => $p->alamat_domisili ?: $p->alamat_rumah,
                'iuran_bulanan' => $iuranMap,
                'total_bulan_lunas' => $totalLunas,
                'total_nominal_lunas' => $totalNominal,
                'tarif_mode' => $resolvedTarif['mode'],
                'tarif_label' => $resolvedTarif['label'],
                'tarif_nominal' => $resolvedTarif['nominal'],
                'tarif_iuran_id' => $p->tarif_iuran_id,
                'nominal_iuran_custom' => $p->nominal_iuran_custom !== null ? (float) $p->nominal_iuran_custom : null,
                'catatan_iuran_custom' => $p->catatan_iuran_custom,
            ];

            // Sensitif: No HP hanya disertakan untuk keperluan internal pengurus RT, tidak pernah dikirim ke publik
            if (! $isPublic) {
                $residentData['no_hp'] = $p->no_hp;
            }

            return $residentData;
        });

        // Filter status jika diminta (misal: 'semua_lunas' / 'ada_tunggakan')
        if ($statusFilter === 'semua_lunas') {
            $residents = $residents->filter(fn ($r) => $r['total_bulan_lunas'] === 12)->values();
        } elseif ($statusFilter === 'ada_tunggakan') {
            $residents = $residents->filter(fn ($r) => $r['total_bulan_lunas'] < 12)->values();
        }

        // Kalkulasi Statistik Keseluruhan via SQL aggregate (hanya warga aktif)
        $allIuransQuery = IuranWarga::where('tahun', $tahun)
            ->whereHas('penduduk', function ($q) {
                $q->whereNull('status_aktif')->orWhere('status_aktif', 'Aktif');
            });
        if ($rtId) {
            $allIuransQuery->withoutGlobalScopes()->where('rt_id', $rtId);
        }
        $statRow = $allIuransQuery->selectRaw("
            COALESCE(SUM(nominal), 0) as total_estimasi,
            COALESCE(SUM(CASE WHEN status = 'Lunas' THEN nominal ELSE 0 END), 0) as total_terkumpul,
            COUNT(*) as total_slots,
            COUNT(CASE WHEN status = 'Lunas' THEN 1 END) as count_lunas
        ")->first();

        $totalTerkumpul = (float) ($statRow->total_terkumpul ?? 0);
        $totalEstimasi = (float) ($statRow->total_estimasi ?? 0);
        $countLunas = (int) ($statRow->count_lunas ?? 0);
        $totalSlots = (int) ($statRow->total_slots ?? 0);

        $persentase = $totalSlots > 0 ? round(($countLunas / $totalSlots) * 100, 1) : 0;

        return [
            'tahun' => $tahun,
            'residents' => $residents,
            'stats' => [
                'total_terkumpul' => $totalTerkumpul,
                'total_estimasi' => $totalEstimasi,
                'total_tunggakan' => max(0, $totalEstimasi - $totalTerkumpul),
                'persentase_lunas' => $persentase,
            ],
            'nama_bulan' => self::NAMA_BULAN,
        ];
    }

    /**
     * Proses pembayaran 1 atau beberapa bulan sekaligus, lengkap dengan sinkronisasi ke buku kas.
     */
    public function bayarIuran(
        Penduduk $penduduk,
        array $bulanList,
        int $tahun,
        string $metode,
        User $petugas,
        ?string $catatan = null
    ): array {
        $this->ensureBillingGenerated($tahun);

        return DB::transaction(function () use ($penduduk, $bulanList, $tahun, $metode, $petugas, $catatan) {
            $iurans = IuranWarga::where('penduduk_id', $penduduk->id)
                ->where('tahun', $tahun)
                ->whereIn('bulan', $bulanList)
                ->get();

            if ($iurans->isEmpty()) {
                throw new \InvalidArgumentException('Tidak ada data tagihan yang sesuai untuk dibayar.');
            }

            $totalNominal = (float) $iurans->sum('nominal');
            $now = Carbon::now();

            // Generate nomor kwitansi unik resmi
            // Format: KW-{YY}{MM}-{RANDOM4}
            $nomorKwitansi = sprintf(
                'KW-%s%s-%04d',
                $now->format('y'),
                $now->format('m'),
                mt_rand(1000, 9999)
            );

            // Bulan yang dibayarkan dalam string rapi
            $bulanNames = $iurans->map(fn ($i) => self::NAMA_BULAN[$i->bulan])->implode(', ');
            $alamat = $penduduk->alamat_domisili ?: ($penduduk->alamat_rumah ?: '-');

            // Buat transaksi otomatis pada Buku Kas & Keuangan RT
            $keuangan = Keuangan::create([
                'rt_id' => $penduduk->rt_id,
                'jenis_transaksi' => 'Masuk',
                'kategori' => 'Iuran Warga',
                'nominal' => $totalNominal,
                'keterangan' => "Iuran Warga a.n. {$penduduk->nama_lengkap} ({$alamat}) Bulan {$bulanNames} {$tahun}. No Kwitansi: {$nomorKwitansi}",
                'tanggal_transaksi' => $now->toDateString(),
                'user_id' => $petugas->id,
            ]);

            // Update setiap record iuran
            foreach ($iurans as $item) {
                $item->update([
                    'status' => 'Lunas',
                    'metode_pembayaran' => $metode,
                    'tanggal_bayar' => $now->toDateString(),
                    'nomor_kwitansi' => $nomorKwitansi,
                    'catatan' => $catatan,
                    'user_id' => $petugas->id,
                    'keuangan_id' => $keuangan->id,
                ]);
            }

            return $iurans->fresh()->all();
        });
    }

    /**
     * Batalkan pembayaran iuran dan sinkronkan kas RT.
     */
    public function batalBayar(IuranWarga $iuran): void
    {
        DB::transaction(function () use ($iuran) {
            if ($iuran->status !== 'Lunas') {
                return;
            }

            $keuanganId = $iuran->keuangan_id;
            $nominalBatal = (float) $iuran->nominal;

            // Reset status iuran
            $iuran->update([
                'status' => 'Belum Lunas',
                'metode_pembayaran' => null,
                'tanggal_bayar' => null,
                'nomor_kwitansi' => null,
                'catatan' => null,
                'user_id' => null,
                'keuangan_id' => null,
            ]);

            // Jika terhubung ke kas RT
            if ($keuanganId) {
                $keuangan = Keuangan::find($keuanganId);
                if ($keuangan) {
                    $otherPaidCount = IuranWarga::where('keuangan_id', $keuanganId)->count();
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
     * Hasilkan pesan kwitansi resmi yang siap dikirim via WhatsApp.
     */
    public function generateWhatsAppText(array $iurans, Penduduk $penduduk): string
    {
        if (empty($iurans)) {
            return '';
        }

        $first = $iurans[0];
        $total = number_format(collect($iurans)->sum('nominal'), 0, ',', '.');
        $bulanList = collect($iurans)->map(fn ($i) => self::NAMA_BULAN[$i->bulan] . ' ' . $i->tahun)->implode(', ');
        $tanggal = $first->tanggal_bayar ? Carbon::parse($first->tanggal_bayar)->format('d F Y') : now()->format('d F Y');
        $metode = $first->metode_pembayaran ?? 'Tunai';
        $petugas = $first->petugas?->name ?? 'Pengurus RT 02/03';

        return "*KWITANSI PEMBAYARAN IURAN RT 02/03*\n"
            . "----------------------------------------\n"
            . "No. Kwitansi : *{$first->nomor_kwitansi}*\n"
            . "Nama Warga   : *{$penduduk->nama_lengkap}*\n"
            . "Alamat Rumah : {$penduduk->alamat_rumah}\n"
            . "Status Warga : {$penduduk->status_warga}\n"
            . "----------------------------------------\n"
            . "Iuran Bulan  : {$bulanList}\n"
            . "Total Bayar  : *Rp {$total}*\n"
            . "Metode Bayar : {$metode}\n"
            . "Tanggal      : {$tanggal}\n"
            . "Diterima Oleh: {$petugas}\n"
            . "----------------------------------------\n"
            . "Terima kasih atas partisipasi Bapak/Ibu dalam memajukan lingkungan RT 02/03.";
    }
}
