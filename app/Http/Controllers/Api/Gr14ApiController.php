<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BankSampahJadwal;
use App\Models\BankSampahKatalog;
use App\Models\IuranWarga;
use App\Models\Keuangan;
use App\Models\PendaftaranPendatang;
use App\Models\Penduduk;
use App\Models\Pengaduan;
use App\Models\Pengumuman;
use App\Models\Rt;
use App\Models\TarifIuran;
use App\Models\User;
use App\Services\IuranService;
use App\Services\PengaduanService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class Gr14ApiController extends Controller
{
    /**
     * Resolusi unit RT berdasarkan Header 'X-RT-Slug' atau query param 'rt'.
     * Default mundur ke RT 14 atau RT pertama jika tidak dispesifikasikan.
     */
    protected function getRt14(?Request $request = null): ?Rt
    {
        if ($request) {
            $slug = $request->header('X-RT-Slug')
                ?? $request->query('rt_slug')
                ?? $request->query('rt')
                ?? $request->input('rt_slug')
                ?? $request->input('rt');

            if ($slug) {
                $rt = Rt::where('slug', $slug)->first();
                if ($rt) {
                    return $rt;
                }
            }
        }

        return Rt::where('slug', 'rt14')->first() ?? Rt::first();
    }

    /**
     * Sensor Nama untuk Menjaga Privasi (Contoh: "Budi Santoso" -> "Bu** Sa*****")
     */
    protected function maskName(string $name): string
    {
        $words = explode(' ', trim($name));
        $maskedWords = array_map(function ($word) {
            $len = strlen($word);
            if ($len <= 2) {
                return $word;
            }
            if ($len === 3) {
                return substr($word, 0, 1) . '**';
            }
            return substr($word, 0, 2) . str_repeat('*', $len - 2);
        }, $words);

        return implode(' ', $maskedWords);
    }

    /**
     * Sensor NIK untuk Tampilan Publik (Contoh: "3471011505750001" -> "347101******0001")
     */
    protected function maskNik(?string $nik): string
    {
        if (! $nik) {
            return '-';
        }
        $len = strlen($nik);
        if ($len <= 6) {
            return '******';
        }

        return substr($nik, 0, 6) . '******' . substr($nik, -4);
    }

    /**
     * 0. Daftar Unit RT Mitra Terdaftar (Pilihan Wilayah di Mobile App)
     */
    public function listRts(): JsonResponse
    {
        $rts = Rt::where('status_aktif', true)->get()->map(function ($rt) {
            return [
                'id' => $rt->id,
                'nama_rt' => $rt->nama_rt,
                'nama_rw' => $rt->nama_rw,
                'kelurahan' => $rt->kelurahan,
                'kecamatan' => $rt->kecamatan,
                'kota' => $rt->kota ?? $rt->kabupaten_kota,
                'provinsi' => $rt->provinsi,
                'slug' => $rt->slug,
                'logo' => $rt->logo,
                'status_aktif' => (bool) $rt->status_aktif,
            ];
        });

        return response()->json([
            'status' => 'success',
            'data' => $rts,
        ]);
    }

    /**
     * 1. Overview & Ringkasan Beranda Aplikasi GR14
     */
    public function overview(Request $request): JsonResponse
    {
        $rt = $this->getRt14($request);
        $rtId = $rt?->id;

        // Saldo Kas
        $kasMasuk = (float) Keuangan::when($rtId, fn($q) => $q->where('rt_id', $rtId))
            ->where('jenis_transaksi', 'Masuk')
            ->sum('nominal');

        $kasKeluar = (float) Keuangan::when($rtId, fn($q) => $q->where('rt_id', $rtId))
            ->where('jenis_transaksi', 'Keluar')
            ->sum('nominal');

        $saldoKas = $kasMasuk - $kasKeluar;

        // Pengumuman Penting (Pinned atau Terkini)
        $pengumumanTerbaru = Pengumuman::when($rtId, fn($q) => $q->where('rt_id', $rtId))
            ->where('is_aktif', true)
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at')
            ->take(3)
            ->get();

        // Jadwal Bank Sampah Mendatang
        $jadwalBankSampah = BankSampahJadwal::when($rtId, fn($q) => $q->where('rt_id', $rtId))
            ->where('tanggal', '>=', now()->toDateString())
            ->orderBy('tanggal')
            ->orderBy('jam_mulai')
            ->first();

        // Rekap Iuran Bulan Ini
        $currentMonth = (int) date('n');
        $currentYear = (int) date('Y');
        $iuranBulanIni = IuranWarga::when($rtId, fn($q) => $q->where('rt_id', $rtId))
            ->where('tahun', $currentYear)
            ->where('bulan', $currentMonth)
            ->get();

        $totalWargaBayar = $iuranBulanIni->where('status', 'Lunas')->count();
        $totalWargaTercatat = $iuranBulanIni->count();
        $persentaseIuran = $totalWargaTercatat > 0 ? round(($totalWargaBayar / $totalWargaTercatat) * 100) : 0;

        return response()->json([
            'status' => 'success',
            'data' => [
                'rt_info' => [
                    'id' => $rt?->id,
                    'nama_aplikasi' => 'GR14 Mobile',
                    'nama_rt' => $rt->nama_rt ?? 'RT 14',
                    'nama_rw' => $rt->nama_rw ?? 'RW 08',
                    'nomor_rw' => $rt->nama_rw ?? '08',
                    'kelurahan' => $rt->kelurahan ?? 'Pasir Angin',
                    'kecamatan' => $rt->kecamatan ?? 'Cileungsi',
                    'kabupaten_kota' => $rt->kota ?? $rt->kabupaten_kota ?? 'Kabupaten Bogor',
                    'kota' => $rt->kota ?? $rt->kabupaten_kota ?? 'Kabupaten Bogor',
                    'provinsi' => $rt->provinsi ?? 'Jawa Barat',
                    'slug' => $rt->slug ?? 'rt14',
                    'hotline_darurat' => $rt->no_hp_ketua_rt ?? '0812-9988-1414',
                    'rekening_resmi' => [
                        'bank' => 'Bank Mandiri',
                        'nomor_rekening' => '133-00-141426-0',
                        'atas_nama' => 'KAS ' . ($rt->nama_rt ?? 'RT 14') . ' ' . ($rt->nama_rw ?? 'RW 08'),
                        'qris_tersedia' => true,
                    ],
                ],
                'ringkasan_kas' => [
                    'total_saldo' => $saldoKas,
                    'total_pemasukan' => $kasMasuk,
                    'total_pengeluaran' => $kasKeluar,
                    'format_saldo' => 'Rp ' . number_format($saldoKas, 0, ',', '.'),
                    'format_masuk' => 'Rp ' . number_format($kasMasuk, 0, ',', '.'),
                    'format_keluar' => 'Rp ' . number_format($kasKeluar, 0, ',', '.'),
                ],
                'jadwal_bank_sampah_terdekat' => $jadwalBankSampah ? [
                    'judul' => $jadwalBankSampah->judul_kegiatan,
                    'tanggal' => $jadwalBankSampah->tanggal->format('d M Y'),
                    'jam' => substr($jadwalBankSampah->jam_mulai, 0, 5) . ' - ' . substr($jadwalBankSampah->jam_selesai, 0, 5) . ' WIB',
                    'lokasi' => $jadwalBankSampah->lokasi,
                    'status' => $jadwalBankSampah->status,
                ] : null,
                'persentase_iuran_bulan_ini' => [
                    'bulan' => IuranService::NAMA_BULAN[$currentMonth],
                    'tahun' => $currentYear,
                    'persentase' => $persentaseIuran,
                    'sudah_bayar' => $totalWargaBayar,
                    'total_warga' => $totalWargaTercatat,
                ],
                'pengumuman_pinned' => $pengumumanTerbaru,
                'privasi_statement' => 'Aplikasi GR14 menerapkan enkripsi data dan masking identitas. Data kontak pribadi tidak pernah dipublikasikan.',
            ],
        ]);
    }

    /**
     * 2. Info Kas & Transparansi Keuangan RT 14
     */
    public function keuangan(Request $request): JsonResponse
    {
        $rt = $this->getRt14($request);
        $rtId = $rt?->id;

        $bulan = $request->query('bulan'); // 1-12
        $tahun = $request->query('tahun', date('Y'));
        $kategori = $request->query('kategori');
        $jenis = $request->query('jenis'); // 'Masuk' atau 'Keluar'

        $query = Keuangan::when($rtId, fn($q) => $q->where('rt_id', $rtId))
            ->when($tahun, fn($q) => $q->whereYear('tanggal_transaksi', $tahun))
            ->when($bulan, fn($q) => $q->whereMonth('tanggal_transaksi', $bulan))
            ->when($kategori, fn($q) => $q->where('kategori', $kategori))
            ->when($jenis, fn($q) => $q->where('jenis_transaksi', $jenis));

        $totalMasuk = (clone $query)->where('jenis_transaksi', 'Masuk')->sum('nominal');
        $totalKeluar = (clone $query)->where('jenis_transaksi', 'Keluar')->sum('nominal');
        $saldoBerjalan = (float) $totalMasuk - (float) $totalKeluar;

        // Saldo All-Time
        $allMasuk = (float) Keuangan::when($rtId, fn($q) => $q->where('rt_id', $rtId))->where('jenis_transaksi', 'Masuk')->sum('nominal');
        $allKeluar = (float) Keuangan::when($rtId, fn($q) => $q->where('rt_id', $rtId))->where('jenis_transaksi', 'Keluar')->sum('nominal');
        $saldoKasTotal = $allMasuk - $allKeluar;

        $transaksi = $query->orderByDesc('tanggal_transaksi')
            ->orderByDesc('id')
            ->paginate(20);

        // Transformasi transaksi publik: lindungi privasi, ekspos uraian kas
        $transaksiFormatted = collect($transaksi->items())->map(function ($item) {
            return [
                'id' => $item->id,
                'jenis_transaksi' => $item->jenis_transaksi,
                'kategori' => $item->kategori,
                'nominal' => (float) $item->nominal,
                'format_nominal' => ($item->jenis_transaksi === 'Masuk' ? '+ Rp ' : '- Rp ') . number_format($item->nominal, 0, ',', '.'),
                'keterangan' => $item->keterangan ?? 'Operasional Kas RT 14',
                'tanggal' => Carbon::parse($item->tanggal_transaksi)->translatedFormat('d F Y'),
                'raw_date' => $item->tanggal_transaksi,
            ];
        });

        // Rekap Kategori Pengeluaran
        $kategoriSummary = Keuangan::when($rtId, fn($q) => $q->where('rt_id', $rtId))
            ->whereYear('tanggal_transaksi', $tahun)
            ->where('jenis_transaksi', 'Keluar')
            ->select('kategori', DB::raw('SUM(nominal) as total'))
            ->groupBy('kategori')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'saldo_kas_umum' => $saldoKasTotal,
                'format_saldo_kas_umum' => 'Rp ' . number_format($saldoKasTotal, 0, ',', '.'),
                'rekap_filter' => [
                    'pemasukan' => (float) $totalMasuk,
                    'pengeluaran' => (float) $totalKeluar,
                    'selisih' => $saldoBerjalan,
                    'format_pemasukan' => 'Rp ' . number_format($totalMasuk, 0, ',', '.'),
                    'format_pengeluaran' => 'Rp ' . number_format($totalKeluar, 0, ',', '.'),
                ],
                'kategori_pengeluaran' => $kategoriSummary,
                'transaksi' => $transaksiFormatted,
                'pagination' => [
                    'current_page' => $transaksi->currentPage(),
                    'last_page' => $transaksi->lastPage(),
                    'total' => $transaksi->total(),
                ],
            ],
        ]);
    }

    /**
     * 3. Bank Sampah RT 14 (Katalog Harga & Jadwal Penimbangan)
     */
    public function bankSampah(Request $request): JsonResponse
    {
        $rt = $this->getRt14($request);
        $rtId = $rt?->id;

        $katalog = BankSampahKatalog::when($rtId, fn($q) => $q->where('rt_id', $rtId))
            ->where('is_aktif', true)
            ->orderBy('kategori')
            ->orderBy('nama_item')
            ->get()
            ->groupBy('kategori');

        $jadwalList = BankSampahJadwal::when($rtId, fn($q) => $q->where('rt_id', $rtId))
            ->orderBy('tanggal', 'desc')
            ->take(5)
            ->get()
            ->map(function ($j) {
                return [
                    'id' => $j->id,
                    'judul_kegiatan' => $j->judul_kegiatan,
                    'tanggal' => $j->tanggal->format('Y-m-d'),
                    'tanggal_formatted' => $j->tanggal->translatedFormat('l, d F Y'),
                    'jam' => substr($j->jam_mulai, 0, 5) . ' - ' . substr($j->jam_selesai, 0, 5) . ' WIB',
                    'lokasi' => $j->lokasi,
                    'koordinator' => $j->koordinator ?? 'Seksi Lingkungan Hidup RT 14',
                    'catatan' => $j->catatan,
                    'status' => $j->status,
                ];
            });

        return response()->json([
            'status' => 'success',
            'data' => [
                'nama_unit' => 'Bank Sampah Berkah Mandiri RT 14',
                'slogan' => 'Pilah Sampah dari Rumah, Ubah Sampah Jadi Rupiah & Lingkungan Asri',
                'lokasi_pusat' => 'Balai Warga RT 14 / Lapangan Serbaguna',
                'kontak_pengelola' => '0857-1144-1400 (Seksi Lingkungan Hidup)',
                'jadwal' => $jadwalList,
                'katalog' => $katalog,
                'panduan_pilah' => [
                    [
                        'judul' => 'Kering & Bersih',
                        'deskripsi' => 'Pastikan botol atau kardus dalam keadaan bersih dari sisa cairan atau minyak.',
                    ],
                    [
                        'judul' => 'Pipihkan / Lipat',
                        'deskripsi' => 'Lipat kardus dan remas botol plastik untuk menghemat ruang tampung.',
                    ],
                    [
                        'judul' => 'Pisahkan per Kategori',
                        'deskripsi' => 'Kelompokkan plastik bening, kaleng, kardus, dan minyak jelantah pada kantong terpisah.',
                    ],
                ],
            ],
        ]);
    }

    /**
     * 4. Iuran Transparan & Cek Status Iuran Warga
     * Menjaga kerahasiaan: Nama warga disamarkan (masking) dan NIK/No HP tidak pernah dikembalikan.
     */
    public function iuran(Request $request): JsonResponse
    {
        $rt = $this->getRt14($request);
        $rtId = $rt?->id;

        $tahun = (int) $request->query('tahun', date('Y'));
        $search = trim((string) $request->query('search', ''));

        $iuranService = app(IuranService::class);
        $matrix = $iuranService->getMatrixData($tahun, $search ?: null, null, $rtId, true);

        // Sanitisasi data warga untuk privasi publik di aplikasi mobile
        $maskedResidents = collect($matrix['residents'])->map(function ($r) {
            return [
                'id' => $r['id'],
                'nama_lengkap_masked' => $this->maskName($r['nama_lengkap']),
                'alamat_rumah' => $r['alamat_rumah'] ?? 'RT 14',
                'status_warga' => $r['status_warga'],
                'total_bulan_lunas' => $r['total_bulan_lunas'],
                'total_nominal_lunas' => $r['total_nominal_lunas'],
                'iuran_bulanan' => $r['iuran_bulanan'],
                // JANGAN masukkan no_hp atau nik disini untuk perlindungan data pribadi
            ];
        });

        $tarifList = TarifIuran::when($rtId, fn($q) => $q->where('rt_id', $rtId))
            ->where('is_active', true)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'tahun' => $tahun,
                'statistik' => $matrix['stats'],
                'tarif_resmi' => $tarifList,
                'rekening_pembayaran' => [
                    'bank' => 'Bank Mandiri',
                    'no_rekening' => '133-00-141426-0',
                    'atas_nama' => 'KAS ' . ($rt->nama_rt ?? 'RT 14') . ' ' . ($rt->nama_rw ?? 'RW 08'),
                    'instruksi' => 'Harap cantumkan keterangan: Iuran-[Nama/Blok]-[Bulan], atau kirimkan bukti transfer ke Bendahara RT.',
                    'kontak_bendahara' => $rt->no_hp_ketua_rt ?? '0812-3344-1414',
                ],
                'daftar_warga' => $maskedResidents,
                'nama_bulan' => IuranService::NAMA_BULAN,
            ],
        ]);
    }

    /**
     * 4b. Cek Iuran Mandiri Warga Berdasarkan NIK (Detail Pembayaran Pribadi)
     */
    public function cekIuranNik(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => 'required|string|digits:16',
            'tahun' => 'nullable|integer',
        ], [
            'nik.required' => 'Nomor Induk Kependudukan (NIK) wajib diisi.',
            'nik.digits' => 'NIK harus berjumlah 16 digit angka.',
        ]);

        $rt = $this->getRt14($request);
        $rtId = $rt?->id;
        $tahun = (int) ($validated['tahun'] ?? date('Y'));

        $penduduk = Penduduk::withoutGlobalScopes()
            ->where('nik', $validated['nik'])
            ->when($rtId, fn($q) => $q->where('rt_id', $rtId))
            ->first();

        if (! $penduduk) {
            return response()->json([
                'status' => 'error',
                'message' => 'NIK tidak terdaftar sebagai warga di ' . ($rt ? $rt->nama_rt : 'RT ini') . '.',
            ], 404);
        }

        if ($penduduk->status_aktif === 'Pindah Keluar') {
            return response()->json([
                'status' => 'error',
                'message' => 'Data warga dengan NIK ini tercatat telah pindah keluar dan diarsipkan dari daftar tagihan iuran.',
            ], 400);
        }

        if ($penduduk->status_aktif === 'Meninggal Dunia') {
            return response()->json([
                'status' => 'error',
                'message' => 'Data warga dengan NIK ini tercatat telah meninggal dunia dan diarsipkan dari daftar tagihan iuran.',
            ], 400);
        }

        $iuranService = app(IuranService::class);
        $matrix = $iuranService->getMatrixData($tahun, $penduduk->nama_lengkap, null, $rtId, true);
        $residentData = collect($matrix['residents'])->firstWhere('id', $penduduk->id);

        $tarifList = TarifIuran::when($rtId, fn($q) => $q->where('rt_id', $rtId))
            ->where('is_active', true)
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'penduduk' => [
                    'id' => $penduduk->id,
                    'nama_lengkap' => $penduduk->nama_lengkap,
                    'nik_masked' => $this->maskNik($penduduk->nik),
                    'alamat_rumah' => $penduduk->alamat_rumah ?? $penduduk->blok_rumah ?? '-',
                    'status_warga' => $penduduk->status_warga,
                ],
                'tahun' => $tahun,
                'detail_iuran' => $residentData ? $residentData['iuran_bulanan'] : [],
                'total_bulan_lunas' => $residentData ? $residentData['total_bulan_lunas'] : 0,
                'total_nominal_lunas' => $residentData ? $residentData['total_nominal_lunas'] : 0,
                'tarif_resmi' => $tarifList,
                'nama_bulan' => IuranService::NAMA_BULAN,
            ],
        ]);
    }

    /**
     * 5. Pengumuman RT 14
     */
    public function pengumuman(Request $request): JsonResponse
    {
        $rt = $this->getRt14($request);
        $rtId = $rt?->id;

        $kategori = $request->query('kategori');

        $query = Pengumuman::when($rtId, fn($q) => $q->where('rt_id', $rtId))
            ->where('is_aktif', true)
            ->when($kategori, fn($q) => $q->where('kategori', $kategori))
            ->orderByDesc('is_pinned')
            ->orderByDesc('created_at');

        $pengumuman = $query->paginate(15);

        return response()->json([
            'status' => 'success',
            'data' => $pengumuman,
        ]);
    }

    /**
     * 6. Registrasi Mandiri Warga Pendatang (Kos, Kontrakan, Rumah Sewa)
     * Data pribadi (NIK, No HP, Dokumen KTP) dilindungi, hanya dapat ditinjau oleh Pengurus RT.
     */
    public function daftarPendatang(Request $request): JsonResponse
    {
        $rt = $this->getRt14($request);
        $rtId = $rt?->id;

        $validated = $request->validate([
            'nama_lengkap' => 'required|string|max:100',
            'nik' => 'nullable|string|max:20',
            'no_hp' => 'required|string|max:20',
            'jenis_kelamin' => 'required|in:Laki-laki,Perempuan',
            'agama' => 'nullable|string|max:30',
            'pekerjaan' => 'nullable|string|max:100',
            'tipe_hunian' => 'required|in:Kos,Kontrakan,Rumah Sewa,Keluarga/Menumpang',
            'nama_pemilik_hunian' => 'nullable|string|max:100',
            'no_hp_pemilik' => 'nullable|string|max:20',
            'alamat_asal' => 'required|string',
            'alamat_domisili_rt14' => 'required|string|max:150',
            'blok_rumah' => 'nullable|string|max:30',
            'tanggal_mulai_tinggal' => 'required|date',
            'alasan_tinggal' => 'required|in:Bekerja,Kuliah/Sekolah,Usaha,Keluarga,Lainnya',
            'kontak_darurat_nama' => 'nullable|string|max:100',
            'kontak_darurat_hp' => 'nullable|string|max:20',
            'kontak_darurat_hubungan' => 'nullable|string|max:50',
            'foto_identitas' => 'nullable|image|max:5120', // Maks 5MB
        ]);

        // Generate Nomor Registrasi Unik
        $random = strtoupper(Str::random(4));
        $dateCode = Carbon::now()->format('ym');
        $kodeRegistrasi = "GR14-PND-{$dateCode}-{$random}";

        $fotoPath = null;
        if ($request->hasFile('foto_identitas')) {
            $fotoPath = $request->file('foto_identitas')->store('documents/pendatang', 'local');
        }

        $pendaftaran = PendaftaranPendatang::create([
            'rt_id' => $rtId,
            'kode_registrasi' => $kodeRegistrasi,
            'nama_lengkap' => $validated['nama_lengkap'],
            'nik' => $validated['nik'] ?? null,
            'no_hp' => $validated['no_hp'],
            'jenis_kelamin' => $validated['jenis_kelamin'],
            'agama' => $validated['agama'] ?? null,
            'pekerjaan' => $validated['pekerjaan'] ?? null,
            'tipe_hunian' => $validated['tipe_hunian'],
            'nama_pemilik_hunian' => $validated['nama_pemilik_hunian'] ?? null,
            'no_hp_pemilik' => $validated['no_hp_pemilik'] ?? null,
            'alamat_asal' => $validated['alamat_asal'],
            'alamat_domisili_rt14' => $validated['alamat_domisili_rt14'],
            'blok_rumah' => $validated['blok_rumah'] ?? null,
            'tanggal_mulai_tinggal' => $validated['tanggal_mulai_tinggal'],
            'alasan_tinggal' => $validated['alasan_tinggal'],
            'kontak_darurat_nama' => $validated['kontak_darurat_nama'] ?? null,
            'kontak_darurat_hp' => $validated['kontak_darurat_hp'] ?? null,
            'kontak_darurat_hubungan' => $validated['kontak_darurat_hubungan'] ?? null,
            'foto_identitas_path' => $fotoPath,
            'status' => 'Menunggu Verifikasi',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Pendaftaran warga pendatang berhasil dikirimkan ke Pengurus RT 14.',
            'data' => [
                'kode_registrasi' => $kodeRegistrasi,
                'nama_lengkap' => $pendaftaran->nama_lengkap,
                'tipe_hunian' => $pendaftaran->tipe_hunian,
                'status' => $pendaftaran->status,
                'tanggal_daftar' => $pendaftaran->created_at->format('d M Y H:i'),
                'petunjuk' => 'Simpan kode registrasi Anda untuk mengecek status persetujuan dari Pengurus RT 14.',
            ],
        ], 201);
    }

    /**
     * 7. Cek Status Registrasi Pendatang Melalui Kode Unik
     */
    public function cekStatusPendatang(string $kodeRegistrasi): JsonResponse
    {
        $pendaftaran = PendaftaranPendatang::where('kode_registrasi', $kodeRegistrasi)->first();

        if (! $pendaftaran) {
            return response()->json([
                'status' => 'error',
                'message' => 'Kode registrasi tidak ditemukan. Pastikan format kode sudah benar.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'kode_registrasi' => $pendaftaran->kode_registrasi,
                'nama_lengkap_masked' => $this->maskName($pendaftaran->nama_lengkap),
                'tipe_hunian' => $pendaftaran->tipe_hunian,
                'alamat_domisili' => $pendaftaran->alamat_domisili_rt14,
                'blok_rumah' => $pendaftaran->blok_rumah,
                'status' => $pendaftaran->status,
                'catatan_admin' => $pendaftaran->catatan_admin,
                'tanggal_daftar' => $pendaftaran->created_at->format('d M Y H:i'),
                'tanggal_verifikasi' => $pendaftaran->verified_at?->format('d M Y H:i'),
            ],
        ]);
    }

    /**
     * 8. Login Otentikasi Khusus Pengurus RT
     */
    public function loginPengurus(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'username' => 'nullable|string',
            'email' => 'nullable|string',
            'password' => 'required|string',
        ]);

        $identifier = trim(strtolower($validated['username'] ?? $validated['email'] ?? ''));
        $password = $validated['password'];

        // 3 Pengurus Utama RT 14
        $officers = [
            'ketuart14' => [
                'name' => 'Bpk. H. Sukirman (Ketua RT 14)',
                'jabatan' => 'Ketua RT 14',
                'password' => 'aziz1234',
                'role' => 'admin',
                'permissions' => ['penduduk', 'keuangan', 'iuran', 'pengumuman', 'pengurus'],
                'no_hp' => '0812-3456-7890',
            ],
            'sekertarisrt14' => [
                'name' => 'Bpk. Ahmad Fauzi (Sekertaris RT 14)',
                'jabatan' => 'Sekertaris RT 14',
                'password' => '12345678',
                'role' => 'admin',
                'permissions' => ['penduduk', 'pengumuman', 'pengaduan'],
                'no_hp' => '0812-8877-6655',
            ],
            'bendaharart14' => [
                'name' => 'Ibu Hj. Maryam (Bendahara RT 14)',
                'jabatan' => 'Bendahara RT 14',
                'password' => '12345678',
                'role' => 'admin',
                'permissions' => ['keuangan', 'iuran', 'laporan'],
                'no_hp' => '0812-9876-5432',
            ],
        ];

        // Cek direct matches terhadap 3 akun pengurus utama
        $cleanKey = str_replace(['@rt.local', '@gria14.local', ' '], '', $identifier);
        if (isset($officers[$cleanKey]) && $officers[$cleanKey]['password'] === $password) {
            $matched = $officers[$cleanKey];
            return response()->json([
                'status' => 'success',
                'message' => 'Login berhasil. Selamat bertugas ' . $matched['name'] . '!',
                'data' => [
                    'user' => [
                        'id' => $cleanKey === 'ketuart14' ? 1 : ($cleanKey === 'sekertarisrt14' ? 2 : 3),
                        'name' => $matched['name'],
                        'email' => $cleanKey . '@rt.local',
                        'username' => $cleanKey,
                        'jabatan' => $matched['jabatan'],
                        'role' => $matched['role'],
                        'permissions' => $matched['permissions'],
                        'no_hp' => $matched['no_hp'],
                    ],
                    'token' => 'GR14-AUTH-' . base64_encode($cleanKey . ':' . now()->timestamp),
                ],
            ]);
        }

        // Cek database users bila ada
        $user = User::with('rt')->where('email', $identifier)
            ->orWhere('email', $identifier . '@rt.local')
            ->first();

        if ($user && Hash::check($password, $user->password)) {
            return response()->json([
                'status' => 'success',
                'message' => 'Login berhasil. Selamat bertugas!',
                'data' => [
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'jabatan' => $user->jabatan ?? 'Pengurus RT',
                        'role' => $user->role ?? 'admin',
                        'permissions' => $user->permissions ?? ['penduduk', 'keuangan', 'iuran', 'pengumuman'],
                        'no_hp' => $user->no_hp,
                        'rt_id' => $user->rt_id,
                        'rt' => $user->rt ? [
                            'id' => $user->rt->id,
                            'nama_rt' => $user->rt->nama_rt,
                            'nama_rw' => $user->rt->nama_rw,
                            'slug' => $user->rt->slug,
                        ] : null,
                    ],
                    'token' => 'GR14-AUTH-' . base64_encode($user->id . ':' . now()->timestamp),
                ],
            ]);
        }

        return response()->json([
            'status' => 'error',
            'message' => 'Username atau kata sandi pengurus salah. Silakan coba kembali.',
        ], 401);
    }

    /**
     * 9. Data Khusus Pengurus RT (Semua Pendaftar Pendatang Lengkap)
     */
    public function getPengurusPendatang(): JsonResponse
    {
        $rt = $this->getRt14($request);
        $rtId = $rt?->id;

        $pendatangs = PendaftaranPendatang::when($rtId, fn($q) => $q->where('rt_id', $rtId))
            ->orderByRaw("FIELD(status, 'Menunggu Verifikasi', 'Diverifikasi', 'Ditolak')")
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $pendatangs,
        ]);
    }

    /**
     * 10. Verifikasi atau Tolak Pendaftaran Pendatang oleh Pengurus RT
     */
    public function verifikasiPendatang(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:Diverifikasi,Ditolak',
            'catatan_admin' => 'nullable|string|max:255',
        ]);

        $pendatang = PendaftaranPendatang::find($id);
        if (! $pendatang) {
            return response()->json(['status' => 'error', 'message' => 'Data tidak ditemukan.'], 404);
        }

        $pendatang->update([
            'status' => $validated['status'],
            'catatan_admin' => $validated['catatan_admin'] ?? null,
            'verified_at' => now(),
        ]);

        return response()->json([
            'status' => 'success',
            'message' => "Pendaftaran warga {$pendatang->nama_lengkap} berhasil diperbarui menjadi {$validated['status']}.",
            'data' => $pendatang,
        ]);
    }

    /**
     * 11. Catat Transaksi Kas Masuk / Keluar oleh Pengurus
     */
    public function storeKeuanganPengurus(Request $request): JsonResponse
    {
        $rt = $this->getRt14($request);
        $rtId = $rt?->id;

        $validated = $request->validate([
            'jenis_transaksi' => 'required|in:Masuk,Keluar',
            'kategori' => 'required|string|max:100',
            'nominal' => 'required|numeric|min:1000',
            'keterangan' => 'required|string|max:255',
            'tanggal_transaksi' => 'nullable|date',
        ]);

        $keuangan = Keuangan::create([
            'rt_id' => $rtId,
            'jenis_transaksi' => $validated['jenis_transaksi'],
            'kategori' => $validated['kategori'],
            'nominal' => $validated['nominal'],
            'keterangan' => $validated['keterangan'],
            'tanggal_transaksi' => $validated['tanggal_transaksi'] ?? now()->toDateString(),
            'user_id' => auth()->id() ?? 1,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Transaksi kas berhasil dicatat.',
            'data' => $keuangan,
        ], 201);
    }

    /**
     * 12. Buat Pengumuman Baru oleh Pengurus RT
     */
    public function storePengumumanPengurus(Request $request): JsonResponse
    {
        $rt = $this->getRt14($request);
        $rtId = $rt?->id;

        $validated = $request->validate([
            'judul' => 'required|string|max:150',
            'kategori' => 'required|string|max:50',
            'isi' => 'required|string',
            'tanggal_kegiatan' => 'nullable|string|max:100',
            'lokasi_kegiatan' => 'nullable|string|max:150',
            'kontak_pic' => 'nullable|string|max:100',
            'is_pinned' => 'nullable|boolean',
        ]);

        $pengumuman = Pengumuman::create([
            'rt_id' => $rtId,
            'judul' => $validated['judul'],
            'kategori' => $validated['kategori'],
            'isi' => $validated['isi'],
            'tanggal_kegiatan' => $validated['tanggal_kegiatan'] ?? null,
            'lokasi_kegiatan' => $validated['lokasi_kegiatan'] ?? null,
            'kontak_pic' => $validated['kontak_pic'] ?? null,
            'is_pinned' => $validated['is_pinned'] ?? false,
            'is_aktif' => true,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Pengumuman warga berhasil diterbitkan.',
            'data' => $pengumuman,
        ], 201);
    }

    /**
     * 13. Verifikasi NIK Warga untuk Pengaduan Mobile (Anti-Spam)
     */
    public function checkNikPengaduan(Request $request): JsonResponse
    {
        $ip = $request->ip();

        // 1. Cek apakah IP sedang dalam masa penalti lockout (3x NIK salah)
        if (Cache::has("nik_lockout_{$ip}")) {
            $lockoutUntil = (int) Cache::get("nik_lockout_time_{$ip}", now()->timestamp + 600);
            $secondsRemaining = max(1, $lockoutUntil - now()->timestamp);
            $minutesRemaining = (int) ceil($secondsRemaining / 60);

            return response()->json([
                'status' => 'error',
                'valid' => false,
                'message' => "Terlalu banyak percobaan NIK tidak valid. Akses verifikasi dibatasi sementara demi keamanan data warga. Silakan coba kembali dalam {$minutesRemaining} menit.",
            ], 429);
        }

        $validated = $request->validate([
            'nik' => 'required|string|digits:16',
        ], [
            'nik.required' => 'Nomor Induk Kependudukan (NIK) wajib diisi.',
            'nik.digits' => 'NIK harus berjumlah 16 digit angka.',
        ]);

        $rt = $this->getRt14($request);
        $rtId = $rt?->id;

        $query = Penduduk::withoutGlobalScopes()->where('nik', $validated['nik']);
        if ($rtId) {
            $query->where('rt_id', $rtId);
        }

        $penduduk = $query->first();

        if (! $penduduk) {
            // Catat kegagalan per IP
            $fails = (int) Cache::get("nik_fails_{$ip}", 0) + 1;
            Cache::put("nik_fails_{$ip}", $fails, now()->addMinutes(15));

            if ($fails >= 3) {
                Cache::put("nik_lockout_{$ip}", true, now()->addMinutes(10));
                Cache::put("nik_lockout_time_{$ip}", now()->addMinutes(10)->timestamp, now()->addMinutes(10));
                Cache::forget("nik_fails_{$ip}");

                return response()->json([
                    'status' => 'error',
                    'valid' => false,
                    'message' => 'Terlalu banyak percobaan NIK tidak valid. Akses verifikasi dibatasi sementara selama 10 menit.',
                ], 429);
            }

            return response()->json([
                'status' => 'error',
                'valid' => false,
                'message' => 'Data warga dengan NIK tersebut tidak ditemukan di sistem. Pastikan NIK Anda sesuai data kependudukan RT.',
            ], 404);
        }

        // Reset fail counter jika berhasil
        Cache::forget("nik_fails_{$ip}");

        // Cek status validasi warga oleh Ketua RT
        if (in_array($penduduk->status_aktif, ['Menunggu Validasi', 'Menunggu Verifikasi'])) {
            return response()->json([
                'status' => 'error',
                'valid' => false,
                'message' => 'Data kependudukan dengan NIK ini masih dalam proses peninjauan/validasi oleh Ketua RT. Pengaduan baru dapat diajukan setelah disetujui.',
            ], 403);
        }

        if ($penduduk->status_aktif === 'Ditolak') {
            return response()->json([
                'status' => 'error',
                'valid' => false,
                'message' => 'Pendaftaran warga dengan NIK ini belum disetujui oleh Ketua RT.',
            ], 403);
        }

        if ($penduduk->status_aktif === 'Pindah Keluar') {
            return response()->json([
                'status' => 'error',
                'valid' => false,
                'message' => 'Data warga dengan NIK ini tercatat telah pindah keluar dari lingkungan RT.',
            ], 403);
        }

        if ($penduduk->status_aktif === 'Meninggal Dunia') {
            return response()->json([
                'status' => 'error',
                'valid' => false,
                'message' => 'Data warga dengan NIK ini tercatat telah meninggal dunia.',
            ], 403);
        }

        $maskedNik = strlen($validated['nik']) >= 10
            ? substr($validated['nik'], 0, 6) . '******' . substr($validated['nik'], -4)
            : '******';

        $alamat = $penduduk->alamat_rumah ?? $penduduk->blok_rumah ?? '-';

        return response()->json([
            'status' => 'success',
            'valid' => true,
            'message' => 'NIK warga berhasil diverifikasi.',
            'data' => [
                'id' => $penduduk->id,
                'nama_lengkap' => $penduduk->nama_lengkap,
                'nik_masked' => $maskedNik,
                'alamat_rumah' => $alamat,
                'blok_rumah' => $alamat,
            ],
        ]);
    }

    /**
     * 14. Kirim Laporan Pengaduan Warga dari Mobile App
     */
    public function storePengaduan(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nik' => 'required|string|digits:16',
            'judul' => 'nullable|string|max:150',
            'judul_laporan' => 'nullable|string|max:150',
            'deskripsi' => 'nullable|string|max:5000',
            'isi_pengaduan' => 'nullable|string|max:5000',
            'kategori' => 'nullable|string|max:50',
            'lokasi' => 'nullable|string|max:150',
            'foto_bukti' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:3072',
            'foto_bukti_base64' => 'nullable|string',
        ]);

        $judul = $validated['judul_laporan'] ?? $validated['judul'] ?? null;
        $deskripsi = $validated['deskripsi'] ?? $validated['isi_pengaduan'] ?? null;

        if (empty($judul)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Judul laporan tidak boleh kosong.',
            ], 422);
        }

        if (empty($deskripsi)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Deskripsi laporan tidak boleh kosong.',
            ], 422);
        }

        $rt = $this->getRt14($request);
        $rtId = $rt?->id;

        $penduduk = Penduduk::withoutGlobalScopes()
            ->where('nik', $validated['nik'])
            ->when($rtId, fn($q) => $q->where('rt_id', $rtId))
            ->first();

        if (! $penduduk) {
            return response()->json([
                'status' => 'error',
                'message' => 'NIK tidak terdaftar sebagai warga di unit RT ini. Pengaduan ditolak untuk mencegah spam.',
            ], 403);
        }

        if (in_array($penduduk->status_aktif, ['Menunggu Validasi', 'Menunggu Verifikasi', 'Ditolak', 'Pindah Keluar', 'Meninggal Dunia'])) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data kependudukan tidak aktif atau telah diarsipkan. Hanya warga aktif yang dapat membuat laporan pengaduan.',
            ], 403);
        }

        $photoPath = '';
        if ($request->hasFile('foto_bukti')) {
            $photoPath = $request->file('foto_bukti')->store('complaints', 'public');
        } elseif (! empty($validated['foto_bukti_base64'])) {
            $imageContent = base64_decode(preg_replace('#^data:image/\w+;base64,#i', '', $validated['foto_bukti_base64']));
            if ($imageContent) {
                $filename = 'complaints/mobile_' . Str::random(20) . '.jpg';
                \Illuminate\Support\Facades\Storage::disk('public')->put($filename, $imageContent);
                $photoPath = $filename;
            }
        }

        $service = app(PengaduanService::class);
        $trackingId = $service->generateTrackingId();

        $pengaduan = Pengaduan::create([
            'rt_id' => $rtId,
            'tracking_id' => $trackingId,
            'penduduk_id' => $penduduk->id,
            'nik_pelapor' => $validated['nik'],
            'nama_pelapor' => $penduduk->nama_lengkap,
            'no_hp_pelapor' => $penduduk->no_hp ?? null,
            'lokasi' => $validated['lokasi'] ?? ($penduduk->alamat_rumah ?? $penduduk->blok_rumah),
            'judul_laporan' => $judul,
            'judul' => $judul,
            'deskripsi' => $deskripsi,
            'isi_pengaduan' => $deskripsi,
            'kategori' => $validated['kategori'] ?? 'Lainnya',
            'foto_bukti_path' => $photoPath,
            'foto_bukti' => $photoPath,
            'lampiran' => $photoPath ? '/storage/' . $photoPath : null,
            'status' => 'Menunggu',
            'tanggapan_admin' => null,
            'tanggapan' => null,
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Laporan pengaduan berhasil dikirim.',
            'data' => [
                'id' => $pengaduan->id,
                'tracking_id' => $pengaduan->tracking_id,
                'status' => $pengaduan->status,
                'judul' => $pengaduan->judul_laporan,
                'pelapor' => $this->maskName($penduduk->nama_lengkap),
                'created_at' => $pengaduan->created_at->toIso8601String(),
            ],
        ], 201);
    }

    /**
     * 15. Cek Status Pengaduan Berdasarkan Tracking ID
     */
    public function statusPengaduan(string $trackingId): JsonResponse
    {
        $pengaduan = Pengaduan::withoutGlobalScopes()
            ->with(['penduduk', 'rt'])
            ->where('tracking_id', strtoupper(trim($trackingId)))
            ->first();

        if (! $pengaduan) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data pengaduan dengan nomor tracking tersebut tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $pengaduan->id,
                'tracking_id' => $pengaduan->tracking_id,
                'judul' => $pengaduan->judul_laporan,
                'deskripsi' => $pengaduan->deskripsi,
                'status' => $pengaduan->status,
                'kategori' => $pengaduan->kategori,
                'lokasi' => $pengaduan->lokasi,
                'foto_bukti_url' => $pengaduan->foto_bukti_path ? asset('storage/' . $pengaduan->foto_bukti_path) : null,
                'tanggapan_admin' => $pengaduan->tanggapan_admin ?? $pengaduan->tanggapan,
                'petugas_penindak' => $pengaduan->petugas_penindak,
                'tanggal_tindak_lanjut' => $pengaduan->tanggal_tindak_lanjut,
                'created_at' => $pengaduan->created_at->toIso8601String(),
                'updated_at' => $pengaduan->updated_at->toIso8601String(),
            ],
        ]);
    }

    /**
     * 16. Riwayat Pengaduan Milik Warga Tertentu Berdasarkan NIK
     */
    public function riwayatPengaduan(string $nik): JsonResponse
    {
        $cleanNik = trim($nik);

        $pengaduans = Pengaduan::withoutGlobalScopes()
            ->where(function ($q) use ($cleanNik) {
                $q->where('nik_pelapor', $cleanNik)
                    ->orWhereHas('penduduk', fn ($sq) => $sq->where('nik', $cleanNik));
            })
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => $pengaduans->map(function ($item) {
                return [
                    'id' => $item->id,
                    'tracking_id' => $item->tracking_id,
                    'judul' => $item->judul_laporan,
                    'status' => $item->status,
                    'kategori' => $item->kategori,
                    'created_at' => $item->created_at->toIso8601String(),
                ];
            }),
        ]);
    }
}

