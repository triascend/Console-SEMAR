<?php

namespace Tests\Feature;

use App\Models\Keuangan;
use App\Models\Penduduk;
use App\Models\TarifIuran;
use App\Models\User;
use App\Services\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
        app(ModuleManager::class)->ensureDefaultsSeeded();

        Penduduk::create([
            'nama_lengkap' => 'Budi Santoso',
            'status_warga' => 'Lokal',
            'alamat_rumah' => 'Jl. Mawar 01 RT 02',
            'no_hp' => '081234567890',
        ]);

        TarifIuran::create([
            'nama_tarif' => 'Iuran Warga Tetap',
            'nominal' => 50000,
            'target_warga' => 'Lokal',
            'is_active' => true,
        ]);

        Keuangan::create([
            'user_id' => $this->admin->id,
            'tanggal_transaksi' => '2026-06-01',
            'jenis_transaksi' => 'Masuk',
            'kategori' => 'Iuran Warga',
            'nominal' => 50000,
            'keterangan' => 'Iuran bulan Juni Budi',
        ]);
    }

    public function test_guest_cannot_access_laporan(): void
    {
        $response = $this->get('/admin/laporan');
        $response->assertRedirect('/login');
    }

    public function test_admin_can_access_laporan_index(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/laporan');
        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Laporan/Index')
            ->has('keuanganLpj')
            ->has('iuranRecap')
            ->has('pendudukRecap')
            ->has('filters')
            ->has('availableYears')
        );
    }

    public function test_admin_can_download_keuangan_csv(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/laporan/export/csv?type=keuangan&tahun=2026');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('laporan-kas-rt-2026.csv', $response->headers->get('Content-Disposition'));
    }

    public function test_admin_can_download_iuran_csv(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/laporan/export/csv?type=iuran&tahun=2026');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('rekap-iuran-warga-2026.csv', $response->headers->get('Content-Disposition'));
    }

    public function test_admin_can_download_penduduk_csv(): void
    {
        $response = $this->actingAs($this->admin)->get('/admin/laporan/export/csv?type=penduduk');
        $response->assertStatus(200);
        $this->assertStringContainsString('text/csv', $response->headers->get('Content-Type'));
        $this->assertStringContainsString('buku-induk-penduduk.csv', $response->headers->get('Content-Disposition'));
    }

    public function test_admin_can_view_printable_a4_html(): void
    {
        User::factory()->create([
            'name' => 'Bambang Irawan',
            'jabatan' => 'Ketua RT',
        ]);

        // 1. Cetak Keuangan
        $response = $this->actingAs($this->admin)->get('/admin/laporan/cetak?type=keuangan&tahun=2026');
        $response->assertStatus(200);
        $response->assertSee('RUKUN TETANGGA 02 / RW 03');
        $response->assertSee('LAPORAN PERTANGGUNGJAWABAN KAS');
        $response->assertSee('Bambang Irawan');

        // 2. Cetak Iuran
        $resIuran = $this->actingAs($this->admin)->get('/admin/laporan/cetak?type=iuran&tahun=2026');
        $resIuran->assertStatus(200);
        $resIuran->assertSee('REKAPITULASI IURAN WARGA');

        // 3. Cetak Penduduk
        $resPenduduk = $this->actingAs($this->admin)->get('/admin/laporan/cetak?type=penduduk');
        $resPenduduk->assertStatus(200);
        $resPenduduk->assertSee('BUKU INDUK DATA WARGA');
    }

    public function test_cannot_access_laporan_when_module_disabled(): void
    {
        app(ModuleManager::class)->toggle('laporan', false);

        $response = $this->actingAs($this->admin)->get('/admin/laporan');
        $response->assertStatus(403);
    }
}
