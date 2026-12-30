<?php

namespace App\Services;

use App\Models\BankSampahKas;
use App\Models\BankSampahKategori;
use App\Models\BankSampahPenarikan;
use App\Models\BankSampahSetoran;
use App\Models\BankSampahSetoranItem;
use App\Models\BankSampahSetting;
use App\Models\Penduduk;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BankSampahService
{
    public const STARTER_KATEGORI = [
        ['nama_jenis' => 'Botol Plastik Bersih (PET)', 'satuan' => 'kg', 'harga_per_satuan' => 3500, 'keterangan' => 'Botol air mineral bersih tanpa label'],
        ['nama_jenis' => 'Kardus / Karton', 'satuan' => 'kg', 'harga_per_satuan' => 2000, 'keterangan' => 'Kardus kering terlipat rapi'],
        ['nama_jenis' => 'Kertas HVS / Buku', 'satuan' => 'kg', 'harga_per_satuan' => 1800, 'keterangan' => 'Kertas putih, buku tulis, majalah'],
        ['nama_jenis' => 'Besi / Logam', 'satuan' => 'kg', 'harga_per_satuan' => 4500, 'keterangan' => 'Besi tua, paku, peralatan logam'],
        ['nama_jenis' => 'Kaleng Aluminium', 'satuan' => 'kg', 'harga_per_satuan' => 9000, 'keterangan' => 'Kaleng minuman ringan aluminium'],
        ['nama_jenis' => 'Minyak Jelantah', 'satuan' => 'liter', 'harga_per_satuan' => 4000, 'keterangan' => 'Minyak goreng bekas disaring'],
    ];

    /**
     * Ambil pengaturan bagi hasil RT (otomatis inisialisasi default 80:20 & starter jenis sampah pada pemakaian pertama).
     */
    public function getOrInitSetting(?int $rtId = null): BankSampahSetting
    {
        $rtId = $this->resolveRtId($rtId);

        $setting = BankSampahSetting::withoutGlobalScopes()
            ->where('rt_id', $rtId)
            ->first();

        if (! $setting) {
            $setting = BankSampahSetting::withoutGlobalScopes()->create([
                'rt_id' => $rtId,
                'persen_warga' => 80,
                'persen_pengurus' => 20,
            ]);

            $hasAnyKategori = BankSampahKategori::withoutGlobalScopes()
                ->where('rt_id', $rtId)
                ->exists();

            if (! $hasAnyKategori) {
                $now = now();
                $rows = array_map(fn (array $item) => [
                    ...$item,
                    'rt_id' => $rtId,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], self::STARTER_KATEGORI);

                BankSampahKategori::withoutGlobalScopes()->insert($rows);
            }
        }

        return $setting;
    }

    /**
     * Perbarui rasio bagi hasil default RT (total warga + pengurus selalu 100%).
     */
    public function updateSetting(float $persenWarga, ?int $rtId = null): BankSampahSetting
    {
        $persenWarga = round(max(0, min(100, $persenWarga)), 2);
        $persenPengurus = round(100 - $persenWarga, 2);

        $setting = $this->getOrInitSetting($rtId);
        $setting->update([
            'persen_warga' => $persenWarga,
            'persen_pengurus' => $persenPengurus,
        ]);

        return $setting->fresh();
    }

    /**
     * Hitung saldo tabungan Bank Sampah tersedia milik seorang warga.
     */
    public function getSaldoWarga(int $pendudukId): float
    {
        $totalMasuk = (float) BankSampahSetoran::withoutGlobalScopes()
            ->where('penduduk_id', $pendudukId)
            ->sum('nominal_warga');

        $totalKeluar = (float) BankSampahPenarikan::withoutGlobalScopes()
            ->where('penduduk_id', $pendudukId)
            ->sum('nominal');

        return round(max(0, $totalMasuk - $totalKeluar), 2);
    }

    /**
     * Catat penimbangan setoran sampah warga (multi-item), bagi hasil otomatis ke tabungan warga & Kas Bank Sampah.
     */
    public function catatSetoran(Penduduk $penduduk, array $data, User $petugas): BankSampahSetoran
    {
        $rtId = $penduduk->rt_id ?? $this->resolveRtId();
        $setting = $this->getOrInitSetting($rtId);

        $persenWarga = array_key_exists('persen_warga', $data) && $data['persen_warga'] !== null && $data['persen_warga'] !== ''
            ? round(max(0, min(100, (float) $data['persen_warga'])), 2)
            : (float) $setting->persen_warga;
        $persenPengurus = round(100 - $persenWarga, 2);

        $kategoriMap = BankSampahKategori::withoutGlobalScopes()
            ->where('rt_id', $rtId)
            ->get()
            ->keyBy('id');

        $preparedItems = [];
        $totalBerat = 0.0;
        $totalNilai = 0.0;

        foreach ($data['items'] as $rawItem) {
            $kat = $kategoriMap->get((int) ($rawItem['kategori_id'] ?? 0));
            if (! $kat) {
                throw ValidationException::withMessages([
                    'items' => 'Jenis sampah tidak ditemukan pada unit RT Anda.',
                ]);
            }

            $berat = round((float) ($rawItem['berat'] ?? 0), 2);
            if ($berat <= 0) {
                continue;
            }

            $harga = round((float) $kat->harga_per_satuan, 2);
            $subtotal = round($berat * $harga, 2);

            $preparedItems[] = [
                'kategori_id' => $kat->id,
                'nama_jenis' => $kat->nama_jenis,
                'satuan' => $kat->satuan,
                'berat' => $berat,
                'harga_per_satuan' => $harga,
                'subtotal' => $subtotal,
            ];

            $totalBerat += $berat;
            $totalNilai += $subtotal;
        }

        if (empty($preparedItems)) {
            throw ValidationException::withMessages([
                'items' => 'Masukkan minimal satu jenis sampah dengan berat lebih dari 0.',
            ]);
        }

        $totalBerat = round($totalBerat, 2);
        $totalNilai = round($totalNilai, 2);
        $nominalWarga = round($totalNilai * ($persenWarga / 100), 2);
        $nominalPengurus = max(0, round($totalNilai - $nominalWarga, 2));

        $tanggalSetor = ! empty($data['tanggal_setor'])
            ? Carbon::parse($data['tanggal_setor'])->toDateString()
            : now()->toDateString();

        $kodeStruk = sprintf('BS-%s-%04d', Carbon::parse($tanggalSetor)->format('ymd'), mt_rand(1000, 9999));

        return DB::transaction(function () use (
            $rtId,
            $penduduk,
            $petugas,
            $kodeStruk,
            $tanggalSetor,
            $totalBerat,
            $totalNilai,
            $persenWarga,
            $persenPengurus,
            $nominalWarga,
            $nominalPengurus,
            $preparedItems,
            $data
        ) {
            $kas = null;
            if ($nominalPengurus > 0) {
                $kas = BankSampahKas::withoutGlobalScopes()->create([
                    'rt_id' => $rtId,
                    'jenis_transaksi' => 'Masuk',
                    'kategori' => 'Bagi Hasil Setoran',
                    'nominal' => $nominalPengurus,
                    'keterangan' => "Bagi hasil ({$persenPengurus}%) setoran {$penduduk->nama_lengkap} (#{$kodeStruk})",
                    'tanggal_transaksi' => $tanggalSetor,
                    'is_auto_split' => true,
                    'user_id' => $petugas->id,
                ]);
            }

            $setoran = BankSampahSetoran::withoutGlobalScopes()->create([
                'rt_id' => $rtId,
                'penduduk_id' => $penduduk->id,
                'kode_struk' => $kodeStruk,
                'tanggal_setor' => $tanggalSetor,
                'total_berat' => $totalBerat,
                'total_nilai' => $totalNilai,
                'persen_warga' => $persenWarga,
                'persen_pengurus' => $persenPengurus,
                'nominal_warga' => $nominalWarga,
                'nominal_pengurus' => $nominalPengurus,
                'catatan' => $data['catatan'] ?? null,
                'kas_id' => $kas?->id,
                'user_id' => $petugas->id,
            ]);

            foreach ($preparedItems as $item) {
                BankSampahSetoranItem::create([
                    'setoran_id' => $setoran->id,
                    ...$item,
                ]);
            }

            return $setoran->load(['items', 'penduduk', 'petugas']);
        });
    }

    /**
     * Batalkan/hapus setoran sampah dan sinkronkan saldo warga & Kas Bank Sampah.
     */
    public function hapusSetoran(BankSampahSetoran $setoran): void
    {
        $saldoWargaSaatIni = $this->getSaldoWarga((int) $setoran->penduduk_id);
        if ($saldoWargaSaatIni + 0.001 < (float) $setoran->nominal_warga) {
            throw ValidationException::withMessages([
                'setoran' => 'Setoran ini tidak dapat dibatalkan karena saldonya sudah dicairkan oleh warga.',
            ]);
        }

        DB::transaction(function () use ($setoran) {
            $kasId = $setoran->kas_id;
            $setoran->delete();

            if ($kasId) {
                BankSampahKas::withoutGlobalScopes()->where('id', $kasId)->delete();
            }
        });
    }

    /**
     * Catat penarikan / pencairan saldo tabungan Bank Sampah oleh warga.
     */
    public function tarikSaldoWarga(Penduduk $penduduk, array $data, User $petugas): BankSampahPenarikan
    {
        $rtId = $penduduk->rt_id ?? $this->resolveRtId();
        $nominal = round((float) $data['nominal'], 2);
        $saldoTersedia = $this->getSaldoWarga((int) $penduduk->id);

        if ($nominal <= 0) {
            throw ValidationException::withMessages([
                'nominal' => 'Nominal pencairan harus lebih besar dari Rp 0.',
            ]);
        }

        if ($nominal > $saldoTersedia + 0.001) {
            $formatted = number_format($saldoTersedia, 0, ',', '.');
            throw ValidationException::withMessages([
                'nominal' => "Nominal melebihi saldo warga yang tersedia (Rp {$formatted}).",
            ]);
        }

        $tanggalTarik = ! empty($data['tanggal_tarik'])
            ? Carbon::parse($data['tanggal_tarik'])->toDateString()
            : now()->toDateString();

        $kode = sprintf('BST-%s-%04d', Carbon::parse($tanggalTarik)->format('ymd'), mt_rand(1000, 9999));

        return BankSampahPenarikan::withoutGlobalScopes()->create([
            'rt_id' => $rtId,
            'penduduk_id' => $penduduk->id,
            'kode_penarikan' => $kode,
            'tanggal_tarik' => $tanggalTarik,
            'nominal' => $nominal,
            'metode' => $data['metode'] ?? 'Tunai',
            'catatan' => $data['catatan'] ?? null,
            'user_id' => $petugas->id,
        ]);
    }

    /**
     * Ambil seluruh data ringkasan KPI, daftar jenis sampah, riwayat setoran, rekap tabungan warga, dan Kas Bank Sampah.
     */
    public function getDashboardData(?string $search = null, ?int $rtId = null): array
    {
        $rtId = $this->resolveRtId($rtId);
        $setting = $this->getOrInitSetting($rtId);

        $kategoriList = BankSampahKategori::withoutGlobalScopes()
            ->where('rt_id', $rtId)
            ->orderByDesc('is_active')
            ->orderBy('nama_jenis')
            ->get();

        // 1. Riwayat Setoran Terbaru
        $setoranList = BankSampahSetoran::withoutGlobalScopes()
            ->where('rt_id', $rtId)
            ->with(['penduduk:id,nama_lengkap,alamat_domisili,alamat_rumah,no_hp,status_warga', 'items', 'petugas:id,name'])
            ->when($search, function ($q) use ($search) {
                $needle = '%' . mb_strtolower(trim($search)) . '%';
                $q->where(function ($sub) use ($needle) {
                    $sub->whereRaw('LOWER(kode_struk) LIKE ?', [$needle])
                        ->orWhereHas('penduduk', function ($pq) use ($needle) {
                            $pq->withoutGlobalScopes()
                                ->whereRaw('LOWER(nama_lengkap) LIKE ?', [$needle])
                                ->orWhereRaw('LOWER(COALESCE(alamat_domisili, \'\')) LIKE ?', [$needle]);
                        });
                });
            })
            ->orderByDesc('tanggal_setor')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (BankSampahSetoran $s) => [
                'id' => $s->id,
                'kode_struk' => $s->kode_struk,
                'tanggal_setor' => $s->tanggal_setor?->format('Y-m-d'),
                'tanggal_label' => $s->tanggal_setor?->format('d M Y'),
                'penduduk_id' => $s->penduduk_id,
                'nama_warga' => $s->penduduk?->nama_lengkap ?? 'Warga Terhapus',
                'alamat_warga' => $s->penduduk?->alamat_domisili ?: ($s->penduduk?->alamat_rumah ?? '-'),
                'no_hp_warga' => $s->penduduk?->no_hp,
                'total_berat' => (float) $s->total_berat,
                'total_nilai' => (float) $s->total_nilai,
                'persen_warga' => (float) $s->persen_warga,
                'persen_pengurus' => (float) $s->persen_pengurus,
                'nominal_warga' => (float) $s->nominal_warga,
                'nominal_pengurus' => (float) $s->nominal_pengurus,
                'catatan' => $s->catatan,
                'petugas_nama' => $s->petugas?->name ?? '-',
                'items' => $s->items->map(fn ($i) => [
                    'id' => $i->id,
                    'nama_jenis' => $i->nama_jenis,
                    'satuan' => $i->satuan,
                    'berat' => (float) $i->berat,
                    'harga_per_satuan' => (float) $i->harga_per_satuan,
                    'subtotal' => (float) $i->subtotal,
                ])->values(),
            ]);

        // 2. Agregasi Saldo & Tabungan per Warga Aktif
        $setoranAgg = BankSampahSetoran::withoutGlobalScopes()
            ->where('rt_id', $rtId)
            ->selectRaw('penduduk_id, COUNT(*) as jumlah_setor, COALESCE(SUM(total_berat), 0) as sum_berat, COALESCE(SUM(nominal_warga), 0) as sum_masuk')
            ->groupBy('penduduk_id')
            ->get()
            ->keyBy('penduduk_id');

        $penarikanAgg = BankSampahPenarikan::withoutGlobalScopes()
            ->where('rt_id', $rtId)
            ->selectRaw('penduduk_id, COALESCE(SUM(nominal), 0) as sum_tarik')
            ->groupBy('penduduk_id')
            ->get()
            ->keyBy('penduduk_id');

        $activePenduduk = Penduduk::withoutGlobalScopes()
            ->where('rt_id', $rtId)
            ->where(function ($q) {
                $q->whereNull('status_aktif')->orWhere('status_aktif', 'Aktif');
            })
            ->orderBy('nama_lengkap')
            ->get(['id', 'nama_lengkap', 'status_warga', 'alamat_domisili', 'alamat_rumah', 'no_hp']);

        $needle = $search !== null && trim($search) !== '' ? mb_strtolower(trim($search)) : null;
        $totalSaldoWargaAll = 0.0;

        $wargaBalances = collect();
        foreach ($activePenduduk as $p) {
            $sRow = $setoranAgg->get($p->id);
            $pRow = $penarikanAgg->get($p->id);

            $jumlahSetor = (int) ($sRow->jumlah_setor ?? 0);
            $totalBeratWarga = round((float) ($sRow->sum_berat ?? 0), 2);
            $totalMasukWarga = round((float) ($sRow->sum_masuk ?? 0), 2);
            $totalDitarikWarga = round((float) ($pRow->sum_tarik ?? 0), 2);
            $saldoAktif = round(max(0, $totalMasukWarga - $totalDitarikWarga), 2);

            $totalSaldoWargaAll += $saldoAktif;

            if ($needle !== null) {
                $haystack = mb_strtolower($p->nama_lengkap . ' ' . ($p->alamat_domisili ?? '') . ' ' . ($p->alamat_rumah ?? ''));
                if (! str_contains($haystack, $needle)) {
                    continue;
                }
            }

            $wargaBalances->push([
                'id' => $p->id,
                'nama_lengkap' => $p->nama_lengkap,
                'status_warga' => $p->status_warga,
                'alamat_rumah' => $p->alamat_domisili ?: $p->alamat_rumah,
                'no_hp' => $p->no_hp,
                'jumlah_setor' => $jumlahSetor,
                'total_berat' => $totalBeratWarga,
                'total_masuk' => $totalMasukWarga,
                'total_ditarik' => $totalDitarikWarga,
                'saldo' => $saldoAktif,
            ]);
        }

        // Urutkan warga yang sudah pernah setor / punya saldo di bagian atas agar mudah dilihat
        $sortedWargaBalances = $wargaBalances
            ->sortBy([
                fn ($a, $b) => $b['saldo'] <=> $a['saldo'],
                fn ($a, $b) => $b['jumlah_setor'] <=> $a['jumlah_setor'],
                fn ($a, $b) => strcmp($a['nama_lengkap'], $b['nama_lengkap']),
            ])
            ->values();

        // Daftar ringkas warga aktif untuk dropdown modal Penimbangan
        $wargaOptions = $activePenduduk->map(fn ($p) => [
            'id' => $p->id,
            'nama_lengkap' => $p->nama_lengkap,
            'alamat_rumah' => $p->alamat_domisili ?: $p->alamat_rumah,
            'status_warga' => $p->status_warga,
        ])->values();

        // 3. Riwayat Penarikan Saldo Warga
        $penarikanList = BankSampahPenarikan::withoutGlobalScopes()
            ->where('rt_id', $rtId)
            ->with(['penduduk:id,nama_lengkap,alamat_domisili,alamat_rumah', 'petugas:id,name'])
            ->orderByDesc('tanggal_tarik')
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map(fn (BankSampahPenarikan $t) => [
                'id' => $t->id,
                'kode_penarikan' => $t->kode_penarikan,
                'tanggal_label' => $t->tanggal_tarik?->format('d M Y'),
                'nama_warga' => $t->penduduk?->nama_lengkap ?? 'Warga',
                'nominal' => (float) $t->nominal,
                'metode' => $t->metode,
                'catatan' => $t->catatan,
                'petugas_nama' => $t->petugas?->name ?? '-',
            ]);

        // 4. Buku Kas Bank Sampah (Pengurus)
        $kasStats = BankSampahKas::withoutGlobalScopes()
            ->where('rt_id', $rtId)
            ->selectRaw("
                COALESCE(SUM(CASE WHEN jenis_transaksi = 'Masuk' THEN nominal ELSE 0 END), 0) as total_masuk,
                COALESCE(SUM(CASE WHEN jenis_transaksi = 'Keluar' THEN nominal ELSE 0 END), 0) as total_keluar
            ")
            ->first();

        $totalKasMasuk = round((float) ($kasStats->total_masuk ?? 0), 2);
        $totalKasKeluar = round((float) ($kasStats->total_keluar ?? 0), 2);
        $saldoKasPengurus = round($totalKasMasuk - $totalKasKeluar, 2);

        $kasList = BankSampahKas::withoutGlobalScopes()
            ->where('rt_id', $rtId)
            ->with('petugas:id,name')
            ->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->limit(100)
            ->get()
            ->map(fn (BankSampahKas $k) => [
                'id' => $k->id,
                'jenis_transaksi' => $k->jenis_transaksi,
                'kategori' => $k->kategori,
                'nominal' => (float) $k->nominal,
                'keterangan' => $k->keterangan,
                'tanggal_label' => $k->tanggal_transaksi?->format('d M Y'),
                'is_auto_split' => (bool) $k->is_auto_split,
                'petugas_nama' => $k->petugas?->name ?? '-',
            ]);

        $totalBeratTerkumpul = round((float) BankSampahSetoran::withoutGlobalScopes()
            ->where('rt_id', $rtId)
            ->sum('total_berat'), 2);

        $totalTransaksiSetor = (int) BankSampahSetoran::withoutGlobalScopes()
            ->where('rt_id', $rtId)
            ->count();

        return [
            'setting' => [
                'persen_warga' => (float) $setting->persen_warga,
                'persen_pengurus' => (float) $setting->persen_pengurus,
            ],
            'stats' => [
                'total_berat' => $totalBeratTerkumpul,
                'total_setoran_count' => $totalTransaksiSetor,
                'saldo_kas_pengurus' => $saldoKasPengurus,
                'total_kas_masuk' => $totalKasMasuk,
                'total_kas_keluar' => $totalKasKeluar,
                'total_saldo_warga' => round($totalSaldoWargaAll, 2),
            ],
            'kategoriList' => $kategoriList,
            'setoranList' => $setoranList,
            'wargaBalances' => $sortedWargaBalances,
            'wargaOptions' => $wargaOptions,
            'penarikanList' => $penarikanList,
            'kasList' => $kasList,
        ];
    }

    /**
     * Hasilkan teks struk WhatsApp resmi untuk setoran Bank Sampah.
     */
    public function generateStrukSetoranWa(BankSampahSetoran $setoran, Penduduk $penduduk): string
    {
        $itemsLines = $setoran->items->map(function ($i) {
            $subtotal = number_format((float) $i->subtotal, 0, ',', '.');
            $berat = rtrim(rtrim(number_format((float) $i->berat, 2, ',', '.'), '0'), ',');

            return "• {$i->nama_jenis}: {$berat} {$i->satuan} = Rp {$subtotal}";
        })->implode("\n");

        $totalNilai = number_format((float) $setoran->total_nilai, 0, ',', '.');
        $nominalWarga = number_format((float) $setoran->nominal_warga, 0, ',', '.');
        $saldoAkhir = number_format($this->getSaldoWarga((int) $penduduk->id), 0, ',', '.');
        $tanggal = $setoran->tanggal_setor?->format('d M Y') ?? now()->format('d M Y');
        $persenWarga = rtrim(rtrim(number_format((float) $setoran->persen_warga, 2, ',', '.'), '0'), ',');

        return "*STRUK SETORAN BANK SAMPAH*\n"
            . "----------------------------------------\n"
            . "No. Struk   : *{$setoran->kode_struk}*\n"
            . "Nama Warga  : *{$penduduk->nama_lengkap}*\n"
            . "Tanggal     : {$tanggal}\n"
            . "----------------------------------------\n"
            . "{$itemsLines}\n"
            . "----------------------------------------\n"
            . "Nilai Total : Rp {$totalNilai}\n"
            . "Hak Warga ({$persenWarga}%) : *+Rp {$nominalWarga}*\n"
            . "Saldo Tabungan  : *Rp {$saldoAkhir}*\n"
            . "----------------------------------------\n"
            . "Terima kasih telah memilah sampah untuk lingkungan bersih!";
    }

    private function resolveRtId(?int $rtId = null): ?int
    {
        if ($rtId !== null) {
            return $rtId;
        }

        if (auth()->check() && ! empty(auth()->user()?->rt_id)) {
            return (int) auth()->user()->rt_id;
        }

        return \App\Models\Rt::query()->value('id');
    }
}
