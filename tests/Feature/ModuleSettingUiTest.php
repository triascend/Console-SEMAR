<?php

namespace Tests\Feature;

use App\Models\SystemModule;
use App\Models\User;
use App\Services\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleSettingUiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'role' => 'super_admin',
            'jabatan' => 'Super Admin',
        ]);

        app(ModuleManager::class)->ensureDefaultsSeeded();
    }

    public function test_guest_cannot_access_module_settings(): void
    {
        $response = $this->get('/admin/pengaturan/modul');
        $response->assertRedirect('/login');
    }

    public function test_admin_can_view_module_settings(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/pengaturan/modul');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Pengaturan/Modul')
            ->has('modules', count(ModuleManager::DEFAULT_MODULES))
        );
    }

    public function test_admin_can_toggle_non_core_module(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/pengaturan/modul/toggle', [
            'key' => 'iuran',
            'is_active' => false,
        ]);

        $response->assertRedirect();
        $this->assertFalse(app(ModuleManager::class)->isEnabled('iuran'));
    }

    public function test_admin_cannot_disable_core_module(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/pengaturan/modul/toggle', [
            'key' => 'penduduk',
            'is_active' => false,
        ]);

        $response->assertRedirect();
        // Core module must remain active
        $this->assertTrue(app(ModuleManager::class)->isEnabled('penduduk'));
    }
}
