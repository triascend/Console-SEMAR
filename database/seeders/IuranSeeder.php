<?php

namespace Database\Seeders;

use App\Models\IuranWarga;
use App\Models\Keuangan;
use App\Models\Penduduk;
use App\Models\TarifIuran;
use App\Models\User;
use Illuminate\Database\Seeder;

class IuranSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::first();

        // 1. Seed Tarif
        $tarifTetap = TarifIuran::firstOrCreate(
            ['nama_tarif' => 'Iuran Warga Tetap'],
            [
                'nominal' => 50000,
                'target_warga' => 'Tetap',
                'keterangan' => 'Iuran bulanan warga tetap (kebersihan, sampah, keamanan, dan kas RT)',
                'is_active' => true,
            ]
        );

        $tarifPendatang = TarifIuran::firstOrCreate(
            ['nama_tarif' => 'Iuran Warga Pendatang / Kontrak'],
            [
                'nominal' => 60000,
                'target_warga' => 'Pendatang',
                'keterangan' => 'Iuran bulanan warga pendatang / pengontrak',
                'is_active' => true,
            ]
        );

        TarifIuran::firstOrCreate(
            ['nama_tarif' => 'Iuran Usaha / Toko'],
            [
                'nominal' => 100000,
                'target_warga' => 'Khusus',
                'keterangan' => 'Iuran bulanan untuk rumah yang memiliki usaha/warung/toko',
                'is_active' => true,
            ]
        );

        // 2. Generate billing untuk penduduk
        $penduduks = Penduduk::all();
        $tahun = 2026;

        foreach ($penduduks as $index => $penduduk) {
            $tarif = $penduduk->status_warga === 'Pendatang' ? $tarifPendatang : $tarifTetap;

            for ($bulan = 1; $bulan <= 12; $bulan++) {
                // Bulan 1 s/d 9 sebagian besar lunas, bulan 10 bervariasi, 11-12 belum lunas
                $isPaid = ($bulan < 10) || ($bulan === 10 && $index % 2 === 0);

                $tanggalBayar = $isPaid ? sprintf('%04d-%02d-05', $tahun, $bulan) : null;
                $nomorKwitansi = $isPaid ? sprintf('KW-%02d%02d-%04d', $tahun % 100, $bulan, ($index + 1) * 100 + $bulan) : null;

                IuranWarga::firstOrCreate(
                    [
                        'penduduk_id' => $penduduk->id,
                        'bulan' => $bulan,
                        'tahun' => $tahun,
                    ],
                    [
                        'tarif_iuran_id' => $tarif->id,
                        'nominal' => $tarif->nominal,
                        'status' => $isPaid ? 'Lunas' : 'Belum Lunas',
                        'metode_pembayaran' => $isPaid ? ($index % 3 === 0 ? 'Transfer' : 'Tunai') : null,
                        'tanggal_bayar' => $tanggalBayar,
                        'nomor_kwitansi' => $nomorKwitansi,
                        'catatan' => $isPaid ? 'Pembayaran rutin bulanan' : null,
                        'user_id' => $isPaid ? $admin?->id : null,
                    ]
                );
            }
        }
    }
}
