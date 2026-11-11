<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminAndMenuPermissionMiddlewareTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;
    private User $ketuaRT;
    private User $bendahara;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'superadmin@test.local',
            'role' => 'super_admin',
            'jabatan' => 'Super Admin',
        ]);

        $this->ketuaRT = User::factory()->create([
            'name' => 'Ketua RT',
            'email' => 'ketua@test.local',
            'role' => 'admin',
            'jabatan' => 'Ketua RT',
            'permissions' => ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'laporan', 'pengurus'],
        ]);

        $this->bendahara = User::factory()->create([
            'name' => 'Bendahara RT',
            'email' => 'bendahara@test.local',
            'role' => 'admin',
            'jabatan' => 'Bendahara',
            'permissions' => ['iuran', 'keuangan', 'laporan'],
        ]);
    }

    public function test_super_admin_can_access_module_settings(): void
    {
        $response = $this->actingAs($this->superAdmin)->get('/admin/pengaturan/modul');
        $response->assertStatus(200);
    }

    public function test_non_super_admin_cannot_access_module_settings(): void
    {
        $response = $this->actingAs($this->ketuaRT)->get('/admin/pengaturan/modul');
        $response->assertStatus(403);

        $responseBendahara = $this->actingAs($this->bendahara)->get('/admin/pengaturan/modul');
        $responseBendahara->assertStatus(403);
    }

    public function test_staff_can_access_allowed_menu(): void
    {
        $response = $this->actingAs($this->bendahara)->get('/admin/iuran');
        $response->assertStatus(200);
    }

    public function test_staff_is_forbidden_from_unauthorized_menu(): void
    {
        $response = $this->actingAs($this->bendahara)->get('/admin/penduduk');
        $response->assertStatus(403);
    }

    public function test_ketua_rt_can_access_operational_menus_and_pengurus(): void
    {
        $responsePenduduk = $this->actingAs($this->ketuaRT)->get('/admin/penduduk');
        $responsePenduduk->assertStatus(200);

        $responsePengurus = $this->actingAs($this->ketuaRT)->get('/admin/pengurus');
        $responsePengurus->assertStatus(200);
    }
}
