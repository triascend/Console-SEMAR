<?php

namespace Database\Seeders;

use App\Models\Penduduk;
use Illuminate\Database\Seeder;

class PendudukSeeder extends Seeder
{
    public function run(): void
    {
        $residents = [
            ['nama_lengkap' => 'Budi Santoso', 'status_warga' => 'Lokal', 'blok_rumah' => 'Blok A1 No 01', 'no_hp' => '081234567890'],
            ['nama_lengkap' => 'Budi Santoso', 'status_warga' => 'Pendatang', 'blok_rumah' => 'Blok C2 No 14', 'no_hp' => '081234567891'],
            ['nama_lengkap' => 'Siti Aminah', 'status_warga' => 'Lokal', 'blok_rumah' => 'Blok A2 No 03', 'no_hp' => '081398765432'],
            ['nama_lengkap' => 'Ahmad Hidayat', 'status_warga' => 'Lokal', 'blok_rumah' => 'Blok B1 No 07', 'no_hp' => '081122334455'],
            ['nama_lengkap' => 'Dewi Lestari', 'status_warga' => 'Pendatang', 'blok_rumah' => 'Blok B2 No 10', 'no_hp' => '081988776655'],
            ['nama_lengkap' => 'Eko Prasetyo', 'status_warga' => 'Lokal', 'blok_rumah' => 'Blok C1 No 02', 'no_hp' => '081544332211'],
            ['nama_lengkap' => 'Hendra Setiawan', 'status_warga' => 'Lokal', 'blok_rumah' => 'Blok C3 No 09', 'no_hp' => '081766554433'],
            ['nama_lengkap' => 'Rina Kartika', 'status_warga' => 'Lokal', 'blok_rumah' => 'Blok D1 No 04', 'no_hp' => '081877665544'],
            ['nama_lengkap' => 'Surya Saputra', 'status_warga' => 'Pendatang', 'blok_rumah' => 'Blok D2 No 08', 'no_hp' => '081900112233'],
            ['nama_lengkap' => 'Sri Wahyuni', 'status_warga' => 'Lokal', 'blok_rumah' => 'Blok E1 No 11', 'no_hp' => '081233445566'],
        ];

        foreach ($residents as $resident) {
            Penduduk::firstOrCreate(
                ['nama_lengkap' => $resident['nama_lengkap'], 'blok_rumah' => $resident['blok_rumah']],
                $resident
            );
        }
    }
}
