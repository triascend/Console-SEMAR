<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePendudukRequest;
use App\Http\Requests\UpdatePendudukRequest;
use App\Models\AuditLog;
use App\Models\PendaftaranPendatang;
use App\Models\Penduduk;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class PendudukController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $isKetua = $user && ($user->isSuperAdmin() || $user->isKetuaRT());

        $search = trim((string) $request->input('search', ''));
        $status = $request->input('status');

        if ($status === 'Lokal') {
            $status = 'Tetap';
        }

        Penduduk::syncMissingHashes();

        $searchLower = mb_strtolower($search);
        $needle = "%{$searchLower}%";
        $searchHash = $search !== '' ? \App\Support\SemarCrypto::hashIndex($search) : null;
        $matchedEncryptedIds = [];

        if (mb_strlen($search) >= 2) {
            $matchedEncryptedIds = Penduduk::query()
                ->select(['id', 'nik', 'no_kk', 'no_hp', 'kontak_darurat_hp', 'alamat_ktp'])
                ->get()
                ->filter(function (Penduduk $p) use ($search) {
                    return stripos((string) $p->nik, $search) !== false
                        || stripos((string) $p->no_kk, $search) !== false
                        || stripos((string) $p->no_hp, $search) !== false
                        || stripos((string) $p->kontak_darurat_hp, $search) !== false
                        || stripos((string) $p->alamat_ktp, $search) !== false;
                })
                ->pluck('id')
                ->all();
        }

        $query = Penduduk::query()
            ->when($search !== '', function ($q) use ($needle, $searchHash, $matchedEncryptedIds) {
                $q->where(function ($sub) use ($needle, $searchHash, $matchedEncryptedIds) {
                    $sub->whereRaw('LOWER(nama_lengkap) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(COALESCE(alamat_domisili, \'\')) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(COALESCE(alamat_ktp, \'\')) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(COALESCE(alamat_rumah, \'\')) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(COALESCE(nama_pemilik_hunian, \'\')) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(COALESCE(kontak_darurat_nama, \'\')) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(COALESCE(kontak_darurat_hp, \'\')) LIKE ?', [$needle])
                        ->orWhereRaw('LOWER(COALESCE(no_hp, \'\')) LIKE ?', [$needle]);

                    if ($searchHash) {
                        $sub->orWhere('nik_hash', $searchHash)
                            ->orWhere('no_kk_hash', $searchHash);
                    }

                    if (! empty($matchedEncryptedIds)) {
                        $sub->orWhereIn('id', $matchedEncryptedIds);
                    }
                });
            })
            ->when($status, function ($q) use ($status) {
                if ($status === 'Menunggu Validasi') {
                    $q->whereIn('status_aktif', ['Menunggu Validasi', 'Menunggu Verifikasi']);
                } elseif ($status === 'Pindah Keluar') {
                    $q->where('status_aktif', 'Pindah Keluar');
                } elseif ($status === 'Meninggal Dunia') {
                    $q->where('status_aktif', 'Meninggal Dunia');
                } elseif ($status === 'Arsip') {
                    $q->whereIn('status_aktif', ['Pindah Keluar', 'Meninggal Dunia']);
                } elseif ($status === 'Semua') {
                    // Tampilkan semua data tanpa memfilter status aktif
                } elseif ($status === 'Tetap') {
                    $q->where(function ($sub) {
                        $sub->whereIn('status_warga', ['Tetap', 'Lokal'])
                            ->orWhere('status_warga', 'like', 'Tetap%');
                    })->where(function ($sub) {
                        $sub->whereNull('status_aktif')
                            ->orWhere('status_aktif', 'Aktif');
                    });
                } elseif ($status === 'Pendatang') {
                    $q->where(function ($sub) {
                        $sub->where('status_warga', 'like', 'Pendatang%')
                            ->orWhere('status_warga', 'Pendatang');
                    })->where(function ($sub) {
                        $sub->whereNull('status_aktif')
                            ->orWhere('status_aktif', 'Aktif');
                    });
                } elseif ($status === 'KK') {
                    $q->where('hubungan_keluarga', 'Kepala Keluarga')
                        ->where(function ($sub) {
                            $sub->whereNull('status_aktif')
                                ->orWhere('status_aktif', 'Aktif');
                        });
                } elseif ($status === 'KK Tetap') {
                    $q->where('hubungan_keluarga', 'Kepala Keluarga')
                        ->where(function ($sub) {
                            $sub->whereIn('status_warga', ['Tetap', 'Lokal'])
                                ->orWhere('status_warga', 'like', 'Tetap%');
                        })->where(function ($sub) {
                            $sub->whereNull('status_aktif')
                                ->orWhere('status_aktif', 'Aktif');
                        });
                } elseif ($status === 'KK Pendatang') {
                    $q->where('hubungan_keluarga', 'Kepala Keluarga')
                        ->where(function ($sub) {
                            $sub->where('status_warga', 'like', 'Pendatang%')
                                ->orWhere('status_warga', 'Pendatang');
                        })->where(function ($sub) {
                            $sub->whereNull('status_aktif')
                                ->orWhere('status_aktif', 'Aktif');
                        });
                } else {
                    $q->where('status_warga', $status)
                        ->where(function ($sub) {
                            $sub->whereNull('status_aktif')
                                ->orWhere('status_aktif', 'Aktif');
                        });
                }
            }, function ($q) {
                // Default tanpa filter: tampilkan warga aktif dan yang perlu validasi
                $q->where(function ($sub) {
                    $sub->whereNull('status_aktif')
                        ->orWhereIn('status_aktif', ['Aktif', 'Menunggu Validasi', 'Menunggu Verifikasi']);
                });
            })
            ->orderByRaw("CASE WHEN status_aktif IN ('Menunggu Validasi', 'Menunggu Verifikasi') THEN 0 ELSE 1 END")
            ->orderBy('nama_lengkap');

        // Perhitungan Kepala Keluarga dipisah antara Warga Tetap & Warga Pendatang (aktif & berstatus Kepala Keluarga) dalam 1 query
        $statsRow = Penduduk::selectRaw("
            COUNT(CASE WHEN status_aktif IS NULL OR status_aktif = 'Aktif' THEN 1 END) as total_penduduk,
            COUNT(CASE WHEN (status_aktif IS NULL OR status_aktif = 'Aktif') AND (status_warga IN ('Tetap', 'Lokal') OR status_warga LIKE 'Tetap%') THEN 1 END) as total_tetap,
            COUNT(CASE WHEN (status_aktif IS NULL OR status_aktif = 'Aktif') AND (status_warga LIKE 'Pendatang%' OR status_warga = 'Pendatang') THEN 1 END) as total_pendatang,
            COUNT(CASE WHEN status_aktif IN ('Menunggu Validasi', 'Menunggu Verifikasi') THEN 1 END) as total_menunggu_validasi,
            COUNT(CASE WHEN status_aktif = 'Pindah Keluar' THEN 1 END) as total_pindah,
            COUNT(CASE WHEN status_aktif = 'Meninggal Dunia' THEN 1 END) as total_meninggal,
            COUNT(DISTINCT CASE WHEN (status_aktif IS NULL OR status_aktif = 'Aktif') AND (status_warga IN ('Tetap', 'Lokal') OR status_warga LIKE 'Tetap%') AND hubungan_keluarga = 'Kepala Keluarga' AND no_kk IS NOT NULL AND TRIM(no_kk) != '' THEN COALESCE(no_kk_hash, no_kk) END) as kk_tetap_with_no,
            COUNT(CASE WHEN (status_aktif IS NULL OR status_aktif = 'Aktif') AND (status_warga IN ('Tetap', 'Lokal') OR status_warga LIKE 'Tetap%') AND hubungan_keluarga = 'Kepala Keluarga' AND (no_kk IS NULL OR TRIM(no_kk) = '') THEN 1 END) as kk_tetap_without_no,
            COUNT(DISTINCT CASE WHEN (status_aktif IS NULL OR status_aktif = 'Aktif') AND (status_warga LIKE 'Pendatang%' OR status_warga = 'Pendatang') AND hubungan_keluarga = 'Kepala Keluarga' AND no_kk IS NOT NULL AND TRIM(no_kk) != '' THEN COALESCE(no_kk_hash, no_kk) END) as kk_pendatang_with_no,
            COUNT(CASE WHEN (status_aktif IS NULL OR status_aktif = 'Aktif') AND (status_warga LIKE 'Pendatang%' OR status_warga = 'Pendatang') AND hubungan_keluarga = 'Kepala Keluarga' AND (no_kk IS NULL OR TRIM(no_kk) = '') THEN 1 END) as kk_pendatang_without_no
        ")->first();

        $totalKkTetap = (int) ($statsRow->kk_tetap_with_no ?? 0) + (int) ($statsRow->kk_tetap_without_no ?? 0);
        $totalKkPendatang = (int) ($statsRow->kk_pendatang_with_no ?? 0) + (int) ($statsRow->kk_pendatang_without_no ?? 0);
        $totalKk = $totalKkTetap + $totalKkPendatang;

        return Inertia::render('Admin/Penduduk/Index', [
            'penduduk' => $query->paginate(15)->withQueryString(),
            'filters' => [
                'search' => $search,
                'status' => $status,
            ],
            'stats' => [
                'total_penduduk' => (int) ($statsRow->total_penduduk ?? 0),
                'total_tetap' => (int) ($statsRow->total_tetap ?? 0),
                'total_pendatang' => (int) ($statsRow->total_pendatang ?? 0),
                'total_kk' => $totalKk,
                'total_kk_tetap' => $totalKkTetap,
                'total_kk_pendatang' => $totalKkPendatang,
                'total_menunggu_validasi' => (int) ($statsRow->total_menunggu_validasi ?? 0),
                'total_pindah' => (int) ($statsRow->total_pindah ?? 0),
                'total_meninggal' => (int) ($statsRow->total_meninggal ?? 0),
            ],
            'is_ketua_rt' => $isKetua,
        ]);
    }

    public function store(StorePendudukRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $isKetua = $user && ($user->isSuperAdmin() || $user->isKetuaRT());

        // Validasi status warga: Jika diinput Ketua RT -> langsung Aktif, jika Staf/Pengurus -> Menunggu Validasi
        if ($isKetua) {
            $data['status_aktif'] = $data['status_aktif'] ?? 'Aktif';
        } else {
            $data['status_aktif'] = 'Menunggu Validasi';
        }

        if ($request->hasFile('foto_ktp')) {
            $path = $request->file('foto_ktp')->store('documents/ktp', 'local');
            $data['foto_ktp'] = $path;
        }

        if ($request->hasFile('foto_kk')) {
            $path = $request->file('foto_kk')->store('documents/kk', 'local');
            $data['foto_kk'] = $path;
        }

        $penduduk = Penduduk::create($data);

        AuditLog::record('CREATE_PENDUDUK', $penduduk, "Menambahkan data sensus warga: {$penduduk->nama_lengkap}", $request);

        $msg = $data['status_aktif'] === 'Menunggu Validasi'
            ? 'Data pendaftaran warga baru berhasil diajukan dan sedang menunggu validasi oleh Ketua RT.'
            : 'Data sensus warga berhasil disimpan dan aktif.';

        return redirect()->back()->with('success', $msg);
    }

    public function update(UpdatePendudukRequest $request, Penduduk $penduduk): RedirectResponse
    {
        $data = $request->validated();

        if ($request->hasFile('foto_ktp')) {
            if ($penduduk->foto_ktp) {
                if (Storage::disk('local')->exists($penduduk->foto_ktp)) {
                    Storage::disk('local')->delete($penduduk->foto_ktp);
                } elseif (Storage::disk('public')->exists($penduduk->foto_ktp)) {
                    Storage::disk('public')->delete($penduduk->foto_ktp);
                }
            }

            $path = $request->file('foto_ktp')->store('documents/ktp', 'local');
            $data['foto_ktp'] = $path;
        }

        if ($request->hasFile('foto_kk')) {
            if ($penduduk->foto_kk) {
                if (Storage::disk('local')->exists($penduduk->foto_kk)) {
                    Storage::disk('local')->delete($penduduk->foto_kk);
                } elseif (Storage::disk('public')->exists($penduduk->foto_kk)) {
                    Storage::disk('public')->delete($penduduk->foto_kk);
                }
            }

            $path = $request->file('foto_kk')->store('documents/kk', 'local');
            $data['foto_kk'] = $path;
        }

        $penduduk->update($data);

        AuditLog::record('UPDATE_PENDUDUK', $penduduk, "Memperbarui data sensus warga: {$penduduk->nama_lengkap}", $request);

        return redirect()->back()->with('success', 'Data sensus warga berhasil diperbarui.');
    }

    public function destroy(Penduduk $penduduk): RedirectResponse
    {
        if ($penduduk->foto_ktp) {
            if (Storage::disk('local')->exists($penduduk->foto_ktp)) {
                Storage::disk('local')->delete($penduduk->foto_ktp);
            } elseif (Storage::disk('public')->exists($penduduk->foto_ktp)) {
                Storage::disk('public')->delete($penduduk->foto_ktp);
            }
        }

        if ($penduduk->foto_kk) {
            if (Storage::disk('local')->exists($penduduk->foto_kk)) {
                Storage::disk('local')->delete($penduduk->foto_kk);
            } elseif (Storage::disk('public')->exists($penduduk->foto_kk)) {
                Storage::disk('public')->delete($penduduk->foto_kk);
            }
        }

        AuditLog::record('DELETE_PENDUDUK', $penduduk, "Menghapus data sensus warga: {$penduduk->nama_lengkap}", request());

        $penduduk->delete();

        return redirect()->back()->with('success', 'Data warga berhasil dihapus.');
    }

    /**
     * Sajikan berkas identitas kependudukan (KTP / KK) secara aman melalui authenticated stream.
     * Mencegah akses publik liar dan membatasi akses sesuai hak wilayah RT.
     */
    public function dokumen(Request $request, Penduduk $penduduk, string $type)
    {
        $user = $request->user();

        // 1. Otorisasi: Hanya Super Admin dan Pengurus dari RT yang bersangkutan
        if (! $user) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        if (! $user->isSuperAdmin() && $user->rt_id !== $penduduk->rt_id) {
            abort(403, 'Anda tidak berwenang mengakses dokumen warga di luar unit RT Anda.');
        }

        if (! in_array($type, ['ktp', 'kk'])) {
            abort(404, 'Jenis dokumen tidak valid.');
        }

        $relativePath = $type === 'ktp' ? $penduduk->foto_ktp : $penduduk->foto_kk;

        if (! $relativePath) {
            abort(404, 'Dokumen belum diunggah.');
        }

        // 2. Periksa keberadaan berkas (prioritas disk private 'local', fallback disk 'public')
        $filePath = null;
        if (Storage::disk('local')->exists($relativePath)) {
            $filePath = Storage::disk('local')->path($relativePath);
        } elseif (Storage::disk('local')->exists('documents/' . $relativePath)) {
            $filePath = Storage::disk('local')->path('documents/' . $relativePath);
        } elseif (Storage::disk('public')->exists($relativePath)) {
            $filePath = Storage::disk('public')->path($relativePath);
        }

        if (! $filePath || ! file_exists($filePath)) {
            abort(404, 'Berkas fisik dokumen tidak ditemukan.');
        }

        // 3. Catat audit log akses berkas rahasia
        AuditLog::record(
            $type === 'ktp' ? 'VIEW_KTP' : 'VIEW_KK',
            $penduduk,
            ($user->name ?? 'Pengurus') . " mengakses dokumen {$type} warga: {$penduduk->nama_lengkap}",
            $request
        );

        // 4. Sajikan berkas dengan header keamanan ketat
        $mimeType = mime_content_type($filePath) ?: 'image/jpeg';

        return response()->file($filePath, [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function validasi(Request $request, Penduduk $penduduk): RedirectResponse
    {
        $user = $request->user();
        if (! $user || (! $user->isSuperAdmin() && ! $user->isKetuaRT())) {
            abort(403, 'Hanya Ketua RT atau Super Admin yang berwenang memvalidasi pendaftaran warga.');
        }

        $request->validate([
            'action' => ['required', 'string', 'in:setujui,tolak'],
            'catatan' => ['nullable', 'string', 'max:500'],
        ]);

        $action = $request->input('action');

        AuditLog::record(
            'VALIDASI_PENDUDUK',
            $penduduk,
            "Memvalidasi status pendaftaran warga ({$action}): {$penduduk->nama_lengkap}",
            $request
        );

        if ($request->input('action') === 'setujui') {
            $penduduk->update([
                'status_aktif' => 'Aktif',
                'catatan' => $request->input('catatan') ?: $penduduk->catatan,
            ]);

            return redirect()->back()->with('success', "Data warga {$penduduk->nama_lengkap} berhasil divalidasi dan resmi aktif.");
        }

        $penduduk->update([
            'status_aktif' => 'Ditolak',
            'catatan' => $request->input('catatan') ?: 'Pendaftaran ditolak oleh Ketua RT.',
        ]);

        return redirect()->back()->with('success', "Pendaftaran warga {$penduduk->nama_lengkap} telah ditolak.");
    }

    /**
     * Perbarui status mutasi kependudukan (Aktif, Pindah Keluar, Meninggal Dunia).
     * Warga yang pindah atau meninggal otomatis diarsipkan dan tagihan iuran belum lunas dihapus.
     */
    public function mutasi(Request $request, Penduduk $penduduk): RedirectResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        if (! $user->isSuperAdmin() && $user->rt_id !== $penduduk->rt_id) {
            abort(403, 'Anda tidak berwenang mengelola data warga di luar unit RT Anda.');
        }

        $validated = $request->validate([
            'status_aktif' => ['required', 'string', 'in:Aktif,Pindah Keluar,Meninggal Dunia'],
            'tanggal_pindah' => ['nullable', 'date'],
            'alamat_pindah' => ['nullable', 'string', 'max:255'],
            'tanggal_kematian' => ['nullable', 'date'],
            'catatan_mutasi' => ['nullable', 'string', 'max:500'],
        ]);

        $newStatus = $validated['status_aktif'];

        if ($newStatus === 'Pindah Keluar') {
            $request->validate([
                'tanggal_pindah' => ['required', 'date'],
                'alamat_pindah' => ['required', 'string', 'max:255'],
            ]);

            // Hentikan/hapus tagihan iuran yang belum lunas
            \App\Models\IuranWarga::where('penduduk_id', $penduduk->id)
                ->where('status', '!=', 'Lunas')
                ->delete();

            $penduduk->update([
                'status_aktif' => 'Pindah Keluar',
                'tanggal_pindah' => $validated['tanggal_pindah'],
                'alamat_pindah' => $validated['alamat_pindah'],
                'catatan_mutasi' => $validated['catatan_mutasi'] ?? $penduduk->catatan_mutasi,
                'tanggal_kematian' => null,
            ]);

            $msg = "Warga {$penduduk->nama_lengkap} berhasil dimutasi ke status Pindah Keluar. Tagihan iuran berjalan telah dihentikan.";
        } elseif ($newStatus === 'Meninggal Dunia') {
            $request->validate([
                'tanggal_kematian' => ['required', 'date'],
            ]);

            // Hentikan/hapus tagihan iuran yang belum lunas
            \App\Models\IuranWarga::where('penduduk_id', $penduduk->id)
                ->where('status', '!=', 'Lunas')
                ->delete();

            $penduduk->update([
                'status_aktif' => 'Meninggal Dunia',
                'tanggal_kematian' => $validated['tanggal_kematian'],
                'catatan_mutasi' => $validated['catatan_mutasi'] ?? $penduduk->catatan_mutasi,
                'tanggal_pindah' => null,
                'alamat_pindah' => null,
            ]);

            $msg = "Data warga {$penduduk->nama_lengkap} berhasil dicatat sebagai Meninggal Dunia. Tagihan iuran berjalan telah dihentikan.";
        } else {
            // Aktifkan kembali
            $penduduk->update([
                'status_aktif' => 'Aktif',
                'tanggal_pindah' => null,
                'alamat_pindah' => null,
                'tanggal_kematian' => null,
                'catatan_mutasi' => $validated['catatan_mutasi'] ?? null,
            ]);

            $msg = "Status warga {$penduduk->nama_lengkap} telah diaktifkan kembali.";
        }

        AuditLog::record(
            'MUTASI_PENDUDUK',
            $penduduk,
            "Mengubah status mutasi kependudukan ({$newStatus}): {$penduduk->nama_lengkap}",
            $request
        );

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Catat audit log ketika pengurus membuka sensor (unmask) NIK atau Nomor KK.
     */
    public function logUnmask(Request $request, Penduduk $penduduk): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            abort(401);
        }

        if (! $user->isSuperAdmin() && $user->rt_id !== $penduduk->rt_id) {
            abort(403, 'Akses data di luar unit RT tidak diizinkan.');
        }

        $type = strtolower((string) $request->input('type', 'nik'));
        $action = $type === 'kk' ? 'UNMASK_KK' : 'UNMASK_NIK';
        $desc = ($user->name ?? 'Pengurus') . " membuka sensor {$type} warga: {$penduduk->nama_lengkap}";

        AuditLog::record($action, $penduduk, $desc, $request);

        return response()->json(['status' => 'logged']);
    }

    /**
     * Sajikan berkas identitas pendaftaran pendatang secara terotentikasi.
     */
    public function dokumenPendatang(Request $request, PendaftaranPendatang $pendatang)
    {
        $user = $request->user();
        if (! $user) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        if (! $user->isSuperAdmin() && $user->rt_id !== $pendatang->rt_id) {
            abort(403, 'Anda tidak berwenang mengakses dokumen pendatang di luar unit RT Anda.');
        }

        $relativePath = $pendatang->foto_identitas_path;
        if (! $relativePath) {
            abort(404, 'Dokumen belum diunggah.');
        }

        $filePath = null;
        if (Storage::disk('local')->exists($relativePath)) {
            $filePath = Storage::disk('local')->path($relativePath);
        } elseif (Storage::disk('public')->exists($relativePath)) {
            $filePath = Storage::disk('public')->path($relativePath);
        }

        if (! $filePath || ! file_exists($filePath)) {
            abort(404, 'Berkas fisik dokumen tidak ditemukan.');
        }

        AuditLog::record(
            'VIEW_DOKUMEN_PENDATANG',
            $pendatang,
            ($user->name ?? 'Pengurus') . " mengakses foto identitas pendatang: {$pendatang->nama_lengkap}",
            $request
        );

        return response()->file($filePath, [
            'Content-Type' => mime_content_type($filePath) ?: 'image/jpeg',
            'Cache-Control' => 'private, no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
