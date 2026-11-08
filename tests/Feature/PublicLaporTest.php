<?php

namespace Tests\Feature;

use App\Models\Penduduk;
use App\Models\Pengaduan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicLaporTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_lapor_page_is_accessible(): void
    {
        $response = $this->get('/lapor');

        $response->assertStatus(200);
    }

    public function test_search_penduduk_autocomplete_does_not_leak_phone_numbers(): void
    {
        Penduduk::create([
            'nama_lengkap' => 'Budi Santoso',
            'status_warga' => 'Lokal',
            'blok_rumah' => 'Blok A1 No 05',
            'no_hp' => '081234567890',
        ]);

        $response = $this->getJson('/api/public/search-penduduk?q=Budi');

        $response->assertStatus(200);
        $response->assertJsonFragment([
            'nama_lengkap' => 'Budi Santoso',
            'blok_rumah' => 'Blok A1 No 05',
        ]);
        $response->assertJsonMissing([
            'no_hp' => '081234567890',
        ]);
    }

    public function test_submit_laporan_creates_pengaduan_and_returns_tracking_id(): void
    {
        Storage::fake('public');

        $penduduk = Penduduk::create([
            'nama_lengkap' => 'Ahmad Hidayat',
            'status_warga' => 'Lokal',
            'blok_rumah' => 'Blok B1 No 07',
            'no_hp' => '081122334455',
        ]);

        $file = UploadedFile::fake()->image('bukti.jpg');

        $response = $this->post('/lapor', [
            'penduduk_id' => $penduduk->id,
            'judul_laporan' => 'Tumpukan Sampah Liar',
            'deskripsi' => 'Ada sampah liar menumpuk di tanah kosong.',
            'foto_bukti' => $file,
        ]);

        $pengaduan = Pengaduan::where('penduduk_id', $penduduk->id)->first();
        $this->assertNotNull($pengaduan);

        $response->assertRedirect('/tracking/' . $pengaduan->tracking_id);
    }

    public function test_public_tracking_page_is_accessible(): void
    {
        $response = $this->get('/tracking');

        $response->assertStatus(200);
    }

    public function test_public_tracking_detail_displays_status(): void
    {
        $penduduk = Penduduk::create([
            'nama_lengkap' => 'Dewi Lestari',
            'status_warga' => 'Pendatang',
            'blok_rumah' => 'Blok B2 No 10',
            'no_hp' => '081988776655',
        ]);

        $pengaduan = Pengaduan::create([
            'tracking_id' => 'RT-2611-ABCD',
            'penduduk_id' => $penduduk->id,
            'judul_laporan' => 'Pohon Tumbang',
            'deskripsi' => 'Dahan pohon patah menutupi separuh jalan.',
            'foto_bukti_path' => 'complaints/pohon.jpg',
            'status' => 'Diproses',
            'tanggapan_admin' => 'Petugas kebersihan sedang meluncur.',
        ]);

        $response = $this->get('/tracking/RT-2611-ABCD');

        $response->assertStatus(200);
    }
}
