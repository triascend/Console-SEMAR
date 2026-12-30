<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRtRequest;
use App\Http\Requests\UpdateRtRequest;
use App\Models\Rt;
use App\Models\User;
use App\Services\ModuleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SuperRtController extends Controller
{
    public function __construct(
        protected ModuleManager $moduleManager
    ) {}

    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));

        $query = Rt::query()
            ->with(['ketuaRt'])
            ->withCount(['penduduk', 'users'])
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('nama_rt', 'like', "%{$search}%")
                        ->orWhere('nama_rw', 'like', "%{$search}%")
                        ->orWhere('kelurahan', 'like', "%{$search}%")
                        ->orWhere('kecamatan', 'like', "%{$search}%")
                        ->orWhere('kota', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhereHas('users', function ($uq) use ($search) {
                            $uq->where('name', 'like', "%{$search}%")
                               ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('nama_rt');

        $availableModules = $this->moduleManager->getAll()->map(function ($mod) {
            return [
                'key' => $mod->key,
                'name' => $mod->name,
                'description' => $mod->description,
                'is_core' => (bool) $mod->is_core,
            ];
        });

        return Inertia::render('Admin/Super/Rts/Index', [
            'rts' => $query->get()->map(function ($rt) {
                return [
                    'id' => $rt->id,
                    'nama_rt' => $rt->nama_rt,
                    'singkatan' => $rt->singkatan,
                    'nama_rw' => $rt->nama_rw,
                    'nomor_rt' => $rt->nomor_rt,
                    'nomor_rw' => $rt->nomor_rw,
                    'nama_lingkungan' => $rt->nama_lingkungan,
                    'kelurahan' => $rt->kelurahan,
                    'kecamatan' => $rt->kecamatan,
                    'kota' => $rt->kota,
                    'kabupaten_kota' => $rt->kota,
                    'provinsi' => $rt->provinsi,
                    'kode_pos' => $rt->kode_pos,
                    'slug' => $rt->slug,
                    'logo' => $rt->logo,
                    'status_aktif' => (bool) $rt->status_aktif,
                    'keterangan' => $rt->keterangan,
                    'modules' => $rt->modules ?? [],
                    'penduduk_count' => $rt->penduduk_count ?? 0,
                    'users_count' => $rt->users_count ?? 0,
                    'ketua_rt' => $rt->ketuaRt ? [
                        'id' => $rt->ketuaRt->id,
                        'name' => $rt->ketuaRt->name,
                        'email' => $rt->ketuaRt->email,
                        'no_hp' => $rt->ketuaRt->no_hp,
                    ] : null,
                    'created_at' => $rt->created_at?->format('d M Y'),
                ];
            }),
            'filters' => [
                'search' => $search,
            ],
            'availableModules' => $availableModules,
        ]);
    }

    public function store(StoreRtRequest $request): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($data, $request) {
            // 1. Buat record RT
            $modules = $request->input('modules');
            if (empty($modules)) {
                $modules = [
                    'penduduk' => true,
                    'keuangan' => true,
                    'iuran' => true,
                    'pengaduan' => true,
                    'bank_sampah' => true,
                    'laporan' => true,
                    'pengurus' => true,
                ];
            }

            $logoUrl = null;
            if ($request->hasFile('logo')) {
                $path = $request->file('logo')->store('rt-logos', 'public');
                $logoUrl = '/storage/' . $path;
            }

            $rt = Rt::create([
                'nama_rt' => $data['nama_rt'],
                'singkatan' => $data['singkatan'] ?? null,
                'nama_rw' => $data['nama_rw'],
                'kelurahan' => !empty($data['kelurahan']) ? $data['kelurahan'] : 'Terban',
                'kecamatan' => !empty($data['kecamatan']) ? $data['kecamatan'] : 'Gondokusuman',
                'kota' => !empty($data['kota']) ? $data['kota'] : (!empty($data['kabupaten_kota']) ? $data['kabupaten_kota'] : 'Kota Yogyakarta'),
                'provinsi' => !empty($data['provinsi']) ? $data['provinsi'] : 'D.I. Yogyakarta',
                'kode_pos' => !empty($data['kode_pos']) ? $data['kode_pos'] : null,
                'nama_ketua_rt' => $data['ketua_name'],
                'no_hp_ketua_rt' => $data['ketua_no_hp'] ?? null,
                'slug' => strtolower($data['slug']),
                'logo' => $logoUrl,
                'status_aktif' => $request->boolean('status_aktif', true),
                'keterangan' => $data['keterangan'] ?? null,
                'modules' => $modules,
            ]);

            // 2. Buat akun login Ketua RT
            User::create([
                'name' => $data['ketua_name'],
                'email' => $data['ketua_email'],
                'no_hp' => $data['ketua_no_hp'] ?? null,
                'password' => Hash::make($data['ketua_password']),
                'role' => 'admin',
                'jabatan' => 'Ketua RT',
                'rt_id' => $rt->id,
                'rt' => $rt->nomor_rt,
                'permissions' => ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'bank_sampah', 'laporan', 'pengurus'],
                'email_verified_at' => now(),
            ]);
        });

        return redirect()->route('admin.super.rts.index')->with('success', "Unit {$data['nama_rt']} dan akun Ketua RT berhasil didaftarkan.");
    }

    public function update(UpdateRtRequest $request, Rt $rt): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = strtolower($data['slug']);

        if ($request->hasFile('logo')) {
            // Hapus custom logo lama jika ada di storage
            if ($rt->logo && str_starts_with($rt->logo, '/storage/')) {
                $oldPath = str_replace('/storage/', '', $rt->logo);
                Storage::disk('public')->delete($oldPath);
            }
            $path = $request->file('logo')->store('rt-logos', 'public');
            $data['logo'] = '/storage/' . $path;
        } elseif ($request->boolean('remove_logo') || $request->boolean('hapus_logo')) {
            if ($rt->logo && str_starts_with($rt->logo, '/storage/')) {
                $oldPath = str_replace('/storage/', '', $rt->logo);
                Storage::disk('public')->delete($oldPath);
            }
            $data['logo'] = null;
        }

        // Update akun pengurus / Ketua RT jika ada perubahan
        $ketuaName = $data['ketua_name'] ?? null;
        $ketuaEmail = $data['ketua_email'] ?? null;
        $ketuaNoHp = $data['ketua_no_hp'] ?? null;
        $ketuaPassword = $data['ketua_password'] ?? null;

        if ($ketuaName || $ketuaEmail || $ketuaNoHp || $ketuaPassword) {
            $ketua = $rt->ketuaRt ?? User::where('rt_id', $rt->id)->where('jabatan', 'Ketua RT')->first();

            if (! $ketua && $ketuaEmail) {
                User::create([
                    'name' => $ketuaName ?? ($data['nama_rt'] . ' Admin'),
                    'email' => $ketuaEmail,
                    'no_hp' => $ketuaNoHp,
                    'password' => Hash::make($ketuaPassword ?: 'password'),
                    'role' => 'admin',
                    'jabatan' => 'Ketua RT',
                    'rt_id' => $rt->id,
                    'rt' => $rt->nomor_rt,
                    'permissions' => ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'bank_sampah', 'laporan', 'pengurus'],
                    'email_verified_at' => now(),
                ]);
            } elseif ($ketua) {
                if (! empty($ketuaName)) {
                    $ketua->name = $ketuaName;
                }
                if (! empty($ketuaEmail)) {
                    $ketua->email = $ketuaEmail;
                }
                if ($request->has('ketua_no_hp')) {
                    $ketua->no_hp = $ketuaNoHp;
                }
                if (! empty($ketuaPassword)) {
                    $ketua->password = Hash::make($ketuaPassword);
                }
                $ketua->save();
            }

            if (! empty($ketuaName)) {
                $data['nama_ketua_rt'] = $ketuaName;
            }
            if ($request->has('ketua_no_hp')) {
                $data['no_hp_ketua_rt'] = $ketuaNoHp;
            }
        }

        if (isset($data['kabupaten_kota']) && !isset($data['kota'])) {
            $data['kota'] = $data['kabupaten_kota'];
        }

        unset(
            $data['kabupaten_kota'],
            $data['nomor_rt'],
            $data['nomor_rw'],
            $data['nama_lingkungan'],
            $data['ketua_name'],
            $data['ketua_email'],
            $data['ketua_no_hp'],
            $data['ketua_password'],
            $data['remove_logo'],
            $data['hapus_logo']
        );

        $rt->update($data);

        return redirect()->route('admin.super.rts.index')->with('success', "Data {$rt->nama_rt} dan kredensial pengurus berhasil diperbarui.");
    }

    public function updateModules(Request $request, Rt $rt): RedirectResponse
    {
        $request->validate([
            'modules' => ['required', 'array'],
        ]);

        $rt->update([
            'modules' => $request->input('modules'),
        ]);

        $this->moduleManager->clearCache($rt->id);

        return redirect()->route('admin.super.rts.index')->with('success', "Konfigurasi modul untuk {$rt->nama_rt} berhasil diperbarui.");
    }

    public function toggleStatus(Rt $rt): RedirectResponse
    {
        $newStatus = ! $rt->status_aktif;
        $rt->update(['status_aktif' => $newStatus]);

        $statusText = $newStatus ? 'diaktifkan kembali' : 'dinonaktifkan sementara';

        return redirect()->route('admin.super.rts.index')->with('success', "Status {$rt->nama_rt} berhasil {$statusText}.");
    }
}
