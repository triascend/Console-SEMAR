<?php

namespace Database\Seeders;

use App\Models\Rt;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // 0. Master Data RT 14
        $rt14 = Rt::firstOrCreate(
            ['slug' => 'rt14'],
            [
                'nama_rt' => 'RT 14',
                'nama_rw' => 'RW 03',
                'kelurahan' => 'Terban',
                'kecamatan' => 'Gondokusuman',
                'kota' => 'Kota Yogyakarta',
                'provinsi' => 'D.I. Yogyakarta',
                'kode_pos' => '55223',
                'nama_ketua_rt' => 'Ketua RT 14 Terban',
                'no_hp_ketua_rt' => '0812-2233-4455',
                'status_aktif' => true,
            ]
        );

        // 1. Super Admin (Pengelola Platform / Developer - Tidak terikat pada satu RT)
        User::updateOrCreate(
            ['email' => 'superadmin@gria14.local'],
            [
                'name' => 'Super Admin Platform',
                'jabatan' => 'Super Admin',
                'role' => 'super_admin',
                'rt_id' => null,
                'rt' => null,
                'created_by' => null,
                'permissions' => ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'laporan', 'pengurus', 'modul'],
                'no_hp' => '081112223334',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // 2. Ketua RT 14 (Administrator RT 14)
        $ketua = User::updateOrCreate(
            ['email' => 'admin@rt.local'],
            [
                'name' => 'Bambang Irawan (Ketua RT 14)',
                'jabatan' => 'Ketua RT',
                'role' => 'admin',
                'rt_id' => $rt14->id,
                'rt' => '14',
                'created_by' => null,
                'permissions' => ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'laporan', 'pengurus'],
                'no_hp' => '081234567890',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // 3. Bendahara RT 14 (Staf yang dibuat oleh Ketua RT 14)
        User::updateOrCreate(
            ['email' => 'bendahara@gria14.local'],
            [
                'name' => 'Siti Nurhaliza (Bendahara RT 14)',
                'jabatan' => 'Bendahara',
                'role' => 'admin',
                'rt_id' => $rt14->id,
                'rt' => '14',
                'created_by' => $ketua->id,
                'permissions' => ['iuran', 'keuangan', 'laporan'],
                'no_hp' => '081298765432',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
    }
}
