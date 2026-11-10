<?php

namespace Database\Seeders;

use App\Models\Penduduk;
use Illuminate\Database\Seeder;

class PendudukSeeder extends Seeder
{
    public function run(): void
    {
        $residents = [
            ['nama_lengkap' => 'Budi Santoso', 'status_warga' => 'Lokal', 'alamat_rumah' => 'Jl. Mawar No. 01 RT 02', 'no_hp' => '081234567890'],
            ['nama_lengkap' => 'Budi Santoso', 'status_warga' => 'Pendatang', 'alamat_rumah' => 'Jl. Melati No. 14 RT 02', 'no_hp' => '081234567891'],
            ['nama_lengkap' => 'Siti Aminah', 'status_warga' => 'Lokal', 'alamat_rumah' => 'Gang Masjid No. 03 RT 02', 'no_hp' => '081398765432'],
            ['nama_lengkap' => 'Ahmad Hidayat', 'status_warga' => 'Lokal', 'alamat_rumah' => 'Jl. Kenanga No. 07 RT 02', 'no_hp' => '081122334455'],
            ['nama_lengkap' => 'Dewi Lestari', 'status_warga' => 'Pendatang', 'alamat_rumah' => 'Jl. Anggrek No. 10 RT 02', 'no_hp' => '081988776655'],
            ['nama_lengkap' => 'Eko Prasetyo', 'status_warga' => 'Lokal', 'alamat_rumah' => 'Samping Pos Ronda RT 02', 'no_hp' => '081544332211'],
            ['nama_lengkap' => 'Hendra Setiawan', 'status_warga' => 'Lokal', 'alamat_rumah' => 'Jl. Cempaka No. 09 RT 02', 'no_hp' => '081766554433'],
            ['nama_lengkap' => 'Rina Kartika', 'status_warga' => 'Lokal', 'alamat_rumah' => 'Gang Dahlia No. 04 RT 02', 'no_hp' => '081877665544'],
            ['nama_lengkap' => 'Surya Saputra', 'status_warga' => 'Pendatang', 'alamat_rumah' => 'Jl. Flamboyan No. 08 RT 02', 'no_hp' => '081900112233'],
            ['nama_lengkap' => 'Sri Wahyuni', 'status_warga' => 'Lokal', 'alamat_rumah' => 'Dekat Balai Warga RT 02', 'no_hp' => '081233445566'],
        ];

        foreach ($residents as $resident) {
            Penduduk::firstOrCreate(
                ['nama_lengkap' => $resident['nama_lengkap'], 'alamat_rumah' => $resident['alamat_rumah']],
                $resident
            );
        }
    }
}
