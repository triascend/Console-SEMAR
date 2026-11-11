<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Super Admin (Pengelola Platform / Developer)
        User::updateOrCreate(
            ['email' => 'superadmin@gria14.local'],
            [
                'name' => 'Super Admin Platform',
                'jabatan' => 'Super Admin',
                'role' => 'super_admin',
                'permissions' => ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'laporan', 'pengurus', 'modul'],
                'no_hp' => '081112223334',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );

        // 2. Ketua RT 14 (Administrator RT)
        $ketua = User::updateOrCreate(
            ['email' => 'admin@rt.local'],
            [
                'name' => 'Bambang Irawan (Ketua RT 14)',
                'jabatan' => 'Ketua RT',
                'role' => 'admin',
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
