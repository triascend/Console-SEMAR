<?php

namespace Tests\Feature;

use App\Models\IuranWarga;
use App\Models\Keuangan;
use App\Models\Penduduk;
use App\Models\TarifIuran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IuranDatabaseTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_create_tarif_and_iuran_record_with_relationships(): void
    {
        $admin = User::factory()->create();

        $penduduk = Penduduk::create([
            'nama_lengkap' => 'Budi Santoso',
            'status_warga' => 'Lokal',
            'alamat_rumah' => 'Jl. Mawar No 01 RT 02',
            'no_hp' => '081234567890',
        ]);

        $tarif = TarifIuran::create([
            'nama_tarif' => 'Iuran Warga Tetap',
            'nominal' => 50000,
            'target_warga' => 'Lokal',
            'keterangan' => 'Iuran kebersihan, keamanan, dan kas RT',
            'is_active' => true,
        ]);

        $iuran = IuranWarga::create([
            'penduduk_id' => $penduduk->id,
            'tarif_iuran_id' => $tarif->id,
            'bulan' => 11,
            'tahun' => 2026,
            'nominal' => 50000,
            'status' => 'Lunas',
            'metode_pembayaran' => 'Tunai',
            'tanggal_bayar' => '2026-11-10',
            'nomor_kwitansi' => 'KW-2611-0001',
            'user_id' => $admin->id,
        ]);

        $this->assertDatabaseHas('tarif_iuran', [
            'id' => $tarif->id,
            'nama_tarif' => 'Iuran Warga Tetap',
            'nominal' => 50000,
        ]);

        $this->assertDatabaseHas('iuran_warga', [
            'id' => $iuran->id,
            'penduduk_id' => $penduduk->id,
            'bulan' => 11,
            'tahun' => 2026,
            'status' => 'Lunas',
        ]);

        // Test relationships
        $this->assertEquals('Budi Santoso', $iuran->penduduk->nama_lengkap);
        $this->assertEquals('Iuran Warga Tetap', $iuran->tarifIuran->nama_tarif);
        $this->assertEquals($admin->id, $iuran->petugas->id);
    }

    public function test_prevents_duplicate_billing_for_same_resident_month_and_year(): void
    {
        $penduduk = Penduduk::create([
            'nama_lengkap' => 'Siti Aminah',
            'status_warga' => 'Lokal',
            'alamat_rumah' => 'Jl. Mawar No 02 RT 02',
        ]);

        $tarif = TarifIuran::create([
            'nama_tarif' => 'Iuran Warga Tetap',
            'nominal' => 50000,
            'target_warga' => 'Lokal',
            'is_active' => true,
        ]);

        IuranWarga::create([
            'penduduk_id' => $penduduk->id,
            'tarif_iuran_id' => $tarif->id,
            'bulan' => 1,
            'tahun' => 2026,
            'nominal' => 50000,
            'status' => 'Belum Lunas',
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        // Attempt duplicate insert for the same resident, month and year
        IuranWarga::create([
            'penduduk_id' => $penduduk->id,
            'tarif_iuran_id' => $tarif->id,
            'bulan' => 1,
            'tahun' => 2026,
            'nominal' => 50000,
            'status' => 'Belum Lunas',
        ]);
    }
}
