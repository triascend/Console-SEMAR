<?php

namespace Tests\Unit;

use App\Models\Keuangan;
use App\Models\Penduduk;
use App\Models\Pengaduan;
use App\Models\Rt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RtModelTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_rt_and_cast_attributes(): void
    {
        $rt = Rt::create([
            'nama_rt' => 'RT 99',
            'nomor_rt' => '99',
            'nomor_rw' => '08',
            'nama_lingkungan' => 'Lingkungan RT 99',
            'slug' => 'rt99',
            'status_aktif' => true,
        ]);

        $this->assertDatabaseHas('rts', [
            'slug' => 'rt99',
            'nomor_rt' => '99',
        ]);
        $this->assertTrue($rt->status_aktif);

        // Pastikan RT 14 default dari migrasi juga ada
        $this->assertDatabaseHas('rts', [
            'slug' => 'rt14',
            'nomor_rt' => '14',
        ]);
    }

    public function test_rt_has_relationships(): void
    {
        $rt = Rt::factory()->create([
            'slug' => 'rt-test-relasi',
        ]);

        $user = User::factory()->create([
            'rt_id' => $rt->id,
        ]);

        $penduduk = Penduduk::create([
            'rt_id' => $rt->id,
            'nik' => '3201000000000001',
            'no_kk' => '3201000000000002',
            'nama_lengkap' => 'Warga Test',
            'alamat_rumah' => 'Blok A No. 1',
            'status_warga' => 'Tetap',
        ]);

        $this->assertTrue($rt->users->contains($user));
        $this->assertTrue($rt->penduduk->contains($penduduk));
    }
}
