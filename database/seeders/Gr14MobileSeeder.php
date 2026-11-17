<?php

namespace Database\Seeders;

use App\Models\BankSampahJadwal;
use App\Models\BankSampahKatalog;
use App\Models\Pengumuman;
use App\Models\Rt;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class Gr14MobileSeeder extends Seeder
{
    public function run(): void
    {
        $rt14 = Rt::where('slug', 'rt14')->first() ?? Rt::first();
        $rtId = $rt14?->id;

        // 1. Seed Pengumuman RT 14
        $pengumumanData = [
            [
                'rt_id' => $rtId,
                'judul' => 'Kerja Bakti Bersama & Fogging Lingkungan RT 14',
                'kategori' => 'Kerja Bakti',
                'isi' => 'Diberitahukan kepada seluruh warga RT 14 (warga tetap maupun bapak/ibu yang ngekos & kontrakan) untuk hadir dalam giat kerja bakti membersihkan selokan dan fogging pencegahan DBD. Harap membawa peralatan kebersihan masing-masing. Disediakan kopi, teh, dan konsumsi dari kas RT.',
                'tanggal_kegiatan' => Carbon::now()->addDays(3)->toDateString(),
                'lokasi_kegiatan' => 'Titik Kumpul: Pos Kamling RT 14 / Gang Anggrek',
                'kontak_pic' => '0812-9988-1414 (Pak RT)',
                'is_pinned' => true,
                'is_aktif' => true,
            ],
            [
                'rt_id' => $rtId,
                'judul' => 'Jadwal Posyandu Balita & Lansia Melati 14',
                'kategori' => 'Posyandu',
                'isi' => 'Pemeriksaan rutin tumbuh kembang balita, imunisasi lengkap, serta cek tensi & gula darah gratis untuk warga lansia. Mohon membawa buku KIA/KMS.',
                'tanggal_kegiatan' => Carbon::now()->addDays(8)->toDateString(),
                'lokasi_kegiatan' => 'Balai Warga RT 14',
                'kontak_pic' => '0856-7788-9900 (Kader Bu Siti)',
                'is_pinned' => false,
                'is_aktif' => true,
            ],
            [
                'rt_id' => $rtId,
                'judul' => 'Himbauan Kamtibmas: Wajib Lapor 1x24 Jam bagi Pendatang',
                'kategori' => 'Umum',
                'isi' => 'Mengingat ketertiban dan kenyamanan lingkungan, dihimbau kepada seluruh pemilik kos dan rumah kontrakan di lingkungan RT 14 untuk mengarahkan penghuni baru mendata diri melalui Aplikasi GR14 pada menu Registrasi Pendatang.',
                'tanggal_kegiatan' => Carbon::now()->toDateString(),
                'lokasi_kegiatan' => 'Lingkungan RT 14',
                'kontak_pic' => '0813-2211-1414 (Seksi Keamanan)',
                'is_pinned' => true,
                'is_aktif' => true,
            ],
        ];

        foreach ($pengumumanData as $p) {
            Pengumuman::updateOrCreate(['judul' => $p['judul'], 'rt_id' => $rtId], $p);
        }

        // 2. Seed Katalog Bank Sampah RT 14
        $katalogData = [
            // Plastik
            ['kategori' => 'Plastik', 'nama_item' => 'Botol Plastik PET Bening (Aqua/Le Minerale)', 'satuan' => 'kg', 'harga_per_satuan' => 4500, 'deskripsi_syarat' => 'Botol bersih, tanpa tutup dan label, kondisi kering.', 'icon' => 'bottle'],
            ['kategori' => 'Plastik', 'nama_item' => 'Plastik Keras / Tutup Botol / Emberan', 'satuan' => 'kg', 'harga_per_satuan' => 3000, 'deskripsi_syarat' => 'Plastik tebal warna-warni, baskom pecah, tutup botol.', 'icon' => 'recycle'],
            ['kategori' => 'Plastik', 'nama_item' => 'Gelas Plastik Bersih (PP)', 'satuan' => 'kg', 'harga_per_satuan' => 3500, 'deskripsi_syarat' => 'Gelas plastik minuman bersih tanpa sablon.', 'icon' => 'coffee'],
            // Kertas & Kardus
            ['kategori' => 'Kertas & Kardus', 'nama_item' => 'Kardus Bersih & Kering', 'satuan' => 'kg', 'harga_per_satuan' => 2200, 'deskripsi_syarat' => 'Kardus box dipipihkan, tidak basah/lembab.', 'icon' => 'box'],
            ['kategori' => 'Kertas & Kardus', 'nama_item' => 'Kertas Buku Tulis / HVS', 'satuan' => 'kg', 'harga_per_satuan' => 2500, 'deskripsi_syarat' => 'Kertas putih, buku berkas bekas tanpa jilid kawat.', 'icon' => 'book'],
            ['kategori' => 'Kertas & Kardus', 'nama_item' => 'Koran Bekas', 'satuan' => 'kg', 'harga_per_satuan' => 1800, 'deskripsi_syarat' => 'Koran kering rapi terikat.', 'icon' => 'newspaper'],
            // Logam & Besi
            ['kategori' => 'Logam & Besi', 'nama_item' => 'Kaleng Minuman Aluminium', 'satuan' => 'kg', 'harga_per_satuan' => 14000, 'deskripsi_syarat' => 'Kaleng soda/larutan dipipihkan, kondisi kering.', 'icon' => 'metal'],
            ['kategori' => 'Logam & Besi', 'nama_item' => 'Besi Padat / Plat Bekas', 'satuan' => 'kg', 'harga_per_satuan' => 5000, 'deskripsi_syarat' => 'Potongan besi bebas semen/cat tebal.', 'icon' => 'hammer'],
            // Minyak Jelantah
            ['kategori' => 'Minyak Jelantah', 'nama_item' => 'Minyak Goreng Bekas (Jelantah)', 'satuan' => 'liter', 'harga_per_satuan' => 7000, 'deskripsi_syarat' => 'Sudah disaring dari remah gorengan, simpan dalam jeriken/botol.', 'icon' => 'oil'],
        ];

        foreach ($katalogData as $k) {
            BankSampahKatalog::updateOrCreate(
                ['rt_id' => $rtId, 'nama_item' => $k['nama_item']],
                $k
            );
        }

        // 3. Seed Jadwal Bank Sampah RT 14
        $jadwalData = [
            [
                'rt_id' => $rtId,
                'judul_kegiatan' => 'Penimbangan Rutin Pekan ke-2 Bank Sampah GR14',
                'tanggal' => Carbon::now()->addDays(4)->toDateString(),
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '11:00:00',
                'lokasi' => 'Balai Warga RT 14 (Depan Lapangan Voli)',
                'koordinator' => 'Pak Dedi (Seksi Lingkungan Hidup)',
                'no_hp_koordinator' => '0815-4455-6677',
                'catatan' => 'Bagi warga yang membawa lebih dari 10kg mendapatkan merchandise ramah lingkungan.',
                'status' => 'Akan Datang',
            ],
            [
                'rt_id' => $rtId,
                'judul_kegiatan' => 'Penimbangan Rutin Pekan ke-4 & Penukaran Saldo',
                'tanggal' => Carbon::now()->addDays(18)->toDateString(),
                'jam_mulai' => '08:00:00',
                'jam_selesai' => '11:30:00',
                'lokasi' => 'Pos Kamling RT 14 Blok C',
                'koordinator' => 'Ibu Wati (Bendahara Bank Sampah)',
                'no_hp_koordinator' => '0812-7788-9900',
                'catatan' => 'Penukaran tabungan sampah ke uang tunai atau potongan iuran kas RT.',
                'status' => 'Akan Datang',
            ],
        ];

        foreach ($jadwalData as $j) {
            BankSampahJadwal::updateOrCreate(
                ['rt_id' => $rtId, 'judul_kegiatan' => $j['judul_kegiatan']],
                $j
            );
        }
    }
}

