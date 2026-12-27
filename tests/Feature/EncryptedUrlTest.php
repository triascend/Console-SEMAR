<?php

namespace Tests\Feature;

use App\Models\Penduduk;
use App\Models\Rt;
use App\Models\User;
use App\Services\ModuleManager;
use App\Support\UrlMasker;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EncryptedUrlTest extends TestCase
{
    use RefreshDatabase;

    private Rt $rt;
    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.mask_urls' => true]);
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

    public function test_encode_and_decode_round_trip_hides_admin_and_detects_tampering(): void
    {
        $original = '/admin/dashboard';
        $encoded = UrlMasker::encode($original);

        $this->assertStringStartsWith('/~', $encoded);
        $this->assertStringNotContainsString('admin', strtolower($encoded));
        $this->assertStringNotContainsString('dashboard', strtolower($encoded));
        $this->assertSame($original, UrlMasker::decode($encoded));

        // Dengan query string
        $withQuery = '/admin/penduduk?search=alfan&status=Tetap';
        $encodedQuery = UrlMasker::encode($withQuery);
        $this->assertStringNotContainsString('penduduk', strtolower($encodedQuery));
        $this->assertStringNotContainsString('alfan', strtolower($encodedQuery));
        $this->assertSame($withQuery, UrlMasker::decode($encodedQuery));

        // Modifikasi token 1 karakter harus ditolak (null)
        $lastChar = substr($encoded, -1);
        $tampered = substr($encoded, 0, -1) . ($lastChar === 'A' ? 'B' : 'A');
        $this->assertNull(UrlMasker::decode($tampered));
    }

    public function test_direct_plain_admin_url_redirects_to_encrypted_url_and_resolves_inertia_page(): void
    {
        $expectedMasked = UrlMasker::encode('/admin/dashboard');

        // 1. Buka /admin/dashboard langsung di browser -> redirect 302 ke /~<token>
        $redirect = $this->actingAs($this->admin)->get('/admin/dashboard');
        $redirect->assertStatus(302);
        $redirect->assertRedirect($expectedMasked);

        // 2. Buka /~<token> -> render Admin/Dashboard dengan page.url terenkripsi
        $response = $this->actingAs($this->admin)->get($expectedMasked);
        $response->assertStatus(200);
        $response->assertSee('Admin\/Dashboard', false);
        $response->assertSee(addcslashes($expectedMasked, '/'), false);
    }

    public function test_encrypted_url_preserves_search_filters_and_tampered_token_returns_404(): void
    {
        Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3404010101010001',
            'no_kk' => '3404010101019999',
            'nama_lengkap' => 'Alfan Hidayat',
            'alamat_rumah' => 'Jl. Terban No. 1',
            'jenis_kelamin' => 'L',
            'hubungan_keluarga' => 'Kepala Keluarga',
            'status_warga' => 'Tetap',
            'status_aktif' => 'Aktif',
        ]);

        Penduduk::create([
            'rt_id' => $this->rt->id,
            'nik' => '3404010101010002',
            'no_kk' => '3404010101018888',
            'nama_lengkap' => 'Budi Santoso',
            'alamat_rumah' => 'Jl. Terban No. 2',
            'jenis_kelamin' => 'L',
            'hubungan_keluarga' => 'Kepala Keluarga',
            'status_warga' => 'Tetap',
            'status_aktif' => 'Aktif',
        ]);

        $maskedSearchUrl = UrlMasker::encode('/admin/penduduk?search=alfan');
        $res = $this->actingAs($this->admin)->get($maskedSearchUrl);

        $res->assertStatus(200);
        $res->assertSee('Alfan Hidayat');
        $res->assertDontSee('Budi Santoso');

        // Token tidak valid -> 404
        $invalid = $this->actingAs($this->admin)->get('/~TokenPalsuTidakValid12345');
        $invalid->assertStatus(404);
    }

    public function test_login_and_root_redirects_are_encrypted_while_api_routes_stay_untouched(): void
    {
        // Root '/' redirect ke '/login' yang sudah terenkripsi
        $rootRes = $this->get('/');
        $rootRes->assertStatus(302);
        $location = (string) $rootRes->headers->get('Location');
        $this->assertStringContainsString('/~', $location);
        $this->assertStringNotContainsString('/login', $location);

        // Endpoint API & healthcheck tidak boleh di-mask / di-redirect
        $this->assertFalse(UrlMasker::shouldMask('/api/v1/gr14/pengaduan'));
        $this->assertFalse(UrlMasker::shouldMask('/up'));
        $this->assertFalse(UrlMasker::shouldMask('/images/logo-dashboard.png'));
        $this->assertFalse(UrlMasker::shouldMask('/admin/penduduk/5/dokumen/ktp'));

        $upRes = $this->get('/up');
        $upRes->assertStatus(200);
    }
}
