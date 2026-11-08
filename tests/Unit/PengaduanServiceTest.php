<?php

namespace Tests\Unit;

use App\Models\Penduduk;
use App\Models\Pengaduan;
use App\Services\PengaduanService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PengaduanServiceTest extends TestCase
{
    use RefreshDatabase;

    private PengaduanService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PengaduanService();
    }

    public function test_generate_tracking_id_matches_expected_format(): void
    {
        $trackingId = $this->service->generateTrackingId();

        $this->assertMatchesRegularExpression('/^RT-\d{4}-[A-Z0-9]{4}$/', $trackingId);
    }

    public function test_create_complaint_stores_file_and_saves_record(): void
    {
        Storage::fake('public');

        $penduduk = Penduduk::create([
            'nama_lengkap' => 'Budi Santoso',
            'status_warga' => 'Lokal',
            'blok_rumah' => 'Blok A1 No 05',
            'no_hp' => '081234567890',
        ]);

        $file = UploadedFile::fake()->image('bukti.jpg', 600, 400);

        $pengaduan = $this->service->createComplaint([
            'penduduk_id' => $penduduk->id,
            'judul_laporan' => 'Saluran Air Mampet',
            'deskripsi' => 'Saluran got di depan rumah mampet dan bau.',
        ], $file);

        $this->assertInstanceOf(Pengaduan::class, $pengaduan);
        $this->assertNotEmpty($pengaduan->tracking_id);
        $this->assertEquals('Menunggu', $pengaduan->status);
        $this->assertStringStartsWith('complaints/', $pengaduan->foto_bukti_path);
        Storage::disk('public')->assertExists($pengaduan->foto_bukti_path);
    }
}
