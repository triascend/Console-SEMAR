<?php

namespace Tests\Feature;

use App\Console\Commands\ManageDummyPendudukCommand;
use App\Models\Penduduk;
use App\Models\Rt;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DummyPendudukCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_dummy_command_reaches_100_residents_and_clears_safely_without_touching_real_residents(): void
    {
        $rt = Rt::first() ?? Rt::create([
            'nama_rt' => 'GRIYA RT14',
            'slug' => 'rt14',
            'status_aktif' => true,
        ]);

        // 2 Warga Asli (tidak boleh ikut terhapus saat --clear)
        Penduduk::create([
            'rt_id' => $rt->id,
            'nik' => '3471011111110001',
            'no_kk' => '3471019999990001',
            'nama_lengkap' => 'Warga Asli Pertama',
            'hubungan_keluarga' => 'Kepala Keluarga',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok Asli 1',
            'status_aktif' => 'Aktif',
        ]);

        Penduduk::create([
            'rt_id' => $rt->id,
            'nik' => '3471011111110002',
            'no_kk' => '3471019999990001',
            'nama_lengkap' => 'Anak Warga Asli',
            'hubungan_keluarga' => 'Anak',
            'status_warga' => 'Tetap',
            'alamat_domisili' => 'Blok Asli 1',
            'status_aktif' => 'Aktif',
        ]);

        // Generate hingga target total 100 penduduk aktif
        $this->artisan("penduduk:dummy --rt={$rt->id} --target=100")
            ->assertExitCode(0);

        $this->assertSame(100, Penduduk::withoutGlobalScopes()->where('rt_id', $rt->id)->count());
        $this->assertSame(
            98,
            Penduduk::withoutGlobalScopes()
                ->where('rt_id', $rt->id)
                ->where('catatan', ManageDummyPendudukCommand::DUMMY_MARKER)
                ->count()
        );

        // Pastikan NIK terdekripsi sebagai 16 digit angka pada model Eloquent
        $sampleDummy = Penduduk::withoutGlobalScopes()
            ->where('catatan', ManageDummyPendudukCommand::DUMMY_MARKER)
            ->firstOrFail();
        $this->assertMatchesRegularExpression('/^\d{16}$/', (string) $sampleDummy->nik);
        $this->assertMatchesRegularExpression('/^\d{16}$/', (string) $sampleDummy->no_kk);

        // Hapus seluruh data dummy -> warga asli harus tetap utuh 2 orang
        $this->artisan("penduduk:dummy --rt={$rt->id} --clear")
            ->assertExitCode(0);

        $this->assertSame(2, Penduduk::withoutGlobalScopes()->where('rt_id', $rt->id)->count());
        $this->assertTrue(
            Penduduk::withoutGlobalScopes()->where('nama_lengkap', 'Warga Asli Pertama')->exists()
        );
    }
}
