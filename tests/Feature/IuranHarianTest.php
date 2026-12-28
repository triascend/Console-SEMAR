<?php

namespace Tests\Feature;

use App\Models\IuranHarian;
use App\Models\Keuangan;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\User;
use App\Services\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IuranHarianTest extends TestCase
{
    use RefreshDatabase;

    private Rt $rt;
    private User $admin;
    private Penduduk $wargaTetap;
    private Penduduk $wargaPendatang;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleManager::class)->ensureDefaultsSeeded();

        $this->rt = Rt::first() ?? Rt::create([
            'nama_rt' => 'GRIYA RT14',
            'slug' => 'rt14',
            'status_aktif' => true,
        ]);

        $this->admin = User::factory()->create([
            'role' => 'admin',
            'jabatan' => 'Ketua RT',
            'rt_id' => $this->rt->id,
            'rt' => '14',
        ]);

        $this->wargaTetap = Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3471140101800001',
            'no_kk' => '3471140101809999',
            'nama_lengkap' => 'Budi Tetap',
            'hubungan_keluarga' => 'Kepala Keluarga',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok A1',
            'no_hp' => '081234567890',
            'status_aktif' => 'Aktif',
        ]);

        $this->wargaPendatang = Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3471140101950002',
            'no_kk' => '3471140101958888',
            'nama_lengkap' => 'Andi Pendatang',
            'hubungan_keluarga' => 'Kepala Keluarga',
            'status_warga' => 'Pendatang',
            'alamat_domisili' => 'Kos Melati 2',
            'no_hp' => '081298765432',
            'status_aktif' => 'Aktif',
        ]);
    }

    public function test_harian_tab_renders_sparse_matrix_and_accurate_monthly_kpis(): void
    {
        $res = $this->actingAs($this->admin)->get('/admin/iuran?tab=harian&tahun=2026&bulan=12');

        $res->assertOk();
        $res->assertInertia(fn ($page) => $page
            ->component('Admin/Iuran/Index')
            ->where('tab', 'harian')
            ->where('matrixHarian.days_in_month', 31)
            ->has('matrixHarian.residents', 2)
            // 31 * 2000 (62.000) + 31 * 3000 (93.000) = 155.000
            ->where('matrixHarian.stats.total_estimasi', 155000)
            ->where('matrixHarian.stats.total_terkumpul', 0)
            ->where('matrixHarian.stats.total_tunggakan', 155000)
        );
    }

    public function test_multi_day_payment_and_cancellation_sync_with_buku_kas_keuangan(): void
    {
        // Bayar 4 hari (tgl 1, 2, 3, dan 5 Desember 2026) untuk Warga Tetap (4 x Rp 2.000 = Rp 8.000)
        $payRes = $this->actingAs($this->admin)->post('/admin/iuran/harian/bayar', [
            'penduduk_id' => $this->wargaTetap->id,
            'tahun' => 2026,
            'bulan' => 12,
            'hari' => [1, 2, 3, 5],
            'metode_pembayaran' => 'Tunai',
            'catatan' => 'Setoran minggu pertama',
        ]);

        $payRes->assertRedirect();
        $payRes->assertSessionHas('kwitansi');

        $this->assertSame(4, IuranHarian::where('penduduk_id', $this->wargaTetap->id)->count());

        $keuangan = Keuangan::where('kategori', 'Iuran Harian Warga')->firstOrFail();
        $this->assertEquals(8000.0, (float) $keuangan->nominal);
        $this->assertStringContainsString('Tgl 1-3, 5 Desember 2026', $keuangan->keterangan);

        // Batalkan 1 hari (tgl 5) -> sisa 3 hari, kas berkurang menjadi Rp 6.000
        $dayFive = IuranHarian::where('penduduk_id', $this->wargaTetap->id)->where('hari', 5)->firstOrFail();
        $cancelRes = $this->actingAs($this->admin)->delete("/admin/iuran/harian/{$dayFive->id}/batal");
        $cancelRes->assertRedirect();

        $this->assertSame(3, IuranHarian::where('penduduk_id', $this->wargaTetap->id)->count());
        $this->assertEquals(6000.0, (float) $keuangan->fresh()->nominal);
    }

    public function test_custom_daily_tariff_is_isolated_from_monthly_tariff(): void
    {
        $this->wargaTetap->update(['nominal_iuran_custom' => 75000]);

        $res = $this->actingAs($this->admin)->put("/admin/iuran/warga/{$this->wargaTetap->id}/tarif", [
            'jenis_periode' => 'harian',
            'mode' => 'custom',
            'nominal_iuran_custom' => 5000,
            'catatan_iuran_custom' => 'Usaha Warung Makan Harian',
            'tahun' => 2026,
        ]);

        $res->assertRedirect();

        $fresh = $this->wargaTetap->fresh();
        $this->assertEquals(5000.0, (float) $fresh->nominal_harian_custom);
        $this->assertEquals(75000.0, (float) $fresh->nominal_iuran_custom);
        $this->assertSame('Usaha Warung Makan Harian', $fresh->catatan_harian_custom);
    }
}
