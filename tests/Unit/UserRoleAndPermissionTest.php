<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UserRoleAndPermissionTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_role_and_helper(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'super_admin',
            'jabatan' => 'Super Admin',
        ]);

        $this->assertTrue($superAdmin->isSuperAdmin());
        $this->assertTrue($superAdmin->hasPermission('modul'));
        $this->assertTrue($superAdmin->hasPermission('penduduk'));
        $this->assertTrue($superAdmin->hasPermission('keuangan'));
    }

    public function test_ketua_rt_has_all_operational_permissions(): void
    {
        $ketua = User::factory()->create([
            'role' => 'admin',
            'jabatan' => 'Ketua RT',
        ]);

        $this->assertFalse($ketua->isSuperAdmin());
        $this->assertTrue($ketua->isKetuaRT());
        $this->assertTrue($ketua->hasPermission('penduduk'));
        $this->assertTrue($ketua->hasPermission('iuran'));
        $this->assertTrue($ketua->hasPermission('keuangan'));
        $this->assertTrue($ketua->hasPermission('pengaduan'));
        $this->assertTrue($ketua->hasPermission('laporan'));
        $this->assertTrue($ketua->hasPermission('pengurus'));
        // Ketua RT cannot manage system modules
        $this->assertFalse($ketua->hasPermission('modul'));
    }

    public function test_staff_bendahara_only_has_assigned_permissions(): void
    {
        $bendahara = User::factory()->create([
            'role' => 'admin',
            'jabatan' => 'Bendahara',
            'permissions' => ['iuran', 'keuangan', 'laporan'],
        ]);

        $this->assertFalse($bendahara->isSuperAdmin());
        $this->assertFalse($bendahara->isKetuaRT());

        $this->assertTrue($bendahara->hasPermission('iuran'));
        $this->assertTrue($bendahara->hasPermission('keuangan'));
        $this->assertTrue($bendahara->hasPermission('laporan'));

        $this->assertFalse($bendahara->hasPermission('penduduk'));
        $this->assertFalse($bendahara->hasPermission('pengaduan'));
        $this->assertFalse($bendahara->hasPermission('pengurus'));
        $this->assertFalse($bendahara->hasPermission('modul'));
    }

    public function test_legacy_user_with_null_permissions_gets_default_permissions(): void
    {
        $legacy = User::factory()->create([
            'role' => 'admin',
            'jabatan' => 'Staf Umum',
            'permissions' => null,
        ]);

        // Default legacy fallback gives standard operational menus
        $this->assertTrue($legacy->hasPermission('penduduk'));
        $this->assertFalse($legacy->hasPermission('modul'));
    }
}
