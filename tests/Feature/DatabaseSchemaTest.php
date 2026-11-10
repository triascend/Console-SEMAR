<?php

namespace Tests\Feature;

use App\Models\Keuangan;
use App\Models\Penduduk;
use App\Models\Pengaduan;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\KeuanganSeeder;
use Database\Seeders\PendudukSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_and_query_penduduk(): void
    {
        $penduduk = Penduduk::create([
            'nama_lengkap' => 'Budi Santoso',
            'status_warga' => 'Lokal',
            'alamat_rumah' => 'Jl. Mawar No 05 RT 02',
            'no_hp' => '081234567890',
        ]);

        $this->assertDatabaseHas('penduduk', [
            'id' => $penduduk->id,
            'nama_lengkap' => 'Budi Santoso',
            'alamat_rumah' => 'Jl. Mawar No 05 RT 02',
        ]);
    }

    public function test_can_create_and_query_keuangan_with_user_relationship(): void
    {
        $user = User::factory()->create();

        $keuangan = Keuangan::create([
            'jenis_transaksi' => 'Masuk',
            'kategori' => 'Iuran Bulanan',
            'nominal' => 150000.50,
            'keterangan' => 'Iuran kas warga November 2026',
            'tanggal_transaksi' => '2026-11-01',
            'user_id' => $user->id,
        ]);

        $this->assertDatabaseHas('keuangan', [
            'id' => $keuangan->id,
            'kategori' => 'Iuran Bulanan',
            'user_id' => $user->id,
        ]);
        $this->assertEquals($user->id, $keuangan->user->id);
    }

    public function test_can_create_pengaduan_with_penduduk_relationship(): void
    {
        $penduduk = Penduduk::create([
            'nama_lengkap' => 'Siti Aminah',
            'status_warga' => 'Lokal',
            'blok_rumah' => 'Blok B2 No 12',
            'no_hp' => '081298765432',
        ]);

        $pengaduan = Pengaduan::create([
            'tracking_id' => 'RT-2611-TEST1',
            'penduduk_id' => $penduduk->id,
            'judul_laporan' => 'Lampu Jalan Padam',
            'deskripsi' => 'Lampu jalan depan rumah padam sudah 2 hari.',
            'foto_bukti_path' => 'complaints/lampu.jpg',
            'status' => 'Menunggu',
            'tanggapan_admin' => null,
        ]);

        $this->assertDatabaseHas('pengaduan', [
            'tracking_id' => 'RT-2611-TEST1',
            'status' => 'Menunggu',
        ]);
        $this->assertEquals($penduduk->id, $pengaduan->penduduk->id);
        $this->assertCount(1, $penduduk->pengaduans);
    }

    public function test_seeders_populate_initial_data(): void
    {
        $this->seed(AdminUserSeeder::class);
        $this->seed(PendudukSeeder::class);
        $this->seed(KeuanganSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@rt.local',
        ]);
        $this->assertGreaterThanOrEqual(5, Penduduk::count());
        $this->assertGreaterThanOrEqual(1, Keuangan::count());
    }
}
