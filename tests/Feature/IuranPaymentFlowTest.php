<?php

namespace Tests\Feature;

use App\Models\IuranWarga;
use App\Models\Keuangan;
use App\Models\Penduduk;
use App\Models\TarifIuran;
use App\Models\User;
use App\Services\IuranService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IuranPaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private Penduduk $penduduk;
    private TarifIuran $tarif;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create();

        $this->penduduk = Penduduk::create([
            'nama_lengkap' => 'Budi Santoso',
            'status_warga' => 'Lokal',
            'alamat_rumah' => 'Jl. Mawar No. 01 RT 02',
            'no_hp' => '081234567890',
        ]);

        $this->tarif = TarifIuran::create([
            'nama_tarif' => 'Iuran Warga Tetap',
            'nominal' => 50000,
            'target_warga' => 'Lokal',
            'is_active' => true,
        ]);
    }

    public function test_service_generates_billings_and_returns_matrix(): void
    {
        $service = app(IuranService::class);
        $data = $service->getMatrixData(2026, null, null);

        $this->assertNotEmpty($data['residents']);
        $this->assertEquals(2026, $data['tahun']);
        $this->assertArrayHasKey('stats', $data);
    }

    public function test_service_can_process_multi_month_payment_and_sync_keuangan(): void
    {
        $service = app(IuranService::class);
        $service->ensureBillingGenerated(2026);

        // Pay for January, February, March (3 months x 50.000 = 150.000)
        $paidRecords = $service->bayarIuran(
            $this->penduduk,
            [1, 2, 3],
            2026,
            'Transfer',
            $this->admin,
            'Bayar lunas 3 bulan pertama via transfer BCA'
        );

        $this->assertCount(3, $paidRecords);
        $this->assertEquals('Lunas', $paidRecords[0]->status);
        $this->assertNotNull($paidRecords[0]->nomor_kwitansi);
        $this->assertNotNull($paidRecords[0]->keuangan_id);

        // Verify Keuangan record was automatically created
        $keuangan = Keuangan::find($paidRecords[0]->keuangan_id);
        $this->assertNotNull($keuangan);
        $this->assertEquals('Masuk', $keuangan->jenis_transaksi);
        $this->assertEquals('Iuran Warga', $keuangan->kategori);
        $this->assertEquals(150000, $keuangan->nominal);

        // Verify WhatsApp text generated properly
        $waText = $service->generateWhatsAppText($paidRecords, $this->penduduk);
        $this->assertStringContainsString('Budi Santoso', $waText);
        $this->assertStringContainsString('150.000', $waText);
        $this->assertStringContainsString($paidRecords[0]->nomor_kwitansi, $waText);
    }

    public function test_service_can_cancel_payment_and_remove_keuangan_entry(): void
    {
        $service = app(IuranService::class);
        $service->ensureBillingGenerated(2026);

        $paidRecords = $service->bayarIuran(
            $this->penduduk,
            [5],
            2026,
            'Tunai',
            $this->admin
        );

        $iuran = $paidRecords[0];
        $keuanganId = $iuran->keuangan_id;

        $this->assertDatabaseHas('keuangan', ['id' => $keuanganId]);

        // Cancel the payment
        $service->batalBayar($iuran);

        $iuran->refresh();
        $this->assertEquals('Belum Lunas', $iuran->status);
        $this->assertNull($iuran->nomor_kwitansi);
        $this->assertNull($iuran->keuangan_id);

        // Keuangan record must be deleted to maintain cash ledger integrity
        $this->assertDatabaseMissing('keuangan', ['id' => $keuanganId]);
    }
}
