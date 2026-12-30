<?php

namespace Tests\Feature;

use App\Models\BankSampahKas;
use App\Models\BankSampahKategori;
use App\Models\BankSampahSetoran;
use App\Models\Keuangan;
use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\User;
use App\Services\BankSampahService;
use App\Services\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BankSampahTest extends TestCase
{
    use RefreshDatabase;

    private Rt $rt;
    private User $ketua;
    private Penduduk $wargaA;
    private Penduduk $wargaB;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleManager::class)->ensureDefaultsSeeded();

        $this->rt = Rt::first() ?? Rt::create([
            'nama_rt' => 'GRIYA RT14',
            'slug' => 'rt14',
            'status_aktif' => true,
        ]);

        $this->ketua = User::factory()->create([
            'role' => 'admin',
            'jabatan' => 'Ketua RT',
            'rt_id' => $this->rt->id,
            'rt' => '14',
        ]);

        $this->wargaA = Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3471140101801111',
            'no_kk' => '3471140101809991',
            'nama_lengkap' => 'Pak Joko Setor',
            'hubungan_keluarga' => 'Kepala Keluarga',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok B1',
            'no_hp' => '081211112222',
            'status_aktif' => 'Aktif',
        ]);

        $this->wargaB = Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3471140101852222',
            'no_kk' => '3471140101859992',
            'nama_lengkap' => 'Bu Siti Warga',
            'hubungan_keluarga' => 'Kepala Keluarga',
            'status_warga' => 'Pendatang',
            'alamat_domisili' => 'Blok B2',
            'status_aktif' => 'Aktif',
        ]);
    }

    public function test_custom_jenis_sampah_crud_add_edit_and_delete(): void
    {
        // Tambah jenis sampah
        $add = $this->actingAs($this->ketua)->post('/admin/bank-sampah/kategori', [
            'nama_jenis' => 'Tembaga Kabel',
            'satuan' => 'kg',
            'harga_per_satuan' => 45000,
            'keterangan' => 'Tembaga kupas bersih',
            'is_active' => true,
        ]);
        $add->assertRedirect();

        $kat = BankSampahKategori::where('nama_jenis', 'Tembaga Kabel')->firstOrFail();
        $this->assertEquals(45000.0, (float) $kat->harga_per_satuan);

        // Edit jenis sampah
        $edit = $this->actingAs($this->ketua)->put("/admin/bank-sampah/kategori/{$kat->id}", [
            'nama_jenis' => 'Tembaga Super',
            'satuan' => 'kg',
            'harga_per_satuan' => 50000,
            'keterangan' => 'Harga naik',
            'is_active' => true,
        ]);
        $edit->assertRedirect();
        $this->assertSame('Tembaga Super', $kat->fresh()->nama_jenis);
        $this->assertEquals(50000.0, (float) $kat->fresh()->harga_per_satuan);

        // Hapus jenis sampah
        $del = $this->actingAs($this->ketua)->delete("/admin/bank-sampah/kategori/{$kat->id}");
        $del->assertRedirect();
        $this->assertNull(BankSampahKategori::find($kat->id));
    }

    public function test_weighing_splits_proceeds_customizably_to_individual_resident_and_kas_bank_sampah(): void
    {
        // 1. Custom kesepakatan bagi hasil: 75% Warga : 25% Pengurus
        $this->actingAs($this->ketua)->put('/admin/bank-sampah/setting', [
            'persen_warga' => 75,
        ])->assertRedirect();

        $plastik = BankSampahKategori::create([
            'rt_id' => $this->rt->id,
            'nama_jenis' => 'Plastik PET',
            'satuan' => 'kg',
            'harga_per_satuan' => 5000,
            'is_active' => true,
        ]);

        $kardus = BankSampahKategori::create([
            'rt_id' => $this->rt->id,
            'nama_jenis' => 'Kardus',
            'satuan' => 'kg',
            'harga_per_satuan' => 2000,
            'is_active' => true,
        ]);

        // 2. Warga A setor 2 kg Plastik (10.000) + 3 kg Kardus (6.000) = Total Rp 16.000
        // Hak Warga A (75%) = Rp 12.000 | Kas Bank Sampah Pengurus (25%) = Rp 4.000
        $res = $this->actingAs($this->ketua)->post('/admin/bank-sampah/setoran', [
            'penduduk_id' => $this->wargaA->id,
            'tanggal_setor' => '2026-12-30',
            'items' => [
                ['kategori_id' => $plastik->id, 'berat' => 2],
                ['kategori_id' => $kardus->id, 'berat' => 3],
            ],
        ]);
        $res->assertRedirect();
        $res->assertSessionHas('kwitansi');

        $service = app(BankSampahService::class);
        $this->assertEquals(12000.0, $service->getSaldoWarga($this->wargaA->id));
        $this->assertEquals(0.0, $service->getSaldoWarga($this->wargaB->id));

        // Pastikan masuk ke Kas Bank Sampah (Rp 4.000) dan TIDAK mencampuri Kas Umum RT
        $this->assertEquals(4000.0, (float) BankSampahKas::where('jenis_transaksi', 'Masuk')->sum('nominal'));
        $this->assertSame(0, Keuangan::count());

        // 3. Jika kesepakatan diubah kemudian menjadi 85% : 15%, riwayat saldo lama tetap utuh Rp 12.000
        $this->actingAs($this->ketua)->put('/admin/bank-sampah/setting', [
            'persen_warga' => 85,
        ])->assertRedirect();
        $this->assertEquals(12000.0, $service->getSaldoWarga($this->wargaA->id));

        // 4. Warga A mencairkan Rp 7.000 -> sisa saldo Warga A = Rp 5.000
        $this->actingAs($this->ketua)->post('/admin/bank-sampah/penarikan', [
            'penduduk_id' => $this->wargaA->id,
            'nominal' => 7000,
            'metode' => 'Tunai',
        ])->assertRedirect();
        $this->assertEquals(5000.0, $service->getSaldoWarga($this->wargaA->id));

        // Penarikan melebihi sisa saldo (Rp 6.000 > Rp 5.000) harus ditolak
        $this->actingAs($this->ketua)->post('/admin/bank-sampah/penarikan', [
            'penduduk_id' => $this->wargaA->id,
            'nominal' => 6000,
            'metode' => 'Tunai',
        ])->assertSessionHasErrors('nominal');

        // Penarikan seluruh sisa saldo (Rp 5.000) hingga saldo warga menjadi Rp 0
        $this->actingAs($this->ketua)->post('/admin/bank-sampah/penarikan', [
            'penduduk_id' => $this->wargaA->id,
            'nominal' => 5000,
            'metode' => 'Tunai',
        ])->assertRedirect();
        $this->assertEquals(0.0, $service->getSaldoWarga($this->wargaA->id));

        // 5. Pengurus catat pengeluaran operasional Kas Bank Sampah Rp 1.500 -> sisa kas pengurus Rp 2.500
        $this->actingAs($this->ketua)->post('/admin/bank-sampah/kas', [
            'jenis_transaksi' => 'Keluar',
            'kategori' => 'Operasional',
            'nominal' => 1500,
            'tanggal_transaksi' => '2026-12-30',
            'keterangan' => 'Beli karung pilah',
        ])->assertRedirect();

        $dash = $service->getDashboardData(null, $this->rt->id);
        $this->assertEquals(2500.0, $dash['stats']['saldo_kas_pengurus']);
        $this->assertEquals(0.0, $dash['stats']['total_saldo_warga']);
    }

    public function test_module_can_be_disabled_per_rt_by_super_admin_and_scoped_by_staff_permission(): void
    {
        // Staf khusus tanpa izin bank_sampah -> 403
        $stafKeamanan = User::factory()->create([
            'role' => 'admin',
            'jabatan' => 'Seksi Keamanan',
            'rt_id' => $this->rt->id,
            'permissions' => ['pengaduan'],
        ]);
        $this->actingAs($stafKeamanan)->get('/admin/bank-sampah')->assertStatus(403);

        // Staf khusus Pengurus Bank Sampah -> 200
        $stafBankSampah = User::factory()->create([
            'role' => 'admin',
            'jabatan' => 'Pengurus Bank Sampah',
            'rt_id' => $this->rt->id,
            'permissions' => ['bank_sampah'],
        ]);
        $this->actingAs($stafBankSampah)->get('/admin/bank-sampah')->assertOk();

        // Super Admin menonaktifkan modul bank_sampah khusus untuk RT ini -> 403
        $this->rt->update(['modules' => ['bank_sampah' => false]]);
        app(ModuleManager::class)->clearCache($this->rt->id);

        $this->actingAs($this->ketua)->get('/admin/bank-sampah')->assertStatus(403);
    }
}
