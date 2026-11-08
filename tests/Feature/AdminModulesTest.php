<?php

namespace Tests\Feature;

use App\Models\Keuangan;
use App\Models\Penduduk;
use App\Models\Pengaduan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminModulesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();
    }

    public function test_admin_can_view_dashboard_metrics(): void
    {
        Penduduk::create(['nama_lengkap' => 'Warga 1', 'status_warga' => 'Lokal', 'blok_rumah' => 'A1']);
        Penduduk::create(['nama_lengkap' => 'Warga 2', 'status_warga' => 'Pendatang', 'blok_rumah' => 'A2']);

        Keuangan::create([
            'jenis_transaksi' => 'Masuk',
            'kategori' => 'Iuran',
            'nominal' => 1000000,
            'tanggal_transaksi' => '2026-11-01',
            'user_id' => $this->admin->id,
        ]);
        Keuangan::create([
            'jenis_transaksi' => 'Keluar',
            'kategori' => 'Sampah',
            'nominal' => 200000,
            'tanggal_transaksi' => '2026-11-02',
            'user_id' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertInertia(fn ($page) => $page
            ->component('Admin/Dashboard')
            ->has('metrics')
            ->where('metrics.total_penduduk', 2)
            ->where('metrics.total_lokal', 1)
            ->where('metrics.total_pendatang', 1)
            ->where('metrics.saldo_kas', 800000)
        );
    }

    public function test_admin_can_crud_penduduk(): void
    {
        // Store
        $storeResponse = $this->actingAs($this->admin)->post('/admin/penduduk', [
            'nama_lengkap' => 'Joko Widodo',
            'status_warga' => 'Lokal',
            'blok_rumah' => 'Blok B3 No 01',
            'no_hp' => '081299998888',
        ]);
        $storeResponse->assertRedirect();
        $this->assertDatabaseHas('penduduk', ['nama_lengkap' => 'Joko Widodo']);

        $penduduk = Penduduk::where('nama_lengkap', 'Joko Widodo')->first();

        // Update
        $updateResponse = $this->actingAs($this->admin)->put("/admin/penduduk/{$penduduk->id}", [
            'nama_lengkap' => 'Joko Widodo Edit',
            'status_warga' => 'Pendatang',
            'blok_rumah' => 'Blok B3 No 02',
            'no_hp' => '081299997777',
        ]);
        $updateResponse->assertRedirect();
        $this->assertDatabaseHas('penduduk', ['nama_lengkap' => 'Joko Widodo Edit', 'status_warga' => 'Pendatang']);

        // Delete
        $deleteResponse = $this->actingAs($this->admin)->delete("/admin/penduduk/{$penduduk->id}");
        $deleteResponse->assertRedirect();
        $this->assertDatabaseMissing('penduduk', ['id' => $penduduk->id]);
    }

    public function test_admin_can_create_keuangan_entry(): void
    {
        $response = $this->actingAs($this->admin)->post('/admin/keuangan', [
            'jenis_transaksi' => 'Masuk',
            'kategori' => 'Sumbangan Warga',
            'nominal' => 500000,
            'tanggal_transaksi' => '2026-11-08',
            'keterangan' => 'Sumbangan gotong royong warga',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('keuangan', [
            'kategori' => 'Sumbangan Warga',
            'nominal' => '500000.00',
            'user_id' => $this->admin->id,
        ]);
    }

    public function test_admin_can_update_pengaduan_status_and_response(): void
    {
        $penduduk = Penduduk::create(['nama_lengkap' => 'Warga X', 'status_warga' => 'Lokal', 'blok_rumah' => 'A1']);
        $pengaduan = Pengaduan::create([
            'tracking_id' => 'RT-2611-TEST',
            'penduduk_id' => $penduduk->id,
            'judul_laporan' => 'Pohon Rawan Tumbang',
            'deskripsi' => 'Dahan besar dekat tiang listrik',
            'foto_bukti_path' => 'complaints/test.jpg',
            'status' => 'Menunggu',
        ]);

        $response = $this->actingAs($this->admin)->put("/admin/pengaduan/{$pengaduan->id}/status", [
            'status' => 'Selesai',
            'tanggapan_admin' => 'Dahan pohon sudah dipangkas oleh petugas dinas pertamanan pagi ini.',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('pengaduan', [
            'id' => $pengaduan->id,
            'status' => 'Selesai',
            'tanggapan_admin' => 'Dahan pohon sudah dipangkas oleh petugas dinas pertamanan pagi ini.',
        ]);
    }
}
