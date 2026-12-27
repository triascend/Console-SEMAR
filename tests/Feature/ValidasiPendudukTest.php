<?php

namespace Tests\Feature;

use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\User;
use App\Services\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ValidasiPendudukTest extends TestCase
{
    use RefreshDatabase;

    private Rt $rt;
    private User $ketuaRt;
    private User $staf;

    protected function setUp(): void
    {
        parent::setUp();
        app(ModuleManager::class)->ensureDefaultsSeeded();

        $this->rt = Rt::where('slug', 'rt14')->first() ?? Rt::first() ?? Rt::create([
            'nama_rt' => 'RT 14 RW 05',
            'nomor_rt' => '14',
            'nomor_rw' => '05',
            'slug' => 'rt14',
            'status_aktif' => true,
        ]);

        $this->ketuaRt = User::factory()->create([
            'role' => 'admin',
            'jabatan' => 'Ketua RT',
            'rt_id' => $this->rt->id,
            'rt' => '14',
        ]);

        $this->staf = User::factory()->create([
            'role' => 'pengurus',
            'jabatan' => 'Seksi Keamanan',
            'permissions' => ['penduduk'],
            'rt_id' => $this->rt->id,
            'rt' => '14',
        ]);
    }

    public function test_staff_resident_submission_defaults_to_menunggu_validasi(): void
    {
        $response = $this->actingAs($this->staf)->post('/admin/penduduk', [
            'nik' => '3201010101010001',
            'no_kk' => '3201010101010002',
            'nama_lengkap' => 'Warga Baru Oleh Staf',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok B No 10',
            'no_hp' => '081234567890',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('penduduk', [
            'nik_hash' => \App\Support\SemarCrypto::hashIndex('3201010101010001'),
            'status_aktif' => 'Menunggu Validasi',
        ]);
    }

    public function test_ketua_rt_submission_defaults_to_aktif(): void
    {
        $response = $this->actingAs($this->ketuaRt)->post('/admin/penduduk', [
            'nik' => '3201010101010003',
            'no_kk' => '3201010101010004',
            'nama_lengkap' => 'Warga Baru Oleh Ketua RT',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok A No 01',
            'no_hp' => '081234567891',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('penduduk', [
            'nik_hash' => \App\Support\SemarCrypto::hashIndex('3201010101010003'),
            'status_aktif' => 'Aktif',
        ]);
    }

    public function test_unapproved_resident_cannot_verify_nik_for_complaints(): void
    {
        $penduduk = Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3201010101010005',
            'nama_lengkap' => 'Warga Pending',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok C No 05',
            'status_aktif' => 'Menunggu Validasi',
        ]);

        // 1. Web check-nik
        $webRes = $this->postJson('/api/public/check-nik', ['nik' => $penduduk->nik]);
        $webRes->assertStatus(403);
        $webRes->assertJsonFragment(['valid' => false]);
        $this->assertStringContainsString('proses peninjauan/validasi', $webRes->json('message'));

        // 2. Mobile API check-nik-pengaduan
        $mobileRes = $this->withHeaders(['X-RT-Slug' => 'rt14'])->postJson('/api/v1/gr14/pengaduan/check-nik', [
            'nik' => $penduduk->nik,
        ]);
        $mobileRes->assertStatus(403);
        $mobileRes->assertJsonFragment(['valid' => false]);
        $mobileRes->assertJsonFragment(['valid' => false]);
    }

    public function test_ketua_rt_can_approve_resident_and_enable_complaint_access(): void
    {
        $penduduk = Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3201010101010006',
            'nama_lengkap' => 'Warga Calon Disetujui',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok D No 02',
            'status_aktif' => 'Menunggu Validasi',
        ]);

        // Staf tidak boleh memvalidasi
        $stafRes = $this->actingAs($this->staf)->put("/admin/penduduk/{$penduduk->id}/validasi", [
            'action' => 'setujui',
            'catatan' => 'Disetujui staf',
        ]);
        $stafRes->assertStatus(403);

        // Ketua RT menyetujui
        $ketuaRes = $this->actingAs($this->ketuaRt)->put("/admin/penduduk/{$penduduk->id}/validasi", [
            'action' => 'setujui',
            'catatan' => 'Berkas valid dan sesuai.',
        ]);
        $ketuaRes->assertRedirect();

        $this->assertDatabaseHas('penduduk', [
            'id' => $penduduk->id,
            'status_aktif' => 'Aktif',
            'catatan' => 'Berkas valid dan sesuai.',
        ]);

        // Sekarang NIK dapat diverifikasi
        $webRes = $this->postJson('/api/public/check-nik', ['nik' => $penduduk->nik]);
        $webRes->assertOk();
        $webRes->assertJsonFragment(['valid' => true]);
    }

    public function test_ketua_rt_can_reject_resident(): void
    {
        $penduduk = Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3201010101010007',
            'nama_lengkap' => 'Warga Ditolak',
            'status_warga' => 'Pendatang',
            'alamat_domisili' => 'Kost Bintang',
            'status_aktif' => 'Menunggu Validasi',
        ]);

        $ketuaRes = $this->actingAs($this->ketuaRt)->put("/admin/penduduk/{$penduduk->id}/validasi", [
            'action' => 'tolak',
            'catatan' => 'Dokumen KTP tidak jelas.',
        ]);
        $ketuaRes->assertRedirect();

        $this->assertDatabaseHas('penduduk', [
            'id' => $penduduk->id,
            'status_aktif' => 'Ditolak',
            'catatan' => 'Dokumen KTP tidak jelas.',
        ]);

        $webRes = $this->postJson('/api/public/check-nik', ['nik' => $penduduk->nik]);
        $webRes->assertStatus(403);
        $this->assertStringContainsString('belum disetujui', $webRes->json('message'));
    }

    public function test_unapproved_resident_cannot_submit_complaint_via_mobile(): void
    {
        $penduduk = Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3201010101010008',
            'nama_lengkap' => 'Warga Pending Submit Aduan',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok E No 12',
            'status_aktif' => 'Menunggu Validasi',
        ]);

        $mobileRes = $this->withHeaders(['X-RT-Slug' => 'rt14'])->postJson('/api/v1/gr14/pengaduan', [
            'nik' => $penduduk->nik,
            'judul_laporan' => 'Lampu jalan mati',
            'deskripsi' => 'Lampu penerangan jalan depan gang padam.',
        ]);

        $mobileRes->assertStatus(403);
        $this->assertTrue(
            str_contains($mobileRes->json('message'), 'tidak aktif') ||
            str_contains($mobileRes->json('message'), 'belum disetujui')
        );
    }

    public function test_pending_validation_count_shared_with_inertia(): void
    {
        Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3201010101010009',
            'nama_lengkap' => 'Warga Pending Hitung',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok F No 09',
            'status_aktif' => 'Menunggu Validasi',
        ]);

        $res = $this->actingAs($this->ketuaRt)->get('/admin/dashboard');
        $res->assertOk();
        $this->assertEquals(1, $res->viewData('page')['props']['pending_validasi_count']);
    }

    public function test_admin_can_store_and_update_pendatang_with_emergency_contact(): void
    {
        // 1. Simpan warga pendatang baru dengan kontak darurat
        $response = $this->actingAs($this->ketuaRt)->post('/admin/penduduk', [
            'nik' => '3201010101010020',
            'no_kk' => '3201010101010021',
            'nama_lengkap' => 'Warga Mahasiswa Kost',
            'status_warga' => 'Pendatang',
            'alamat_domisili' => 'Kost Griya Asri No. 5',
            'alasan_menetap' => 'Pendidikan',
            'nama_pemilik_hunian' => 'Ibu Kost Hj. Maryam',
            'no_hp_pemilik' => '081299887766',
            'kontak_darurat_nama' => 'Bapak Subagyo (Ayah)',
            'kontak_darurat_hubungan' => 'Orang Tua',
            'kontak_darurat_hp' => '081344556677',
            'no_hp' => '081911223344',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('penduduk', [
            'nik_hash' => \App\Support\SemarCrypto::hashIndex('3201010101010020'),
            'status_warga' => 'Pendatang',
            'nama_pemilik_hunian' => 'Ibu Kost Hj. Maryam',
            'kontak_darurat_nama' => 'Bapak Subagyo (Ayah)',
            'kontak_darurat_hubungan' => 'Orang Tua',
            'kontak_darurat_hp' => '081344556677',
        ]);

        $penduduk = Penduduk::whereNik('3201010101010020')->first();
        $this->assertNotNull($penduduk);

        // 2. Update kontak darurat
        $updateRes = $this->actingAs($this->ketuaRt)->put("/admin/penduduk/{$penduduk->id}", [
            'nik' => $penduduk->nik,
            'nama_lengkap' => $penduduk->nama_lengkap,
            'status_warga' => 'Pendatang',
            'alamat_domisili' => $penduduk->alamat_domisili,
            'alasan_menetap' => 'Pendidikan',
            'nama_pemilik_hunian' => 'Ibu Kost Hj. Maryam',
            'no_hp_pemilik' => '081299887766',
            'kontak_darurat_nama' => 'Ibu Siti (Ibu Kandung)',
            'kontak_darurat_hubungan' => 'Orang Tua',
            'kontak_darurat_hp' => '081399881122',
        ]);

        $updateRes->assertRedirect();
        $this->assertDatabaseHas('penduduk', [
            'id' => $penduduk->id,
            'kontak_darurat_nama' => 'Ibu Siti (Ibu Kandung)',
            'kontak_darurat_hp' => '081399881122',
        ]);

        // 3. Pencarian warga melalui nama kontak darurat
        $searchRes = $this->actingAs($this->ketuaRt)->get('/admin/penduduk?search=Subagyo');
        $searchRes->assertOk();

        $searchHpRes = $this->actingAs($this->ketuaRt)->get('/admin/penduduk?search=081399881122');
        $searchHpRes->assertOk();
    }

    public function test_admin_can_mutate_resident_to_pindah_keluar_and_cancel_unpaid_bills(): void
    {
        $penduduk = Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3201010101010030',
            'no_kk' => '3201010101010031',
            'nama_lengkap' => 'Warga Yang Mau Pindah',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok G No 01',
            'status_aktif' => 'Aktif',
        ]);

        $tarif = \App\Models\TarifIuran::firstOrCreate(
            ['nama_tarif' => 'Iuran Warga Tetap', 'rt_id' => $this->rt->id],
            ['nominal' => 50000, 'target_warga' => 'Tetap', 'is_active' => true]
        );

        // Buat 1 tagihan Lunas dan 1 tagihan Belum Lunas
        $iuranLunas = \App\Models\IuranWarga::create([
            'rt_id' => $this->rt->id,
            'penduduk_id' => $penduduk->id,
            'tarif_iuran_id' => $tarif->id,
            'bulan' => 1,
            'tahun' => 2026,
            'nominal' => 50000,
            'status' => 'Lunas',
            'tanggal_bayar' => '2026-01-10',
        ]);

        $iuranBelumLunas = \App\Models\IuranWarga::create([
            'rt_id' => $this->rt->id,
            'penduduk_id' => $penduduk->id,
            'tarif_iuran_id' => $tarif->id,
            'bulan' => 2,
            'tahun' => 2026,
            'nominal' => 50000,
            'status' => 'Belum Lunas',
        ]);

        $response = $this->actingAs($this->ketuaRt)->put("/admin/penduduk/{$penduduk->id}/mutasi", [
            'status_aktif' => 'Pindah Keluar',
            'tanggal_pindah' => '2026-11-20',
            'alamat_pindah' => 'Jl. Kenanga No. 44, Sukabumi',
            'catatan_mutasi' => 'Pindah dinas kerja ke luar kota',
        ]);

        $response->assertRedirect();

        // Verifikasi data mutasi tersimpan rapi
        $this->assertDatabaseHas('penduduk', [
            'id' => $penduduk->id,
            'status_aktif' => 'Pindah Keluar',
            'tanggal_pindah' => '2026-11-20',
            'alamat_pindah' => 'Jl. Kenanga No. 44, Sukabumi',
            'catatan_mutasi' => 'Pindah dinas kerja ke luar kota',
        ]);

        // Verifikasi tagihan Lunas tetap tersimpan untuk riwayat audit kas
        $this->assertDatabaseHas('iuran_warga', [
            'id' => $iuranLunas->id,
            'status' => 'Lunas',
        ]);

        // Verifikasi tagihan Belum Lunas otomatis dihentikan/dihapus
        $this->assertDatabaseMissing('iuran_warga', [
            'id' => $iuranBelumLunas->id,
        ]);

        // Verifikasi NIK warga pindah ditolak saat pengaduan
        $checkRes = $this->postJson('/api/public/check-nik', ['nik' => $penduduk->nik]);
        $checkRes->assertStatus(403);
        $this->assertStringContainsStringIgnoringCase('pindah keluar', $checkRes->json('message'));
    }

    public function test_admin_can_mutate_resident_to_meninggal_dunia_and_halt_iuran_generation(): void
    {
        $penduduk = Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3201010101010040',
            'no_kk' => '3201010101010041',
            'nama_lengkap' => 'Warga Almarhum',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok H No 02',
            'status_aktif' => 'Aktif',
        ]);

        $response = $this->actingAs($this->ketuaRt)->put("/admin/penduduk/{$penduduk->id}/mutasi", [
            'status_aktif' => 'Meninggal Dunia',
            'tanggal_kematian' => '2026-11-15',
            'catatan_mutasi' => 'Wafat karena sakit',
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('penduduk', [
            'id' => $penduduk->id,
            'status_aktif' => 'Meninggal Dunia',
            'tanggal_kematian' => '2026-11-15',
            'catatan_mutasi' => 'Wafat karena sakit',
        ]);

        // Verifikasi generate billing di tahun depan tidak menagih warga almarhum
        $iuranService = app(\App\Services\IuranService::class);
        $iuranService->ensureBillingGenerated(2027, $this->rt->id);

        $this->assertDatabaseMissing('iuran_warga', [
            'penduduk_id' => $penduduk->id,
            'tahun' => 2027,
        ]);

        // Verifikasi NIK warga meninggal ditolak saat pengaduan
        $checkRes = $this->postJson('/api/public/check-nik', ['nik' => $penduduk->nik]);
        $checkRes->assertStatus(403);
        $this->assertStringContainsStringIgnoringCase('meninggal dunia', $checkRes->json('message'));
    }

    public function test_filter_archived_residents_by_status(): void
    {
        $wargaPindah = Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3201010101010050',
            'nama_lengkap' => 'Warga Sudah Pindah',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok I No 11',
            'status_aktif' => 'Pindah Keluar',
            'tanggal_pindah' => '2026-10-01',
            'alamat_pindah' => 'Jakarta Timur',
        ]);

        $wargaMeninggal = Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3201010101010051',
            'nama_lengkap' => 'Warga Sudah Meninggal',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok I No 12',
            'status_aktif' => 'Meninggal Dunia',
            'tanggal_kematian' => '2026-09-10',
        ]);

        // Filter Pindah Keluar
        $resPindah = $this->actingAs($this->ketuaRt)->get('/admin/penduduk?status=Pindah+Keluar');
        $resPindah->assertOk();

        // Filter Meninggal Dunia
        $resMeninggal = $this->actingAs($this->ketuaRt)->get('/admin/penduduk?status=Meninggal+Dunia');
        $resMeninggal->assertOk();
    }
}
