<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BankSampahKas;
use App\Models\BankSampahKategori;
use App\Models\BankSampahPenarikan;
use App\Models\BankSampahSetoran;
use App\Models\Penduduk;
use App\Services\BankSampahService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class BankSampahController extends Controller
{
    public function __construct(
        protected BankSampahService $bankSampahService
    ) {}

    public function index(Request $request): Response
    {
        $tab = in_array($request->input('tab'), ['setoran', 'tabungan', 'kas'], true)
            ? $request->input('tab')
            : 'setoran';
        $search = trim((string) $request->input('search', ''));

        $data = $this->bankSampahService->getDashboardData($search ?: null);

        return Inertia::render('Admin/BankSampah/Index', [
            'tab' => $tab,
            'filters' => [
                'tab' => $tab,
                'search' => $search,
            ],
            ...$data,
        ]);
    }

    public function updateSetting(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'persen_warga' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'persen_warga.required' => 'Persentase warga wajib diisi.',
            'persen_warga.min' => 'Persentase warga minimal 0%.',
            'persen_warga.max' => 'Persentase warga maksimal 100%.',
        ]);

        $setting = $this->bankSampahService->updateSetting((float) $validated['persen_warga']);

        return redirect()->back()->with(
            'success',
            "Rasio bagi hasil berhasil disimpan ({$setting->persen_warga}% Warga : {$setting->persen_pengurus}% Pengurus)."
        );
    }

    public function storeKategori(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'nama_jenis' => ['required', 'string', 'max:100'],
            'satuan' => ['required', 'string', 'in:kg,liter,pcs'],
            'harga_per_satuan' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'nama_jenis.required' => 'Nama jenis sampah wajib diisi.',
            'harga_per_satuan.required' => 'Harga per satuan wajib diisi.',
        ]);

        BankSampahKategori::create([
            'nama_jenis' => trim($validated['nama_jenis']),
            'satuan' => $validated['satuan'],
            'harga_per_satuan' => $validated['harga_per_satuan'],
            'keterangan' => $validated['keterangan'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()->back()->with('success', 'Jenis sampah berhasil ditambahkan.');
    }

    public function updateKategori(Request $request, BankSampahKategori $kategori): RedirectResponse
    {
        $this->authorizeSameRt($request, $kategori->rt_id);

        $validated = $request->validate([
            'nama_jenis' => ['required', 'string', 'max:100'],
            'satuan' => ['required', 'string', 'in:kg,liter,pcs'],
            'harga_per_satuan' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $kategori->update([
            'nama_jenis' => trim($validated['nama_jenis']),
            'satuan' => $validated['satuan'],
            'harga_per_satuan' => $validated['harga_per_satuan'],
            'keterangan' => $validated['keterangan'] ?? null,
            'is_active' => $validated['is_active'] ?? true,
        ]);

        return redirect()->back()->with('success', 'Jenis sampah berhasil diperbarui.');
    }

    public function destroyKategori(Request $request, BankSampahKategori $kategori): RedirectResponse
    {
        $this->authorizeSameRt($request, $kategori->rt_id);

        $kategori->delete();

        return redirect()->back()->with('success', 'Jenis sampah berhasil dihapus.');
    }

    public function storeSetoran(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'penduduk_id' => ['required', 'integer', 'exists:penduduk,id'],
            'tanggal_setor' => ['nullable', 'date'],
            'persen_warga' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'catatan' => ['nullable', 'string', 'max:255'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.kategori_id' => ['required', 'integer', 'exists:bank_sampah_kategori,id'],
            'items.*.berat' => ['required', 'numeric', 'gt:0'],
        ], [
            'penduduk_id.required' => 'Pilih warga penyetor sampah.',
            'items.required' => 'Tambahkan minimal satu jenis sampah yang ditimbang.',
            'items.*.berat.gt' => 'Berat/jumlah timbangan harus lebih dari 0.',
        ]);

        $penduduk = Penduduk::findOrFail($validated['penduduk_id']);
        $this->authorizeSameRt($request, $penduduk->rt_id);

        $setoran = $this->bankSampahService->catatSetoran($penduduk, $validated, $request->user());
        $waText = $this->bankSampahService->generateStrukSetoranWa($setoran, $penduduk);

        return redirect()->back()->with([
            'success' => 'Setoran sampah berhasil ditimbang & bagi hasil telah disalurkan!',
            'kwitansi' => [
                'no_kwitansi' => $setoran->kode_struk,
                'nama_warga' => $penduduk->nama_lengkap,
                'no_hp' => $penduduk->no_hp,
                'wa_text' => $waText,
            ],
        ]);
    }

    public function destroySetoran(Request $request, BankSampahSetoran $setoran): RedirectResponse
    {
        $this->authorizeSameRt($request, $setoran->rt_id);

        $this->bankSampahService->hapusSetoran($setoran);

        return redirect()->back()->with('success', 'Setoran sampah dibatalkan, saldo warga & Kas Bank Sampah telah disinkronkan.');
    }

    public function storePenarikan(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'penduduk_id' => ['required', 'integer', 'exists:penduduk,id'],
            'nominal' => ['required', 'numeric', 'gt:0'],
            'tanggal_tarik' => ['nullable', 'date'],
            'metode' => ['required', 'string', 'in:Tunai,Transfer'],
            'catatan' => ['nullable', 'string', 'max:255'],
        ], [
            'nominal.required' => 'Nominal penarikan wajib diisi.',
            'nominal.gt' => 'Nominal penarikan harus lebih dari Rp 0.',
        ]);

        $penduduk = Penduduk::findOrFail($validated['penduduk_id']);
        $this->authorizeSameRt($request, $penduduk->rt_id);

        $penarikan = $this->bankSampahService->tarikSaldoWarga($penduduk, $validated, $request->user());
        $sisaSaldo = number_format($this->bankSampahService->getSaldoWarga($penduduk->id), 0, ',', '.');
        $nominalFmt = number_format((float) $penarikan->nominal, 0, ',', '.');

        $waText = "*BUKTI PENCAIRAN TABUNGAN BANK SAMPAH*\n"
            . "----------------------------------------\n"
            . "No. Bukti   : *{$penarikan->kode_penarikan}*\n"
            . "Nama Warga  : *{$penduduk->nama_lengkap}*\n"
            . "Nominal     : *Rp {$nominalFmt}* ({$penarikan->metode})\n"
            . "Sisa Saldo  : Rp {$sisaSaldo}\n"
            . "----------------------------------------\n"
            . "Terima kasih atas partisipasi Anda di Bank Sampah!";

        return redirect()->back()->with([
            'success' => "Pencairan saldo tabungan {$penduduk->nama_lengkap} sebesar Rp {$nominalFmt} berhasil dicatat.",
            'kwitansi' => [
                'no_kwitansi' => $penarikan->kode_penarikan,
                'nama_warga' => $penduduk->nama_lengkap,
                'no_hp' => $penduduk->no_hp,
                'wa_text' => $waText,
            ],
        ]);
    }

    public function destroyPenarikan(Request $request, BankSampahPenarikan $penarikan): RedirectResponse
    {
        $this->authorizeSameRt($request, $penarikan->rt_id);

        $penarikan->delete();

        return redirect()->back()->with('success', 'Data penarikan dibatalkan dan saldo tabungan warga telah dikembalikan.');
    }

    public function storeKas(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'jenis_transaksi' => ['required', 'string', 'in:Masuk,Keluar'],
            'kategori' => ['required', 'string', 'max:80'],
            'nominal' => ['required', 'numeric', 'gt:0'],
            'tanggal_transaksi' => ['required', 'date'],
            'keterangan' => ['nullable', 'string', 'max:255'],
        ], [
            'nominal.gt' => 'Nominal kas harus lebih dari Rp 0.',
            'kategori.required' => 'Kategori transaksi kas wajib diisi.',
        ]);

        BankSampahKas::create([
            'jenis_transaksi' => $validated['jenis_transaksi'],
            'kategori' => trim($validated['kategori']),
            'nominal' => $validated['nominal'],
            'tanggal_transaksi' => $validated['tanggal_transaksi'],
            'keterangan' => $validated['keterangan'] ?? null,
            'is_auto_split' => false,
            'user_id' => $request->user()?->id,
        ]);

        return redirect()->back()->with('success', 'Transaksi Kas Bank Sampah berhasil dicatat.');
    }

    public function destroyKas(Request $request, BankSampahKas $kas): RedirectResponse
    {
        $this->authorizeSameRt($request, $kas->rt_id);

        if ($kas->is_auto_split) {
            return redirect()->back()->with('error', 'Kas otomatis dari bagi hasil hanya dapat dibatalkan melalui riwayat Setoran Sampah.');
        }

        $kas->delete();

        return redirect()->back()->with('success', 'Transaksi Kas Bank Sampah berhasil dihapus.');
    }

    private function authorizeSameRt(Request $request, ?int $resourceRtId): void
    {
        $user = $request->user();
        if (! $user || (! $user->isSuperAdmin() && $resourceRtId !== null && (int) $user->rt_id !== (int) $resourceRtId)) {
            abort(403, 'Akses ditolak untuk unit RT yang berbeda.');
        }
    }
}
