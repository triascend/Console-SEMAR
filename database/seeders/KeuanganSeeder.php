<?php

namespace Database\Seeders;

use App\Models\Keuangan;
use App\Models\User;
use Illuminate\Database\Seeder;

class KeuanganSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::first();
        if (!$admin) {
            $this->call(AdminUserSeeder::class);
            $admin = User::first();
        }

        $transactions = [
            [
                'jenis_transaksi' => 'Masuk',
                'kategori' => 'Kas Awal RT',
                'nominal' => 2500000.00,
                'keterangan' => 'Saldo awal kas periode kepengurusan 2026',
                'tanggal_transaksi' => '2026-10-01',
                'user_id' => $admin->id,
            ],
            [
                'jenis_transaksi' => 'Masuk',
                'kategori' => 'Iuran Warga Oktober',
                'nominal' => 1250000.00,
                'keterangan' => 'Iuran sampah & keamanan bulan Oktober',
                'tanggal_transaksi' => '2026-10-15',
                'user_id' => $admin->id,
            ],
            [
                'jenis_transaksi' => 'Keluar',
                'kategori' => 'Perbaikan Fasilitas',
                'nominal' => 350000.00,
                'keterangan' => 'Pembelian lampu jalan & fitting baru',
                'tanggal_transaksi' => '2026-10-20',
                'user_id' => $admin->id,
            ],
            [
                'jenis_transaksi' => 'Masuk',
                'kategori' => 'Iuran Warga November',
                'nominal' => 1400000.00,
                'keterangan' => 'Iuran sampah & keamanan bulan November',
                'tanggal_transaksi' => '2026-11-05',
                'user_id' => $admin->id,
            ],
        ];

        foreach ($transactions as $tx) {
            Keuangan::create($tx);
        }
    }
}
