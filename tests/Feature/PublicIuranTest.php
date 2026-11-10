<?php

namespace Tests\Feature;

use App\Models\Penduduk;
use App\Models\TarifIuran;
use App\Services\IuranService;
use App\Services\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicIuranTest extends TestCase
{
    use RefreshDatabase;

    private Penduduk $penduduk;
    private TarifIuran $tarif;

    protected function setUp(): void
    {
        parent::setUp();

        app(ModuleManager::class)->ensureDefaultsSeeded();

        $this->penduduk = Penduduk::create([
            'nama_lengkap' => 'Siti Aminah',
            'status_warga' => 'Lokal',
            'alamat_rumah' => 'Jl. Mawar No 10 RT 02',
            'no_hp' => '081298765432',
        ]);

        $this->tarif = TarifIuran::create([
            'nama_tarif' => 'Iuran Warga Tetap',
            'nominal' => 50000,
            'target_warga' => 'Lokal',
            'is_active' => true,
        ]);
    }

    public function test_public_user_can_access_cek_iuran_page(): void
    {
        $response = $this->get('/cek-iuran');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Public/CekIuran')
            ->has('matrix.stats')
            ->has('matrix.residents')
        );
    }

    public function test_public_user_can_search_their_own_iuran_by_name(): void
    {
        $response = $this->get('/cek-iuran?search=Siti+Aminah');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Public/CekIuran')
            ->where('matrix.residents.0.nama_lengkap', 'Siti Aminah')
            ->where('matrix.residents.0.alamat_rumah', 'Jl. Mawar No 10 RT 02')
        );
    }

    public function test_public_cannot_access_cek_iuran_when_module_disabled(): void
    {
        app(ModuleManager::class)->toggle('iuran', false);

        $response = $this->get('/cek-iuran');
        $response->assertStatus(403);
    }
}
