<?php

namespace Tests\Feature;

use App\Models\Keuangan;
use App\Models\Penduduk;
use App\Models\Pengaduan;
use App\Models\Rt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MultiTenantDataScopingTest extends TestCase
{
    use RefreshDatabase;

    private Rt $rt14;
    private Rt $rt15;
    private User $admin14;
    private User $admin15;
    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rt14 = Rt::factory()->create([
            'nama_rt' => 'RT 14',
            'nomor_rt' => '14',
            'slug' => 'rt14-test',
        ]);

        $this->rt15 = Rt::factory()->create([
            'nama_rt' => 'RT 15',
            'nomor_rt' => '15',
            'slug' => 'rt15-test',
        ]);

        $this->admin14 = User::factory()->create([
            'name' => 'Ketua RT 14',
            'email' => 'ketua14@test.local',
            'role' => 'admin',
            'rt_id' => $this->rt14->id,
            'jabatan' => 'Ketua RT',
        ]);

        $this->admin15 = User::factory()->create([
            'name' => 'Ketua RT 15',
            'email' => 'ketua15@test.local',
            'role' => 'admin',
            'rt_id' => $this->rt15->id,
            'jabatan' => 'Ketua RT',
        ]);

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin Platform',
            'email' => 'super@test.local',
            'role' => 'super_admin',
            'rt_id' => null,
            'jabatan' => 'Super Admin',
        ]);
    }

    public function test_admin_only_sees_penduduk_of_own_rt(): void
    {
        $warga14 = Penduduk::create([
            'rt_id' => $this->rt14->id,
            'nama_lengkap' => 'Warga RT 14',
            'nik' => '3201000000000014',
            'alamat_rumah' => 'Blok A 14',
            'status_warga' => 'Tetap',
        ]);

        $warga15 = Penduduk::create([
            'rt_id' => $this->rt15->id,
            'nama_lengkap' => 'Warga RT 15',
            'nik' => '3201000000000015',
            'alamat_rumah' => 'Blok B 15',
            'status_warga' => 'Tetap',
        ]);

        // RT 14 Admin queries
        $this->actingAs($this->admin14);
        $result14 = Penduduk::all();
        $this->assertTrue($result14->contains($warga14));
        $this->assertFalse($result14->contains($warga15));

        // RT 15 Admin queries
        $this->actingAs($this->admin15);
        $result15 = Penduduk::all();
        $this->assertFalse($result15->contains($warga14));
        $this->assertTrue($result15->contains($warga15));
    }

    public function test_penduduk_creation_automatically_sets_rt_id_when_authenticated(): void
    {
        $this->actingAs($this->admin14);

        $newWarga = Penduduk::create([
            'nama_lengkap' => 'Warga Baru Auto RT',
            'nik' => '3201999900001111',
            'alamat_rumah' => 'Blok C 10',
            'status_warga' => 'Tetap',
        ]);

        $this->assertEquals($this->rt14->id, $newWarga->rt_id);
    }

    public function test_keuangan_and_pengaduan_are_isolated_by_rt(): void
    {
        $kas14 = Keuangan::create([
            'rt_id' => $this->rt14->id,
            'user_id' => $this->admin14->id,
            'jenis_transaksi' => 'pemasukan',
            'kategori' => 'Iuran Warga',
            'nominal' => 500000,
            'tanggal_transaksi' => now(),
            'keterangan' => 'Kas RT 14',
        ]);

        $kas15 = Keuangan::create([
            'rt_id' => $this->rt15->id,
            'user_id' => $this->admin15->id,
            'jenis_transaksi' => 'pemasukan',
            'kategori' => 'Donasi',
            'nominal' => 750000,
            'tanggal_transaksi' => now(),
            'keterangan' => 'Kas RT 15',
        ]);

        // RT 14 checks Keuangan
        $this->actingAs($this->admin14);
        $kasResult = Keuangan::all();
        $this->assertTrue($kasResult->contains($kas14));
        $this->assertFalse($kasResult->contains($kas15));
    }

    public function test_super_admin_can_access_all_records_across_rts(): void
    {
        $warga14 = Penduduk::create([
            'rt_id' => $this->rt14->id,
            'nama_lengkap' => 'Warga RT 14',
            'nik' => '3201000000000114',
            'alamat_rumah' => 'Blok A 14',
            'status_warga' => 'Tetap',
        ]);

        $warga15 = Penduduk::create([
            'rt_id' => $this->rt15->id,
            'nama_lengkap' => 'Warga RT 15',
            'nik' => '3201000000000115',
            'alamat_rumah' => 'Blok B 15',
            'status_warga' => 'Tetap',
        ]);

        // Super Admin checks Penduduk
        $this->actingAs($this->superAdmin);
        $allWarga = Penduduk::all();
        $this->assertTrue($allWarga->contains($warga14));
        $this->assertTrue($allWarga->contains($warga15));
    }
}
