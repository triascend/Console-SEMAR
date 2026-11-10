<?php

namespace Tests\Feature;

use App\Models\SystemModule;
use App\Models\User;
use App\Services\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ModuleManagerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Seed basic system modules
        SystemModule::create([
            'key' => 'penduduk',
            'name' => 'Data Penduduk',
            'description' => 'Data master warga',
            'is_active' => true,
            'is_core' => true,
            'order' => 1,
        ]);

        SystemModule::create([
            'key' => 'keuangan',
            'name' => 'Kas & Keuangan',
            'description' => 'Pencatatan kas RT',
            'is_active' => true,
            'is_core' => false,
            'order' => 2,
        ]);

        SystemModule::create([
            'key' => 'iuran',
            'name' => 'Iuran Warga',
            'description' => 'Iuran bulanan warga',
            'is_active' => false,
            'is_core' => false,
            'order' => 3,
        ]);

        // Register dummy test routes with module.enabled middleware
        Route::middleware(['web', 'module.enabled:keuangan'])->get('/test-module-keuangan', function () {
            return response()->json(['status' => 'keuangan_ok']);
        });

        Route::middleware(['web', 'module.enabled:iuran'])->get('/test-module-iuran', function () {
            return response()->json(['status' => 'iuran_ok']);
        });
    }

    public function test_module_manager_identifies_enabled_and_disabled_modules(): void
    {
        $manager = app(ModuleManager::class);

        $this->assertTrue($manager->isEnabled('keuangan'));
        $this->assertTrue($manager->isEnabled('penduduk'));
        $this->assertFalse($manager->isEnabled('iuran'));
    }

    public function test_module_manager_returns_active_keys_map(): void
    {
        $manager = app(ModuleManager::class);
        $keys = $manager->getActiveKeys();

        $this->assertTrue($keys['penduduk']);
        $this->assertTrue($keys['keuangan']);
        $this->assertFalse($keys['iuran']);
    }

    public function test_route_accessible_when_module_is_enabled(): void
    {
        $response = $this->get('/test-module-keuangan');
        $response->assertStatus(200);
        $response->assertJson(['status' => 'keuangan_ok']);
    }

    public function test_route_forbidden_when_module_is_disabled(): void
    {
        $response = $this->get('/test-module-iuran');
        $response->assertStatus(403);
    }

    public function test_module_can_be_enabled_and_route_becomes_accessible(): void
    {
        $manager = app(ModuleManager::class);
        $manager->toggle('iuran', true);

        $this->assertTrue($manager->isEnabled('iuran'));

        $response = $this->get('/test-module-iuran');
        $response->assertStatus(200);
    }
}
