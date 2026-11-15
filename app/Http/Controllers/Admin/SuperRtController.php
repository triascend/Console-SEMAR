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
                        ->orWhere('nomor_rt', 'like', "%{$search}%")
                        ->orWhere('nama_lingkungan', 'like', "%{$search}%")
                        ->orWhere('kelurahan', 'like', "%{$search}%")
                        ->orWhere('slug', 'like', "%{$search}%")
                        ->orWhereHas('users', function ($uq) use ($search) {
                            $uq->where('name', 'like', "%{$search}%")
                               ->orWhere('email', 'like', "%{$search}%");
                        });
                });
            })
            ->orderBy('nomor_rt');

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
                    'nomor_rt' => $rt->nomor_rt,
                    'nomor_rw' => $rt->nomor_rw,
                    'nama_lingkungan' => $rt->nama_lingkungan,
                    'kelurahan' => $rt->kelurahan,
                    'kecamatan' => $rt->kecamatan,
                    'kabupaten_kota' => $rt->kabupaten_kota,
                    'provinsi' => $rt->provinsi,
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
                'nomor_rt' => $data['nomor_rt'],
                'nomor_rw' => $data['nomor_rw'],
                'nama_lingkungan' => $data['nama_lingkungan'],
                'kelurahan' => $data['kelurahan'] ?? null,
                'kecamatan' => $data['kecamatan'] ?? null,
                'kabupaten_kota' => $data['kabupaten_kota'] ?? null,
                'provinsi' => $data['provinsi'] ?? null,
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
                'permissions' => ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'laporan', 'pengurus'],
                'email_verified_at' => now(),
            ]);
        });

        return redirect()->back()->with('success', "Unit {$data['nama_rt']} dan akun Ketua RT berhasil didaftarkan.");
    }

    public function update(UpdateRtRequest $request, Rt $rt): RedirectResponse
    {
        $data = $request->validated();
        $data['slug'] = strtolower($data['slug']);

        if ($request->hasFile('logo')) {
            // Delete old custom logo file if exists in storage
            if ($rt->logo && str_starts_with($rt->logo, '/storage/')) {
                $oldPath = str_replace('/storage/', '', $rt->logo);
                \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
            }
            $path = $request->file('logo')->store('rt-logos', 'public');
            $data['logo'] = '/storage/' . $path;
        } elseif ($request->boolean('remove_logo')) {
            if ($rt->logo && str_starts_with($rt->logo, '/storage/')) {
                $oldPath = str_replace('/storage/', '', $rt->logo);
                \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
            }
            $data['logo'] = null;
        }

        $rt->update($data);

        return redirect()->back()->with('success', "Data {$rt->nama_rt} berhasil diperbarui.");
    }

    public function updateModules(Request $request, Rt $rt): RedirectResponse
    {
        $request->validate([
            'modules' => ['required', 'array'],
        ]);

        $rt->update([
            'modules' => $request->input('modules'),
        ]);

        return redirect()->back()->with('success', "Konfigurasi modul untuk {$rt->nama_rt} berhasil diperbarui.");
    }

    public function toggleStatus(Rt $rt): RedirectResponse
    {
        $newStatus = ! $rt->status_aktif;
        $rt->update(['status_aktif' => $newStatus]);

        $statusText = $newStatus ? 'diaktifkan kembali' : 'dinonaktifkan sementara';

        return redirect()->back()->with('success', "Status {$rt->nama_rt} berhasil {$statusText}.");
    }
}
