<?php

namespace Tests\Feature;

use App\Models\Penduduk;
use App\Models\Pengaduan;
use App\Models\Rt;
use App\Models\TarifIuran;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class TenantPublicPortalTest extends TestCase
{
    use RefreshDatabase;

    protected Rt $rt14;
    protected Rt $rt15;

    protected function setUp(): void
    {
        parent::setUp();

        // RT 14 is seeded by migration with nomor_rt => '14', slug => 'rt14'
        $this->rt14 = Rt::firstOrCreate(
            ['slug' => 'rt14'],
            [
                'nama_rt' => 'RT 14 RW 05',
                'nomor_rt' => '14',
                'nomor_rw' => '05',
                'nama_lingkungan' => 'Perum Griya Asri',
                'kelurahan' => 'Sukamaju',
                'kecamatan' => 'Cilodong',
                'kabupaten_kota' => 'Depok',
                'status_aktif' => true,
                'modules' => ['iuran' => true, 'keuangan' => true, 'pengaduan' => true, 'laporan' => true],
            ]
        );

        // Create secondary RT 15 with nomor_rt => '15'
        $this->rt15 = Rt::create([
            'nama_rt' => 'RT 15 RW 05',
            'nomor_rt' => '15',
            'nomor_rw' => '05',
            'nama_lingkungan' => 'Perum Griya Indah',
            'kelurahan' => 'Sukamaju',
            'kecamatan' => 'Cilodong',
            'kabupaten_kota' => 'Depok',
            'slug' => 'rt15',
            'status_aktif' => true,
            'modules' => ['iuran' => true, 'keuangan' => true, 'pengaduan' => true, 'laporan' => true],
        ]);
    }

    public function test_root_url_renders_directory_page_with_active_rts(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/Directory')
            ->has('rts', 2)
            ->where('rts.0.slug', 'rt14')
            ->where('rts.1.slug', 'rt15')
        );
    }

    public function test_directory_search_filters_rt(): void
    {
        $response = $this->get('/?search=Indah');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/Directory')
            ->has('rts', 1)
            ->where('rts.0.slug', 'rt15')
        );
    }

    public function test_tenant_lapor_page_is_accessible_with_rt_context(): void
    {
        $response = $this->get('/rt14/lapor');

        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/Lapor')
            ->where('rt.slug', 'rt14')
            ->where('rt.nomor_rt', '14')
        );
    }

    public function test_tenant_lapor_stores_pengaduan_with_rt_id(): void
    {
        Storage::fake('public');

        $wargaRt14 = Penduduk::create([
            'rt_id' => $this->rt14->id,
            'nama_lengkap' => 'Ahmad Hidayat',
            'status_warga' => 'Tetap',
            'blok_rumah' => 'Blok B1 No 07',
            'no_hp' => '081122334455',
        ]);

        $file = UploadedFile::fake()->image('bukti.jpg');

        $response = $this->post('/rt14/lapor', [
            'penduduk_id' => $wargaRt14->id,
            'judul_laporan' => 'Tumpukan Sampah di Pos',
            'deskripsi' => 'Sampah menumpuk belum diangkut dari pos satpam.',
            'foto_bukti' => $file,
        ]);

        $pengaduan = Pengaduan::where('penduduk_id', $wargaRt14->id)->first();
        $this->assertNotNull($pengaduan);
        $this->assertEquals($this->rt14->id, $pengaduan->rt_id);

        $response->assertRedirect('/rt14/tracking/' . $pengaduan->tracking_id);
    }

    public function test_tenant_lapor_rejects_resident_from_another_rt(): void
    {
        Storage::fake('public');

        // Warga RT 15
        $wargaRt15 = Penduduk::create([
            'rt_id' => $this->rt15->id,
            'nama_lengkap' => 'Bambang Sudirman',
            'status_warga' => 'Tetap',
            'blok_rumah' => 'Blok C2 No 11',
            'no_hp' => '081999888777',
        ]);

        $file = UploadedFile::fake()->image('bukti.jpg');

        // Mencoba melapor di portal RT 14 dengan ID warga RT 15
        $response = $this->post('/rt14/lapor', [
            'penduduk_id' => $wargaRt15->id,
            'judul_laporan' => 'Jalan Rusak',
            'deskripsi' => 'Aspal mengelupas.',
            'foto_bukti' => $file,
        ]);

        $response->assertSessionHasErrors(['penduduk_id']);
        $this->assertDatabaseMissing('pengaduan', [
            'penduduk_id' => $wargaRt15->id,
        ]);
    }

    public function test_tenant_search_penduduk_only_returns_residents_from_that_rt(): void
    {
        Penduduk::create([
            'rt_id' => $this->rt14->id,
            'nama_lengkap' => 'Budi Santoso',
            'status_warga' => 'Tetap',
            'blok_rumah' => 'Blok A1 No 05',
            'no_hp' => '081234567890',
        ]);

        Penduduk::create([
            'rt_id' => $this->rt15->id,
            'nama_lengkap' => 'Budi Pratama',
            'status_warga' => 'Tetap',
            'blok_rumah' => 'Blok F5 No 20',
            'no_hp' => '081987654321',
        ]);

        // Cari "Budi" di portal RT 14
        $resRt14 = $this->getJson('/rt14/api/search-penduduk?q=Budi');
        $resRt14->assertStatus(200);
        $resRt14->assertJsonFragment(['nama_lengkap' => 'Budi Santoso']);
        $resRt14->assertJsonMissing(['nama_lengkap' => 'Budi Pratama']);

        // Cari "Budi" di portal RT 15
        $resRt15 = $this->getJson('/rt15/api/search-penduduk?q=Budi');
        $resRt15->assertStatus(200);
        $resRt15->assertJsonFragment(['nama_lengkap' => 'Budi Pratama']);
        $resRt15->assertJsonMissing(['nama_lengkap' => 'Budi Santoso']);
    }

    public function test_deactivated_rt_renders_inactive_page(): void
    {
        $this->rt14->update(['status_aktif' => false]);

        $response = $this->get('/rt14/lapor');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/RtInactive')
            ->where('rt.slug', 'rt14')
        );
    }

    public function test_tenant_tracking_page_and_scoped_search(): void
    {
        $wargaRt14 = Penduduk::create([
            'rt_id' => $this->rt14->id,
            'nama_lengkap' => 'Dewi Lestari',
            'status_warga' => 'Pendatang',
            'blok_rumah' => 'Blok B2 No 10',
            'no_hp' => '081988776655',
        ]);

        $aduanRt14 = Pengaduan::create([
            'rt_id' => $this->rt14->id,
            'tracking_id' => 'RT-2611-RT14',
            'penduduk_id' => $wargaRt14->id,
            'judul_laporan' => 'Pohon Tumbang',
            'deskripsi' => 'Dahan patah.',
            'foto_bukti_path' => 'complaints/pohon.jpg',
            'status' => 'Diproses',
        ]);

        $aduanRt15 = Pengaduan::create([
            'rt_id' => $this->rt15->id,
            'tracking_id' => 'RT-2611-RT15',
            'penduduk_id' => $wargaRt14->id,
            'judul_laporan' => 'Pagar Rusak',
            'deskripsi' => 'Pagar roboh.',
            'foto_bukti_path' => 'complaints/pagar.jpg',
            'status' => 'Menunggu',
        ]);

        // Lacak aduan RT 14 di portal RT 14 -> Berhasil
        $res = $this->get('/rt14/tracking/RT-2611-RT14');
        $res->assertStatus(200);
        $res->assertInertia(fn (Assert $page) => $page
            ->component('Public/Tracking')
            ->where('pengaduan.tracking_id', 'RT-2611-RT14')
            ->where('notFound', false)
        );

        // Lacak aduan RT 15 di portal RT 14 -> Not found (terisolasi)
        $resCross = $this->get('/rt14/tracking/RT-2611-RT15');
        $resCross->assertStatus(200);
        $resCross->assertInertia(fn (Assert $page) => $page
            ->component('Public/Tracking')
            ->where('notFound', true)
        );
    }

    public function test_tenant_cek_iuran_scoped_to_rt(): void
    {
        TarifIuran::create([
            'rt_id' => $this->rt14->id,
            'nama_tarif' => 'Iuran Warga Tetap',
            'nominal' => 50000,
            'target_warga' => 'Tetap',
            'is_active' => true,
        ]);

        $wargaRt14 = Penduduk::create([
            'rt_id' => $this->rt14->id,
            'nama_lengkap' => 'Warga RT Empatbelas',
            'status_warga' => 'Tetap',
            'blok_rumah' => 'Blok A No 1',
        ]);

        $wargaRt15 = Penduduk::create([
            'rt_id' => $this->rt15->id,
            'nama_lengkap' => 'Warga RT Limabelas',
            'status_warga' => 'Tetap',
            'blok_rumah' => 'Blok B No 2',
        ]);

        $response = $this->get('/rt14/cek-iuran');
        $response->assertStatus(200);
        $response->assertInertia(fn (Assert $page) => $page
            ->component('Public/CekIuran')
            ->where('rt.slug', 'rt14')
            ->has('matrix.residents', 1)
            ->where('matrix.residents.0.nama_lengkap', 'Warga RT Empatbelas')
        );
    }
}