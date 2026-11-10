<?php

namespace Tests\Feature;

use App\Models\Penduduk;
use App\Models\TarifIuran;
use App\Models\User;
use App\Services\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminIuranUiTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Penduduk $penduduk;
    private TarifIuran $tarif;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();

        app(ModuleManager::class)->ensureDefaultsSeeded();

        $this->penduduk = Penduduk::create([
            'nama_lengkap' => 'Budi Santoso',
            'status_warga' => 'Lokal',
            'alamat_rumah' => 'Jl. Mawar No 01 RT 02',
            'no_hp' => '081234567890',
        ]);

        $this->tarif = TarifIuran::create([
            'nama_tarif' => 'Iuran Warga Tetap',
            'nominal' => 50000,
            'target_warga' => 'Lokal',
            'is_active' => true,
        ]);
    }

    public function test_guest_cannot_access_admin_iuran(): void
    {
        $response = $this->get('/admin/iuran');
        $response->assertRedirect('/login');
    }

    public function test_admin_can_view_iuran_matrix_page(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/iuran');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Iuran/Index')
            ->has('matrix.residents')
            ->has('matrix.stats')
            ->has('tarifList')
        );
    }

    public function test_admin_can_process_payment_via_controller(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/iuran/bayar', [
            'penduduk_id' => $this->penduduk->id,
            'tahun' => 2026,
            'bulan' => [1, 2],
            'metode_pembayaran' => 'Tunai',
            'catatan' => 'Bayar bulan 1 dan 2',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('iuran_warga', [
            'penduduk_id' => $this->penduduk->id,
            'bulan' => 1,
            'tahun' => 2026,
            'status' => 'Lunas',
        ]);
        $this->assertDatabaseHas('keuangan', [
            'kategori' => 'Iuran Warga',
            'nominal' => 100000,
        ]);
    }

    public function test_admin_can_create_custom_tarif(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/iuran/tarif', [
            'nama_tarif' => 'Tarif Khusus Lansia',
            'nominal' => 25000,
            'target_warga' => 'Khusus',
            'keterangan' => 'Keringanan khusus lansia',
            'is_active' => true,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('tarif_iuran', [
            'nama_tarif' => 'Tarif Khusus Lansia',
            'nominal' => 25000,
        ]);
    }

    public function test_cannot_access_iuran_when_module_disabled(): void
    {
        app(ModuleManager::class)->toggle('iuran', false);

        $response = $this->actingAs($this->admin)->get('/admin/iuran');
        $response->assertStatus(403);
    }
}
