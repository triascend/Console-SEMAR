<?php

namespace Tests\Feature;

use App\Models\Penduduk;
use App\Models\User;
use App\Services\ModuleManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PendudukCensusTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
        app(ModuleManager::class)->ensureDefaultsSeeded();
        Storage::fake('local');
        Storage::fake('public');
    }

    public function test_admin_can_store_resident_with_full_census_and_ktp_photo(): void
    {
        $file = UploadedFile::fake()->image('ktp_budi.jpg', 600, 400);

        $response = $this->actingAs($this->admin)->post('/admin/penduduk', [
            'nik' => '3201021234560001',
            'no_kk' => '3201029876540001',
            'nama_lengkap' => 'Budi Hartono',
            'tempat_lahir' => 'Bandung',
            'tanggal_lahir' => '1985-06-15',
            'jenis_kelamin' => 'Laki-laki',
            'agama' => 'Islam',
            'status_perkawinan' => 'Kawin',
            'pekerjaan' => 'Wiraswasta',
            'hubungan_keluarga' => 'Kepala Keluarga',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Jl. Mawar No 12 RT 02 / RW 03',
            'alamat_ktp' => 'Jl. Mawar No 12 RT 02 / RW 03',
            'no_hp' => '081234567890',
            'foto_ktp' => $file,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('penduduk', [
            'nik_hash' => \App\Support\SemarCrypto::hashIndex('3201021234560001'),
            'no_kk_hash' => \App\Support\SemarCrypto::hashIndex('3201029876540001'),
            'nama_lengkap' => 'Budi Hartono',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Jl. Mawar No 12 RT 02 / RW 03',
        ]);

        $penduduk = Penduduk::whereNik('3201021234560001')->first();
        $this->assertNotNull($penduduk);
        $this->assertSame('3201021234560001', $penduduk->nik);
        $this->assertSame('3201029876540001', $penduduk->no_kk);
        $this->assertStringStartsWith('ENC:', $penduduk->getRawOriginal('nik'));
        $this->assertStringStartsWith('ENC:', $penduduk->getRawOriginal('no_kk'));
        $this->assertNotNull($penduduk->foto_ktp);
        Storage::disk('local')->assertExists($penduduk->foto_ktp);
    }

    public function test_nik_must_be_16_digits_and_unique(): void
    {
        Penduduk::create([
            'nik' => '3201021234560001',
            'nama_lengkap' => 'Warga Lama',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Jl. Mawar 01',
        ]);

        // Test 1: NIK kurang dari 16 digit
        $resShort = $this->actingAs($this->admin)->post('/admin/penduduk', [
            'nik' => '12345',
            'nama_lengkap' => 'Warga Baru',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Jl. Mawar 02',
        ]);
        $resShort->assertSessionHasErrors('nik');

        // Test 2: NIK duplikat
        $resDuplicate = $this->actingAs($this->admin)->post('/admin/penduduk', [
            'nik' => '3201021234560001',
            'nama_lengkap' => 'Warga Lain',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Jl. Mawar 03',
        ]);
        $resDuplicate->assertSessionHasErrors('nik');
    }

    public function test_admin_can_update_resident_and_replace_ktp_photo(): void
    {
        $oldFile = UploadedFile::fake()->image('old_ktp.jpg');
        $oldPath = $oldFile->store('ktp', 'public');

        $penduduk = Penduduk::create([
            'nik' => '3201021234560002',
            'nama_lengkap' => 'Siti Nurjanah',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Jl. Melati 05',
            'foto_ktp' => $oldPath,
        ]);

        $newFile = UploadedFile::fake()->image('new_ktp.jpg');

        $response = $this->actingAs($this->admin)->put("/admin/penduduk/{$penduduk->id}", [
            'nik' => '3201021234560002',
            'nama_lengkap' => 'Siti Nurjanah S.Pd',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Jl. Melati 05 Baru',
            'alamat_ktp' => 'Jl. Melati 05 Baru',
            'foto_ktp' => $newFile,
        ]);

        $response->assertRedirect();
        $penduduk->refresh();

        $this->assertEquals('Siti Nurjanah S.Pd', $penduduk->nama_lengkap);
        Storage::disk('local')->assertMissing($oldPath);
        Storage::disk('local')->assertExists($penduduk->foto_ktp);
    }

    public function test_admin_can_search_by_nik_and_no_kk(): void
    {
        Penduduk::create([
            'nik' => '3201029999990001',
            'no_kk' => '3201028888880001',
            'nama_lengkap' => 'Ahmad Dani',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Jl. Kenanga 10',
        ]);

        $resNik = $this->actingAs($this->admin)->get('/admin/penduduk?search=3201029999990001');
        $resNik->assertStatus(200);
        $resNik->assertInertia(fn ($page) => $page
            ->component('Admin/Penduduk/Index')
            ->where('penduduk.data.0.nama_lengkap', 'Ahmad Dani')
        );

        $resKk = $this->actingAs($this->admin)->get('/admin/penduduk?search=3201028888880001');
        $resKk->assertStatus(200);
        $resKk->assertInertia(fn ($page) => $page
            ->component('Admin/Penduduk/Index')
            ->where('penduduk.data.0.nama_lengkap', 'Ahmad Dani')
        );
    }

    public function test_admin_deleting_resident_removes_ktp_photo(): void
    {
        $file = UploadedFile::fake()->image('ktp_to_delete.jpg');
        $path = $file->store('ktp', 'public');

        $penduduk = Penduduk::create([
            'nama_lengkap' => 'Warga Dihapus',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Jl. Anggrek 99',
            'foto_ktp' => $path,
        ]);

        $response = $this->actingAs($this->admin)->delete("/admin/penduduk/{$penduduk->id}");
        $response->assertRedirect();

        $this->assertDatabaseMissing('penduduk', ['id' => $penduduk->id]);
        Storage::disk('public')->assertMissing($path);
    }
}
