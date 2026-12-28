<?php

namespace Tests\Feature;

use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\User;
use App\Services\ModuleManager;
use App\Support\SemarCrypto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PendudukEncryptionTest extends TestCase
{
    use RefreshDatabase;

    private Rt $rt;
    private User $admin;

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
    }

    public function test_mobile_encrypted_nik_and_kk_render_as_plain_digits_on_web(): void
    {
        // Ciphertext nyata yang dihasilkan oleh Mobile App (security.js)
        DB::table('penduduk')->insert([
            'rt_id' => $this->rt->id,
            'nama_lengkap' => 'Kowiyul Mobile',
            'nik' => 'ENC:5yON0Fkjsr+l5zcB237vs8TN5OCFy80IaQj5fA==',
            'no_kk' => 'ENC:1EDw3SwZAYT10mRuLa5XqWKwRHNDnWNjIEkPXw==',
            'no_hp' => 'ENC:o81AkYjuotSvZ7qkBWOqrylklDH4Tfdb',
            'status_warga' => 'Pendatang (Kos)',
            'alamat_domisili' => 'Terban',
            'alamat_rumah' => 'Terban',
            'status_aktif' => 'Aktif',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $res = $this->actingAs($this->admin)->get('/admin/penduduk');
        $res->assertOk();
        $res->assertInertia(fn ($page) => $page
            ->component('Admin/Penduduk/Index')
            ->where('penduduk.data.0.nama_lengkap', 'Kowiyul Mobile')
            ->where('penduduk.data.0.nik', '1919464572797979')
            ->where('penduduk.data.0.no_kk', '3464572787979484')
            ->where('penduduk.data.0.no_hp', '083844437978')
        );

        // Verifikasi NIK dari portal publik juga mengenali warga hasil input mobile
        $checkRes = $this->postJson('/api/public/check-nik', ['nik' => '1919464572797979']);
        $checkRes->assertOk()->assertJsonFragment(['valid' => true]);
    }

    public function test_web_resident_input_encrypts_nik_and_kk_in_db_while_displaying_digits_on_web(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/penduduk', [
            'nik' => '3471011505759999',
            'no_kk' => '3471011505750000',
            'nama_lengkap' => 'Alfan Web',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Jl. Bintaran No 7',
            'no_hp' => '081234567899',
        ]);

        $response->assertRedirect();

        // 1. Cek langsung di tabel DB mentah: wajib tersimpan terenkripsi ENC:... (bukan angka polos)
        $rawRow = DB::table('penduduk')->where('nama_lengkap', 'Alfan Web')->first();
        $this->assertNotNull($rawRow);
        $this->assertStringStartsWith('ENC:', $rawRow->nik);
        $this->assertStringStartsWith('ENC:', $rawRow->no_kk);
        $this->assertNotEquals('3471011505759999', $rawRow->nik);
        $this->assertNotEquals('3471011505750000', $rawRow->no_kk);

        // 2. Kompatibel didekripsi balik dengan algoritma Mobile App
        $this->assertSame('3471011505759999', SemarCrypto::decrypt($rawRow->nik));
        $this->assertSame('3471011505750000', SemarCrypto::decrypt($rawRow->no_kk));

        // 3. Tampilan di Web tetap berupa angka 16 digit normal
        $webRes = $this->actingAs($this->admin)->get('/admin/penduduk?search=3471011505759999');
        $webRes->assertOk();
        $webRes->assertInertia(fn ($page) => $page
            ->component('Admin/Penduduk/Index')
            ->where('penduduk.data.0.nama_lengkap', 'Alfan Web')
            ->where('penduduk.data.0.nik', '3471011505759999')
            ->where('penduduk.data.0.no_kk', '3471011505750000')
        );
    }

    public function test_total_kk_separates_active_tetap_and_pendatang_kepala_keluarga(): void
    {
        // 1. Warga Tetap - Kepala Keluarga (Dihitung 1 KK Tetap)
        Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3471010000000001',
            'no_kk' => '3471019999990001',
            'nama_lengkap' => 'Pak Budi (KK Tetap 1)',
            'hubungan_keluarga' => 'Kepala Keluarga',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok A1',
            'status_aktif' => 'Aktif',
        ]);

        // 2. Warga Tetap - Anak dengan No KK sama / beda (TIDAK dihitung KK)
        Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3471010000000002',
            'no_kk' => '3471019999990002',
            'nama_lengkap' => 'Anak Pak Budi',
            'hubungan_keluarga' => 'Anak',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok A1',
            'status_aktif' => 'Aktif',
        ]);

        // 3. Warga Pendatang / Kos - Kepala Keluarga (Dihitung 1 KK Pendatang)
        Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3471010000000003',
            'no_kk' => '3471019999990003',
            'nama_lengkap' => 'Mahasiswa Kos',
            'hubungan_keluarga' => 'Kepala Keluarga',
            'status_warga' => 'Pendatang (Kos)',
            'alamat_domisili' => 'Kos Melati',
            'status_aktif' => 'Aktif',
        ]);

        // 4. Warga Pendatang - Anak / Istri (TIDAK dihitung KK)
        Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3471010000000004',
            'no_kk' => '3471019999990004',
            'nama_lengkap' => 'Istri Pendatang',
            'hubungan_keluarga' => 'Istri',
            'status_warga' => 'Pendatang',
            'alamat_domisili' => 'Kos Melati',
            'status_aktif' => 'Aktif',
        ]);

        $res = $this->actingAs($this->admin)->get('/admin/penduduk');
        $res->assertOk();
        $res->assertInertia(fn ($page) => $page
            ->component('Admin/Penduduk/Index')
            ->where('stats.total_penduduk', 4)
            ->where('stats.total_tetap', 2)
            ->where('stats.total_pendatang', 2)
            ->where('stats.total_kk', 2)
            ->where('stats.total_kk_tetap', 1)
            ->where('stats.total_kk_pendatang', 1)
        );

        // Filter klik Kepala Keluarga Warga Tetap -> hanya Pak Budi
        $resKkTetap = $this->actingAs($this->admin)->get('/admin/penduduk?status=' . urlencode('KK Tetap'));
        $resKkTetap->assertOk();
        $resKkTetap->assertInertia(fn ($page) => $page
            ->has('penduduk.data', 1)
            ->where('penduduk.data.0.nama_lengkap', 'Pak Budi (KK Tetap 1)')
        );

        // Filter klik Kepala Keluarga Warga Pendatang -> hanya Mahasiswa Kos
        $resKkPendatang = $this->actingAs($this->admin)->get('/admin/penduduk?status=' . urlencode('KK Pendatang'));
        $resKkPendatang->assertOk();
        $resKkPendatang->assertInertia(fn ($page) => $page
            ->has('penduduk.data', 1)
            ->where('penduduk.data.0.nama_lengkap', 'Mahasiswa Kos')
        );

        // Filter klik kartu Kepala Keluarga utama -> muncul kedua Kepala Keluarga (tanpa Anak/Istri)
        $resKkAll = $this->actingAs($this->admin)->get('/admin/penduduk?status=KK');
        $resKkAll->assertOk();
        $resKkAll->assertInertia(fn ($page) => $page
            ->has('penduduk.data', 2)
        );
    }

    public function test_resident_search_is_case_insensitive(): void
    {
        Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3471010000000099',
            'nama_lengkap' => 'Alfan Pratama',
            'status_warga' => 'Pendatang',
            'alamat_domisili' => 'Jl. Bintaran Wetan',
            'status_aktif' => 'Aktif',
        ]);

        foreach (['alfan', 'ALFAN', 'aLfAn', 'bintaran', 'BINTARAN'] as $keyword) {
            $res = $this->actingAs($this->admin)->get('/admin/penduduk?search=' . $keyword);
            $res->assertOk();
            $res->assertInertia(fn ($page) => $page
                ->component('Admin/Penduduk/Index')
                ->where('penduduk.data.0.nama_lengkap', 'Alfan Pratama')
            );
        }
    }
}
