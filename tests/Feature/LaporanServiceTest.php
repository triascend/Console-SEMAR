<?php

namespace Tests\Feature;

use App\Models\Keuangan;
use App\Models\Penduduk;
use App\Models\TarifIuran;
use App\Services\LaporanService;
use App\Services\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanServiceTest extends TestCase
{
    use RefreshDatabase;

    private LaporanService $service;
    private \App\Models\User $user;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleManager::class)->ensureDefaultsSeeded();
        $this->service = app(LaporanService::class);
        $this->user = \App\Models\User::factory()->create();
    }

    public function test_can_get_keuangan_lpj_data(): void
    {
        Keuangan::create([
            'user_id' => $this->user->id,
            'tanggal_transaksi' => '2026-05-10',
            'jenis_transaksi' => 'Masuk',
            'kategori' => 'Iuran Warga',
            'nominal' => 200000,
            'keterangan' => 'Kas masuk Mei',
        ]);

        Keuangan::create([
            'user_id' => $this->user->id,
            'tanggal_transaksi' => '2026-05-15',
            'jenis_transaksi' => 'Keluar',
            'kategori' => 'Kebersihan',
            'nominal' => 50000,
            'keterangan' => 'Beli sapu dan kantong sampah',
        ]);

        $lpj = $this->service->getKeuanganLpj(2026, 5);

        $this->assertEquals(200000, $lpj['total_masuk']);
        $this->assertEquals(50000, $lpj['total_keluar']);
        $this->assertEquals(150000, $lpj['saldo_bersih']);
        $this->assertCount(2, $lpj['transaksi']);
        $this->assertEquals('Mei 2026', $lpj['periode_label']);
    }

    public function test_can_get_iuran_annual_recap_data(): void
    {
        TarifIuran::create([
            'nama_tarif' => 'Iuran Warga Tetap',
            'nominal' => 50000,
            'target_warga' => 'Lokal',
            'is_active' => true,
        ]);

        $penduduk = Penduduk::create([
            'nama_lengkap' => 'Ahmad Subarjo',
            'status_warga' => 'Lokal',
            'alamat_rumah' => 'Jl. Mawar 05 RT 02',
            'no_hp' => '081234567890',
        ]);

        $recap = $this->service->getIuranRecap(2026);

        $this->assertArrayHasKey('residents', $recap);
        $this->assertArrayHasKey('stats', $recap);
        $this->assertEquals(2026, $recap['tahun']);
        $this->assertNotEmpty($recap['residents']);
        $this->assertEquals('Ahmad Subarjo', $recap['residents'][0]['nama_lengkap']);
    }

    public function test_can_get_penduduk_demographic_data(): void
    {
        Penduduk::create([
            'nama_lengkap' => 'Joko Widodo',
            'status_warga' => 'Lokal',
            'alamat_rumah' => 'Jl. Anggrek 01',
            'no_hp' => '08111111111',
        ]);

        Penduduk::create([
            'nama_lengkap' => 'Bambang Sudirman',
            'status_warga' => 'Pendatang',
            'alamat_rumah' => 'Kost Melati Kamar 02',
            'no_hp' => '08222222222',
        ]);

        $recapAll = $this->service->getPendudukRecap();
        $this->assertEquals(2, $recapAll['total_penduduk']);
        $this->assertEquals(1, $recapAll['total_lokal']);
        $this->assertEquals(1, $recapAll['total_pendatang']);

        $recapLokal = $this->service->getPendudukRecap('Lokal');
        $this->assertCount(1, $recapLokal['residents']);
        $this->assertEquals('Joko Widodo', $recapLokal['residents'][0]['nama_lengkap']);
    }

    public function test_csv_sanitizes_formula_injection_characters(): void
    {
        $unsafeString1 = '=cmd|"/C calc"!A0';
        $unsafeString2 = '+123456';
        $unsafeString3 = '-SUM(A1:A10)';
        $unsafeString4 = '@malicious_link';
        $safeString = 'Keterangan normal kas warga';

        $this->assertStringStartsWith("'", $this->service->sanitizeForCsv($unsafeString1));
        $this->assertStringStartsWith("'", $this->service->sanitizeForCsv($unsafeString2));
        $this->assertStringStartsWith("'", $this->service->sanitizeForCsv($unsafeString3));
        $this->assertStringStartsWith("'", $this->service->sanitizeForCsv($unsafeString4));
        $this->assertEquals($safeString, $this->service->sanitizeForCsv($safeString));
    }
}
