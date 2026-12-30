<?php

namespace App\Console\Commands;

use App\Support\SemarCrypto;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ManageDummyPendudukCommand extends Command
{
    /**
     * Penanda khusus pada kolom catatan agar data dummy 100% aman dihapus kapan saja tanpa menyentuh data asli.
     */
    public const DUMMY_MARKER = '[DUMMY_SEMAR]';

    protected $signature = 'penduduk:dummy
                            {--rt=1 : ID RT tujuan pembuatan/penghapusan data dummy}
                            {--count= : Jumlah spesifik warga dummy yang ingin ditambahkan}
                            {--target=100 : Target total penduduk aktif di RT tersebut (otomatis menghitung selisih)}
                            {--clear : Hapus seluruh data warga dummy tanpa menyentuh warga asli}';

    protected $description = 'Generate atau hapus data dummy penduduk (Kepala Keluarga, Istri, Anak, Orang Tua, Famili Lain) secara aman';

    public function handle(): int
    {
        $rtId = (int) $this->option('rt');

        if ($this->option('clear')) {
            return $this->clearDummy($rtId);
        }

        $rt = DB::table('rts')->where('id', $rtId)->first();
        if (! $rt) {
            $this->error("RT dengan ID {$rtId} tidak ditemukan.");

            return self::FAILURE;
        }

        $explicitCount = $this->option('count');
        if ($explicitCount !== null && $explicitCount !== '') {
            $toGenerate = max(0, (int) $explicitCount);
        } else {
            $target = max(1, (int) $this->option('target'));
            $currentActive = DB::table('penduduk')
                ->where('rt_id', $rtId)
                ->where(function ($q) {
                    $q->whereNull('status_aktif')->orWhere('status_aktif', 'Aktif');
                })
                ->count();
            $toGenerate = max(0, $target - $currentActive);
        }

        if ($toGenerate === 0) {
            $this->info("Jumlah penduduk aktif di {$rt->nama_rt} sudah mencapai target. Tidak ada dummy baru yang ditambahkan.");

            return self::SUCCESS;
        }

        $rows = $this->buildDummyRows($rtId, $toGenerate);

        DB::transaction(function () use ($rows) {
            foreach (array_chunk($rows, 50) as $chunk) {
                DB::table('penduduk')->insert($chunk);
            }
        });

        $tetapCount = count(array_filter($rows, fn ($r) => $r['status_warga'] === 'Tetap'));
        $pendatangCount = count($rows) - $tetapCount;
        $kkTetap = count(array_filter($rows, fn ($r) => $r['status_warga'] === 'Tetap' && $r['hubungan_keluarga'] === 'Kepala Keluarga'));
        $kkPendatang = count(array_filter($rows, fn ($r) => $r['status_warga'] === 'Pendatang' && $r['hubungan_keluarga'] === 'Kepala Keluarga'));

        $this->info("Berhasil membuat {$toGenerate} warga dummy di {$rt->nama_rt} (ID: {$rtId}):");
        $this->line(" - Warga Tetap     : {$tetapCount} orang ({$kkTetap} Kepala Keluarga)");
        $this->line(" - Warga Pendatang : {$pendatangCount} orang ({$kkPendatang} Kepala Keluarga)");
        $this->line(" - Penanda Aman    : catatan = '" . self::DUMMY_MARKER . "'");
        $this->line("Gunakan 'php artisan penduduk:dummy --clear --rt={$rtId}' untuk menghapus seluruh data dummy kapan saja.");

        return self::SUCCESS;
    }

    private function clearDummy(int $rtId): int
    {
        $dummyIds = DB::table('penduduk')
            ->where('rt_id', $rtId)
            ->where('catatan', self::DUMMY_MARKER)
            ->pluck('id')
            ->all();

        if (empty($dummyIds)) {
            $this->info("Tidak ada data dummy di RT ID {$rtId}.");

            return self::SUCCESS;
        }

        DB::transaction(function () use ($dummyIds) {
            if (Schema::hasTable('iuran_warga')) {
                $keuanganIds = DB::table('iuran_warga')
                    ->whereIn('penduduk_id', $dummyIds)
                    ->whereNotNull('keuangan_id')
                    ->pluck('keuangan_id')
                    ->all();

                DB::table('iuran_warga')->whereIn('penduduk_id', $dummyIds)->delete();

                if (! empty($keuanganIds) && Schema::hasTable('keuangan')) {
                    DB::table('keuangan')->whereIn('id', $keuanganIds)->delete();
                }
            }

            if (Schema::hasTable('iuran_harian')) {
                $keuanganHarianIds = DB::table('iuran_harian')
                    ->whereIn('penduduk_id', $dummyIds)
                    ->whereNotNull('keuangan_id')
                    ->pluck('keuangan_id')
                    ->all();

                DB::table('iuran_harian')->whereIn('penduduk_id', $dummyIds)->delete();

                if (! empty($keuanganHarianIds) && Schema::hasTable('keuangan')) {
                    DB::table('keuangan')->whereIn('id', $keuanganHarianIds)->delete();
                }
            }

            if (Schema::hasTable('bank_sampah_setoran')) {
                $kasBsIds = DB::table('bank_sampah_setoran')
                    ->whereIn('penduduk_id', $dummyIds)
                    ->whereNotNull('kas_id')
                    ->pluck('kas_id')
                    ->all();

                DB::table('bank_sampah_setoran')->whereIn('penduduk_id', $dummyIds)->delete();

                if (! empty($kasBsIds) && Schema::hasTable('bank_sampah_kas')) {
                    DB::table('bank_sampah_kas')->whereIn('id', $kasBsIds)->delete();
                }
            }

            if (Schema::hasTable('bank_sampah_penarikan')) {
                DB::table('bank_sampah_penarikan')->whereIn('penduduk_id', $dummyIds)->delete();
            }

            if (Schema::hasTable('pengaduan')) {
                DB::table('pengaduan')->whereIn('penduduk_id', $dummyIds)->delete();
            }

            if (Schema::hasTable('audit_logs') && Schema::hasColumn('audit_logs', 'target_id')) {
                DB::table('audit_logs')
                    ->where('target_type', 'Penduduk')
                    ->whereIn('target_id', $dummyIds)
                    ->delete();
            }

            DB::table('penduduk')->whereIn('id', $dummyIds)->delete();
        });

        $count = count($dummyIds);
        $this->info("Berhasil menghapus {$count} data warga dummy beserta relasi uji cobanya di RT ID {$rtId}. Data warga asli tetap aman.");

        return self::SUCCESS;
    }

    /**
     * Bangun struktur keluarga realistis (Kepala Keluarga, Istri, Anak, Orang Tua, Famili Lain)
     * terbagi ke Warga Tetap & Warga Pendatang dengan NIK/KK terenkripsi.
     *
     * @return array<int, array<string, mixed>>
     */
    private function buildDummyRows(int $rtId, int $totalNeeded): array
    {
        $hasHashCols = Schema::hasColumn('penduduk', 'nik_hash');
        $hasAlamatRumah = Schema::hasColumn('penduduk', 'alamat_rumah');
        $hasBlokRumah = Schema::hasColumn('penduduk', 'blok_rumah');
        $now = now()->format('Y-m-d H:i:s');

        $maleFirst = ['Ahmad', 'Budi', 'Cahyo', 'Dedi', 'Eko', 'Fajar', 'Gunawan', 'Hendra', 'Irfan', 'Joko', 'Kurniawan', 'Lukman', 'Muhammad', 'Nugroho', 'Prasetyo', 'Rizky', 'Santoso', 'Taufik', 'Wahyu', 'Yusuf', 'Bagas', 'Dimas', 'Galih', 'Rangga', 'Satria'];
        $femaleFirst = ['Ayu', 'Dewi', 'Endang', 'Fitri', 'Gita', 'Hani', 'Indah', 'Kartika', 'Lestari', 'Maya', 'Nadia', 'Putri', 'Ratna', 'Sari', 'Tri', 'Utami', 'Vina', 'Wulan', 'Yuni', 'Zahra', 'Anisa', 'Citra', 'Dian', 'Novi', 'Rina'];
        $lastNames = ['Saputra', 'Wijaya', 'Kusuma', 'Pratama', 'Hidayat', 'Setiawan', 'Nugraha', 'Susanto', 'Wibowo', 'Purnomo', 'utomo', 'Raharjo', 'Permana', 'Hakim', 'Siregar', 'irawan', 'firmansyah', 'Ramadhan', 'Syahputra', 'Maulana', 'Handoko', 'Suryanto', 'Wardhana', 'Subagyo', 'Hartono'];
        $cities = ['Yogyakarta', 'Sleman', 'Bantul', 'Surakarta', 'Semarang', 'Magelang', 'Klaten', 'Purworejo', 'Kebumen', 'Cilacap', 'Bandung', 'Surabaya'];
        $religions = ['Islam', 'Islam', 'Islam', 'Islam', 'Kristen', 'Katolik'];
        $educationsAdult = ['SMA / Sederajat', 'D3', 'S1', 'S1', 'S2', 'SMP / Sederajat'];
        $bloodTypes = ['A', 'B', 'O', 'O', 'AB'];
        $jobsHead = ['Karyawan Swasta', 'Wiraswasta', 'PNS / ASN', 'Guru / Dosen', 'Pedagang', 'Teknisi', 'Pegawai BUMN', 'Arsitek / Konsultan', 'Pensiunan'];
        $jobsWife = ['Ibu Rumah Tangga', 'Ibu Rumah Tangga', 'Karyawan Swasta', 'Guru / Dosen', 'Wiraswasta', 'Bidan / Perawat', 'PNS / ASN'];
        $streetsTetap = ['Jl. Terban GK V', 'Jl. C. Simanjuntak Gang Melati', 'Jl. Kahar Muzakir', 'Jl. Sagan Baru', 'Gang Kenanga Terban'];
        $kosNames = ['Kos Griya Melati', 'Kontrakan Pak Haji Slamet', 'Kos Putri Cendana', 'Wisma Terban Asri', 'Kontrakan Blok C'];
        $landlords = ['H. Slamet Raharjo', 'Hj. Sri Wahyuni', 'Bpk. Bambang Suryanto', 'Ibu Endang Kusuma', 'Bpk. Darmawan'];

        $rows = [];
        $familyIdx = 1;
        $personSeq = random_int(1000, 5000);

        while (count($rows) < $totalNeeded) {
            $remaining = $totalNeeded - count($rows);

            // ~65% keluarga Warga Tetap, ~35% Warga Pendatang (keluarga kontrak atau kos mandiri)
            $isTetap = ($familyIdx % 3 !== 0);
            $statusWarga = $isTetap ? 'Tetap' : 'Pendatang';
            $religion = $religions[array_rand($religions)];
            $familySurname = ucfirst($lastNames[array_rand($lastNames)]);

            // Nomor KK unik 16 digit untuk 1 keluarga ini
            $plainKk = sprintf('3471%02d%06d%04d', ($rtId % 89) + 10, random_int(100000, 999999), $familyIdx);
            $encKk = SemarCrypto::encrypt($plainKk);
            $hashKk = SemarCrypto::hashIndex($plainKk);

            if ($isTetap) {
                $street = $streetsTetap[array_rand($streetsTetap)];
                $houseNo = 'No. ' . random_int(1, 60);
                $domisili = "{$street} {$houseNo}";
                $ktpAddr = $domisili;
                // Ukuran keluarga tetap: 1 s/d 5 anggota (KK + Istri + 0-2 Anak + opsional Orang Tua/Famili)
                $desiredSize = min($remaining, [2, 3, 3, 4, 4, 5, 1][array_rand([2, 3, 3, 4, 4, 5, 1])]);
                $ownerName = null;
                $ownerHp = null;
                $alasan = null;
                $emgName = null;
                $emgRel = null;
                $emgHp = null;
                $mulaiMenetap = null;
            } else {
                $kos = $kosNames[array_rand($kosNames)];
                $roomNo = 'Kamar ' . random_int(1, 20);
                $originCity = $cities[array_rand($cities)];
                // Pendatang bisa lajang kos (size 1) atau keluarga kontrak (size 2-3)
                $isSingleKos = ($remaining === 1) || ($familyIdx % 2 === 0);
                $desiredSize = $isSingleKos ? 1 : min($remaining, random_int(2, 3));
                $domisili = $isSingleKos ? "{$kos} {$roomNo}" : "Kontrakan Jl. Terban No. " . random_int(10, 88);
                $ktpAddr = "Jl. Merdeka No. " . random_int(1, 120) . ", {$originCity}";
                $ownerName = $landlords[array_rand($landlords)];
                $ownerHp = '0812' . random_int(10000000, 99999999);
                $alasan = $isSingleKos ? (['Kuliah / Pendidikan', 'Bekerja / Dinas'][array_rand(['Kuliah / Pendidikan', 'Bekerja / Dinas'])]) : 'Kontrak Keluarga / Bekerja';
                $emgName = $maleFirst[array_rand($maleFirst)] . ' ' . $familySurname;
                $emgRel = $isSingleKos ? 'Orang Tua' : 'Saudara Kandung';
                $emgHp = '0813' . random_int(10000000, 99999999);
                $mulaiMenetap = sprintf('%04d-%02d-%02d', random_int(2023, 2026), random_int(1, 12), random_int(1, 28));
            }

            // 1. Kepala Keluarga
            $headIsMale = ($desiredSize > 1) || (random_int(1, 100) <= 70);
            $headFirst = $headIsMale ? $maleFirst[array_rand($maleFirst)] : $femaleFirst[array_rand($femaleFirst)];
            $headAge = ($statusWarga === 'Pendatang' && $desiredSize === 1)
                ? random_int(19, 32)
                : random_int(29, 64);
            $headMarital = $desiredSize > 1 ? 'Kawin' : ($headAge < 28 ? 'Belum Kawin' : (['Belum Kawin', 'Cerai Mati', 'Cerai Hidup'][array_rand(['Belum Kawin', 'Cerai Mati', 'Cerai Hidup'])]));
            $headJob = ($statusWarga === 'Pendatang' && $desiredSize === 1 && $headAge <= 23)
                ? 'Mahasiswa'
                : $jobsHead[array_rand($jobsHead)];

            $rows[] = $this->makePersonRow(
                rtId: $rtId,
                seq: ++$personSeq,
                encKk: $encKk,
                hashKk: $hashKk,
                nama: "{$headFirst} {$familySurname}",
                gender: $headIsMale ? 'Laki-laki' : 'Perempuan',
                tempatLahir: $cities[array_rand($cities)],
                age: $headAge,
                agama: $religion,
                marital: $headMarital,
                job: $headJob,
                edu: $educationsAdult[array_rand($educationsAdult)],
                blood: $bloodTypes[array_rand($bloodTypes)],
                shdk: 'Kepala Keluarga',
                statusWarga: $statusWarga,
                domisili: $domisili,
                ktpAddr: $ktpAddr,
                hp: '08' . random_int(11, 59) . random_int(10000000, 99999999),
                ownerName: $ownerName,
                ownerHp: $ownerHp,
                emgName: $emgName,
                emgRel: $emgRel,
                emgHp: $emgHp,
                mulaiMenetap: $mulaiMenetap,
                alasan: $alasan,
                hasHashCols: $hasHashCols,
                hasAlamatRumah: $hasAlamatRumah,
                hasBlokRumah: $hasBlokRumah,
                now: $now,
            );

            // 2. Istri (bila ukuran keluarga >= 2)
            if ($desiredSize >= 2) {
                $wifeFirst = $femaleFirst[array_rand($femaleFirst)];
                $wifeLast = ucfirst($lastNames[array_rand($lastNames)]);
                $wifeAge = max(22, $headAge - random_int(0, 5));

                $rows[] = $this->makePersonRow(
                    rtId: $rtId,
                    seq: ++$personSeq,
                    encKk: $encKk,
                    hashKk: $hashKk,
                    nama: "{$wifeFirst} {$wifeLast}",
                    gender: 'Perempuan',
                    tempatLahir: $cities[array_rand($cities)],
                    age: $wifeAge,
                    agama: $religion,
                    marital: 'Kawin',
                    job: $jobsWife[array_rand($jobsWife)],
                    edu: $educationsAdult[array_rand($educationsAdult)],
                    blood: $bloodTypes[array_rand($bloodTypes)],
                    shdk: 'Istri',
                    statusWarga: $statusWarga,
                    domisili: $domisili,
                    ktpAddr: $ktpAddr,
                    hp: '08' . random_int(11, 59) . random_int(10000000, 99999999),
                    ownerName: $ownerName,
                    ownerHp: $ownerHp,
                    emgName: $emgName,
                    emgRel: $emgRel,
                    emgHp: $emgHp,
                    mulaiMenetap: $mulaiMenetap,
                    alasan: $alasan,
                    hasHashCols: $hasHashCols,
                    hasAlamatRumah: $hasAlamatRumah,
                    hasBlokRumah: $hasBlokRumah,
                    now: $now,
                );
            }

            // 3. Anak / Orang Tua / Famili Lain untuk sisa anggota keluarga
            for ($m = 3; $m <= $desiredSize; $m++) {
                $isElderlyOrRelative = ($m === 5 && $isTetap);
                if ($isElderlyOrRelative) {
                    $shdk = random_int(0, 1) === 0 ? 'Orang Tua' : 'Famili Lain';
                    $childMale = random_int(0, 1) === 1;
                    $cAge = $shdk === 'Orang Tua' ? min(82, $headAge + random_int(20, 26)) : random_int(20, 45);
                    $cMarital = $shdk === 'Orang Tua' ? 'Cerai Mati' : 'Belum Kawin';
                    $cJob = $shdk === 'Orang Tua' ? 'Pensiunan' : 'Karyawan Swasta';
                    $cEdu = 'SMA / Sederajat';
                } else {
                    $shdk = 'Anak';
                    $childMale = random_int(0, 1) === 1;
                    $maxChildAge = max(4, min(25, $headAge - 21));
                    $cAge = random_int(3, $maxChildAge);
                    $cMarital = 'Belum Kawin';
                    if ($cAge < 7) {
                        $cJob = 'Belum / Tidak Bekerja';
                        $cEdu = 'Belum Sekolah';
                    } elseif ($cAge <= 18) {
                        $cJob = 'Pelajar';
                        $cEdu = $cAge <= 12 ? 'SD / Sederajat' : ($cAge <= 15 ? 'SMP / Sederajat' : 'SMA / Sederajat');
                    } elseif ($cAge <= 22) {
                        $cJob = 'Mahasiswa';
                        $cEdu = 'SMA / Sederajat';
                    } else {
                        $cJob = 'Karyawan Swasta';
                        $cEdu = 'S1';
                    }
                }

                $cFirst = $childMale ? $maleFirst[array_rand($maleFirst)] : $femaleFirst[array_rand($femaleFirst)];

                $rows[] = $this->makePersonRow(
                    rtId: $rtId,
                    seq: ++$personSeq,
                    encKk: $encKk,
                    hashKk: $hashKk,
                    nama: "{$cFirst} {$familySurname}",
                    gender: $childMale ? 'Laki-laki' : 'Perempuan',
                    tempatLahir: $cities[array_rand($cities)],
                    age: $cAge,
                    agama: $religion,
                    marital: $cMarital,
                    job: $cJob,
                    edu: $cEdu,
                    blood: $bloodTypes[array_rand($bloodTypes)],
                    shdk: $shdk,
                    statusWarga: $statusWarga,
                    domisili: $domisili,
                    ktpAddr: $ktpAddr,
                    hp: $cAge >= 17 ? ('08' . random_int(11, 59) . random_int(10000000, 99999999)) : null,
                    ownerName: $ownerName,
                    ownerHp: $ownerHp,
                    emgName: $emgName,
                    emgRel: $emgRel,
                    emgHp: $emgHp,
                    mulaiMenetap: $mulaiMenetap,
                    alasan: $alasan,
                    hasHashCols: $hasHashCols,
                    hasAlamatRumah: $hasAlamatRumah,
                    hasBlokRumah: $hasBlokRumah,
                    now: $now,
                );
            }

            $familyIdx++;
        }

        return $rows;
    }

    /**
     * @return array<string, mixed>
     */
    private function makePersonRow(
        int $rtId,
        int $seq,
        string $encKk,
        ?string $hashKk,
        string $nama,
        string $gender,
        string $tempatLahir,
        int $age,
        string $agama,
        string $marital,
        string $job,
        string $edu,
        string $blood,
        string $shdk,
        string $statusWarga,
        string $domisili,
        string $ktpAddr,
        ?string $hp,
        ?string $ownerName,
        ?string $ownerHp,
        ?string $emgName,
        ?string $emgRel,
        ?string $emgHp,
        ?string $mulaiMenetap,
        ?string $alasan,
        bool $hasHashCols,
        bool $hasAlamatRumah,
        bool $hasBlokRumah,
        string $now,
    ): array {
        $birthYear = (int) date('Y') - $age;
        $birthMonth = random_int(1, 12);
        $birthDay = random_int(1, 28);
        $tanggalLahir = sprintf('%04d-%02d-%02d', $birthYear, $birthMonth, $birthDay);

        $nikDay = $gender === 'Perempuan' ? ($birthDay + 40) : $birthDay;
        $plainNik = sprintf('347114%02d%02d%02d%04d', $nikDay, $birthMonth, $birthYear % 100, $seq);

        $row = [
            'rt_id' => $rtId,
            'nik' => SemarCrypto::encrypt($plainNik),
            'no_kk' => $encKk,
            'nama_lengkap' => $nama,
            'jenis_kelamin' => $gender,
            'tempat_lahir' => $tempatLahir,
            'tanggal_lahir' => $tanggalLahir,
            'agama' => $agama,
            'status_perkawinan' => $marital,
            'pekerjaan' => $job,
            'pendidikan_terakhir' => $edu,
            'golongan_darah' => $blood,
            'hubungan_keluarga' => $shdk,
            'status_warga' => $statusWarga,
            'alamat_ktp' => $ktpAddr,
            'alamat_domisili' => $domisili,
            'no_hp' => $hp,
            'nama_pemilik_hunian' => $ownerName,
            'no_hp_pemilik' => $ownerHp,
            'kontak_darurat_nama' => $emgName,
            'kontak_darurat_hubungan' => $emgRel,
            'kontak_darurat_hp' => $emgHp,
            'tanggal_mulai_menetap' => $mulaiMenetap,
            'alasan_menetap' => $alasan,
            'status_aktif' => 'Aktif',
            'catatan' => self::DUMMY_MARKER,
            'created_at' => $now,
            'updated_at' => $now,
        ];

        if ($hasHashCols) {
            $row['nik_hash'] = SemarCrypto::hashIndex($plainNik);
            $row['no_kk_hash'] = $hashKk;
        }
        if ($hasAlamatRumah) {
            $row['alamat_rumah'] = $domisili;
        }
        if ($hasBlokRumah) {
            $row['blok_rumah'] = $domisili;
        }

        return $row;
    }
}
