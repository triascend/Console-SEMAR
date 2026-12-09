<?php

namespace Tests\Feature;

use App\Models\IuranWarga;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\TarifIuran;
use App\Models\User;
use App\Services\IuranService;
use App\Services\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomTarifWargaTest extends TestCase
{
    use RefreshDatabase;

    private Rt $rt;
    private User $admin;
    private TarifIuran $tarifTetap;
    private TarifIuran $tarifUsaha;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleManager::class)->ensureDefaultsSeeded();

        $this->rt = Rt::first() ?? Rt::create([
            'nama_rt' => 'RT 14 RW 05',
            'nomor_rt' => '14',
            'nomor_rw' => '05',
            'slug' => 'rt14',
            'status_aktif' => true,
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'jabatan' => 'Ketua RT',
            'rt_id' => $this->rt->id,
            'rt' => '14',
        ]);

        $this->tarifTetap = TarifIuran::create([
            'rt_id' => $this->rt->id,
            'nama_tarif' => 'Iuran Warga Tetap',
            'nominal' => 50000,
            'target_warga' => 'Tetap',
            'is_active' => true,
        ]);

        $this->tarifUsaha = TarifIuran::create([
            'rt_id' => $this->rt->id,
            'nama_tarif' => 'Iuran Ruko / Usaha',
            'nominal' => 100000,
            'target_warga' => 'Khusus',
            'is_active' => true,
        ]);
    }

    public function test_admin_can_assign_kategori_tarif_usaha_and_preserve_paid_bills(): void
    {
        $penduduk = Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3201010101010101',
            'nama_lengkap' => 'Budi Pemilik Ruko',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Ruko Blok A1',
            'status_aktif' => 'Aktif',
        ]);

        $paidBill = IuranWarga::create([
            'rt_id' => $this->rt->id,
            'penduduk_id' => $penduduk->id,
            'tarif_iuran_id' => $this->tarifTetap->id,
            'bulan' => 1,
            'tahun' => 2026,
            'nominal' => 50000,
            'status' => 'Lunas',
            'tanggal_bayar' => '2026-01-05',
        ]);

        $unpaidBill = IuranWarga::create([
            'rt_id' => $this->rt->id,
            'penduduk_id' => $penduduk->id,
            'tarif_iuran_id' => $this->tarifTetap->id,
            'bulan' => 2,
            'tahun' => 2026,
            'nominal' => 50000,
            'status' => 'Belum Lunas',
        ]);

        $response = $this->actingAs($this->admin)->put("/admin/iuran/warga/{$penduduk->id}/tarif", [
            'mode' => 'kategori',
            'tarif_iuran_id' => $this->tarifUsaha->id,
            'catatan_iuran_custom' => 'Punya ruko kelontong',
            'tahun' => 2026,
            'apply_to_unpaid' => true,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('penduduk', [
            'id' => $penduduk->id,
            'tarif_iuran_id' => $this->tarifUsaha->id,
            'nominal_iuran_custom' => null,
            'catatan_iuran_custom' => 'Punya ruko kelontong',
        ]);

        // Tagihan Lunas tetap 50.000
        $this->assertDatabaseHas('iuran_warga', [
            'id' => $paidBill->id,
            'nominal' => 50000,
            'status' => 'Lunas',
        ]);

        // Tagihan Belum Lunas berubah menjadi 100.000 & tarif Usaha
        $this->assertDatabaseHas('iuran_warga', [
            'id' => $unpaidBill->id,
            'tarif_iuran_id' => $this->tarifUsaha->id,
            'nominal' => 100000,
            'status' => 'Belum Lunas',
        ]);
    }

    public function test_admin_can_assign_custom_nominal_and_generate_future_bills_with_it(): void
    {
        $penduduk = Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3201010101010102',
            'nama_lengkap' => 'Siti Usaha Besar',
            'status_warga' => 'Pendatang (Kos)',
            'alamat_domisili' => 'Ruko Blok B2',
            'status_aktif' => 'Aktif',
        ]);

        $response = $this->actingAs($this->admin)->put("/admin/iuran/warga/{$penduduk->id}/tarif", [
            'mode' => 'custom',
            'nominal_iuran_custom' => 150000,
            'catatan_iuran_custom' => 'Kesepakatan khusus 2 ruko',
            'tahun' => 2026,
            'apply_to_unpaid' => true,
        ]);

        $response->assertRedirect();

        app(IuranService::class)->ensureBillingGenerated(2027, $this->rt->id);

        $this->assertDatabaseHas('iuran_warga', [
            'penduduk_id' => $penduduk->id,
            'tahun' => 2027,
            'bulan' => 1,
            'nominal' => 150000,
        ]);
    }

    public function test_admin_can_reset_tarif_back_to_auto(): void
    {
        $penduduk = Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3201010101010103',
            'nama_lengkap' => 'Andi Reset Tarif',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok C3',
            'status_aktif' => 'Aktif',
            'tarif_iuran_id' => $this->tarifUsaha->id,
            'nominal_iuran_custom' => 150000,
        ]);

        $unpaidBill = IuranWarga::create([
            'rt_id' => $this->rt->id,
            'penduduk_id' => $penduduk->id,
            'tarif_iuran_id' => $this->tarifUsaha->id,
            'bulan' => 3,
            'tahun' => 2026,
            'nominal' => 150000,
            'status' => 'Belum Lunas',
        ]);

        $response = $this->actingAs($this->admin)->put("/admin/iuran/warga/{$penduduk->id}/tarif", [
            'mode' => 'auto',
            'tahun' => 2026,
            'apply_to_unpaid' => true,
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('penduduk', [
            'id' => $penduduk->id,
            'tarif_iuran_id' => null,
            'nominal_iuran_custom' => null,
        ]);

        $this->assertDatabaseHas('iuran_warga', [
            'id' => $unpaidBill->id,
            'tarif_iuran_id' => $this->tarifTetap->id,
            'nominal' => 50000,
        ]);
    }
}
