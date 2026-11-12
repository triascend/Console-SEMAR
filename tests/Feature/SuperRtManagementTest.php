<?php

namespace Tests\Feature;

use App\Models\Rt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SuperRtManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private User $ketuaRT14;
    private Rt $rt14;

    protected function setUp(): void
    {
        parent::setUp();

        $this->rt14 = Rt::factory()->create([
            'nama_rt' => 'RT 14',
            'nomor_rt' => '14',
            'slug' => 'rt14-test',
        ]);

        $this->superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'email' => 'superadmin@triascend.local',
            'jabatan' => 'Super Admin',
            'rt_id' => null,
        ]);

        $this->ketuaRT14 = User::factory()->create([
            'role' => 'admin',
            'email' => 'ketua@rt14.local',
            'jabatan' => 'Ketua RT',
            'rt_id' => $this->rt14->id,
        ]);
    }

    public function test_super_admin_can_view_rts_list(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/admin/super/rts');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Super/Rts/Index')
            ->has('rts')
            ->has('availableModules')
        );
    }

    public function test_non_super_admin_is_forbidden_from_super_rts_route(): void
    {
        $response = $this->actingAs($this->ketuaRT14)->get('/admin/super/rts');

        $response->assertStatus(403);
    }

    public function test_super_admin_can_register_new_rt_and_ketua_account(): void
    {
        $response = $this->actingAs($this->superAdmin)->post('/admin/super/rts', [
            'nama_rt' => 'RT 15',
            'nomor_rt' => '15',
            'nomor_rw' => '08',
            'nama_lingkungan' => 'Cluster Melati',
            'kelurahan' => 'Pasir Angin',
            'kecamatan' => 'Cileungsi',
            'kabupaten_kota' => 'Kab. Bogor',
            'provinsi' => 'Jawa Barat',
            'slug' => 'rt15',
            'status_aktif' => true,
            'keterangan' => 'Mitra baru Triascend',
            'modules' => [
                'penduduk' => true,
                'keuangan' => false, // dinonaktifkan khusus RT 15
                'iuran' => true,
                'pengaduan' => true,
                'laporan' => true,
            ],
            // Akun Ketua RT Baru
            'ketua_name' => 'Budi Sudarsono',
            'ketua_email' => 'budi@rt15.local',
            'ketua_no_hp' => '081233334444',
            'ketua_password' => 'secret123',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('rts', [
            'slug' => 'rt15',
            'nama_lingkungan' => 'Cluster Melati',
        ]);

        $rt15 = Rt::where('slug', 'rt15')->firstOrFail();
        $this->assertFalse($rt15->modules['keuangan']);
        $this->assertTrue($rt15->modules['penduduk']);

        $this->assertDatabaseHas('users', [
            'email' => 'budi@rt15.local',
            'name' => 'Budi Sudarsono',
            'role' => 'admin',
            'jabatan' => 'Ketua RT',
            'rt_id' => $rt15->id,
        ]);

        $ketua15 = User::where('email', 'budi@rt15.local')->firstOrFail();
        $this->assertTrue(Hash::check('secret123', $ketua15->password));
    }

    public function test_super_admin_can_update_rt_details(): void
    {
        $response = $this->actingAs($this->superAdmin)->put("/admin/super/rts/{$this->rt14->id}", [
            'nama_rt' => 'RT 14 Reborn',
            'nomor_rt' => '14',
            'nomor_rw' => '09',
            'nama_lingkungan' => 'Perumahan Griya Indah Asri',
            'kelurahan' => 'Cileungsi Kidul',
            'kecamatan' => 'Cileungsi',
            'kabupaten_kota' => 'Kab. Bogor',
            'provinsi' => 'Jawa Barat',
            'slug' => 'rt14-reborn',
        ]);

        $response->assertRedirect();
        $this->rt14->refresh();
        $this->assertEquals('RT 14 Reborn', $this->rt14->nama_rt);
        $this->assertEquals('rt14-reborn', $this->rt14->slug);
    }

    public function test_super_admin_can_update_rt_modules_and_route_protection_works(): void
    {
        // 1. Matikan modul keuangan khusus untuk RT 14
        $response = $this->actingAs($this->superAdmin)->put("/admin/super/rts/{$this->rt14->id}/modules", [
            'modules' => [
                'penduduk' => true,
                'keuangan' => false,
                'iuran' => true,
                'pengaduan' => true,
                'laporan' => true,
            ],
        ]);

        $response->assertRedirect();
        $this->rt14->refresh();
        $this->assertFalse($this->rt14->modules['keuangan']);

        // 2. Ketua RT 14 mencoba mengakses modul keuangan -> 403 Forbidden
        $responseKeuangan = $this->actingAs($this->ketuaRT14)->get('/admin/keuangan');
        $responseKeuangan->assertStatus(403);

        // 3. Modul penduduk tetap aktif untuk Ketua RT 14 -> 200 OK
        $responsePenduduk = $this->actingAs($this->ketuaRT14)->get('/admin/penduduk');
        $responsePenduduk->assertStatus(200);
    }

    public function test_super_admin_can_toggle_rt_status(): void
    {
        $this->assertTrue($this->rt14->status_aktif);

        $response = $this->actingAs($this->superAdmin)->put("/admin/super/rts/{$this->rt14->id}/status");
        $response->assertRedirect();

        $this->rt14->refresh();
        $this->assertFalse($this->rt14->status_aktif);
    }
}
