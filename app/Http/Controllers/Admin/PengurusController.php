<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StorePengurusRequest;
use App\Http\Requests\UpdatePengurusRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class PengurusController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->input('search', ''));
        $user = $request->user();

        $query = User::query()
            // 1. Super Admin is NEVER displayed in the Pengurus RT menu
            ->where(function ($q) {
                $q->whereNull('role')->orWhere('role', '!=', 'super_admin');
            })
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('jabatan', 'like', "%{$search}%")
                        ->orWhere('no_hp', 'like', "%{$search}%");
                });
            });

        // 2. Only show members of this RT (created by this RT's admin/Ketua RT or the Ketua RT themselves)
        if (! $user?->isSuperAdmin()) {
            $rtAdminId = $user ? $user->getRtAdminId() : 0;
            $rtId = $user?->rt_id;

            $query->where(function ($q) use ($rtAdminId, $rtId) {
                if ($rtId) {
                    $q->where('rt_id', $rtId)
                      ->orWhere('id', $rtAdminId)
                      ->orWhere('created_by', $rtAdminId);
                } else {
                    $q->where('id', $rtAdminId)
                      ->orWhere('created_by', $rtAdminId);
                }
            });
        }

        $query->orderBy('name');

        return Inertia::render('Admin/Pengurus/Index', [
            'pengurus' => $query->get()->map(function ($u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'jabatan' => $u->jabatan,
                    'role' => $u->role ?? 'admin',
                    'rt_id' => $u->rt_id,
                    'rt' => $u->rt ?? '14',
                    'created_by' => $u->created_by,
                    'permissions' => $u->getAllowedMenus(),
                    'email' => $u->email,
                    'no_hp' => $u->no_hp,
                    'is_super_admin' => $u->isSuperAdmin(),
                    'is_ketua_rt' => $u->isKetuaRT(),
                    'created_at' => $u->created_at?->format('d M Y'),
                ];
            }),
            'filters' => [
                'search' => $search,
            ],
            'currentUserId' => $user?->id,
            'currentRt' => $user?->rt ?? '14',
            'isSuperAdmin' => (bool) $user?->isSuperAdmin(),
            'availablePermissions' => User::AVAILABLE_PERMISSIONS,
        ]);
    }

    public function store(StorePengurusRequest $request): RedirectResponse
    {
        $creator = $request->user();
        $rtAdminId = $creator ? $creator->getRtAdminId() : null;

        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);
        $data['role'] = 'admin';
        $data['rt_id'] = $creator?->rt_id;
        $data['created_by'] = $rtAdminId;
        $data['rt'] = $creator?->rt ?? '14';

        if (empty($data['permissions'])) {
            $data['permissions'] = ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'bank_sampah', 'laporan'];
        }

        User::create($data);

        return redirect()->back()->with('success', 'Akun pengurus baru berhasil ditambahkan.');
    }

    public function update(UpdatePengurusRequest $request, User $pengurus): RedirectResponse
    {
        $user = $request->user();

        // Prevent non-superadmin from modifying a super admin account
        if ($pengurus->isSuperAdmin() && ! $user?->isSuperAdmin()) {
            return redirect()->back()->with('error', 'Hanya Super Admin yang dapat mengubah akun Super Admin.');
        }

        // Only allow updating members of own RT
        if (! $user?->isSuperAdmin()) {
            $rtAdminId = $user->getRtAdminId();
            $sameRt = ($user->rt_id && $pengurus->rt_id === $user->rt_id);
            $isCreatedByOrSelf = ($pengurus->id === $rtAdminId || $pengurus->created_by === $rtAdminId || $pengurus->id === $user->id);

            if (! $sameRt && ! $isCreatedByOrSelf) {
                abort(403, 'Anda tidak memiliki hak untuk mengubah akun pengurus di luar RT Anda.');
            }
        }

        $data = $request->validated();

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        // Do not allow changing role to super_admin through pengurus RT update
        if (! $user?->isSuperAdmin()) {
            unset($data['role']);
        }

        $pengurus->update($data);

        return redirect()->back()->with('success', 'Data akun pengurus berhasil diperbarui.');
    }

    public function destroy(Request $request, User $pengurus): RedirectResponse
    {
        $user = $request->user();

        if ($user->id === $pengurus->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri demi keamanan sistem.');
        }

        if ($pengurus->isSuperAdmin() && ! $user?->isSuperAdmin()) {
            return redirect()->back()->with('error', 'Akun Super Admin tidak dapat dihapus oleh Admin RT.');
        }

        if ($pengurus->isKetuaRT() && ! $user?->isSuperAdmin() && ! $user?->isKetuaRT()) {
            return redirect()->back()->with('error', 'Hanya Ketua RT atau Super Admin yang dapat menghapus akun Ketua RT.');
        }

        // Only allow deleting staff members of own RT
        if (! $user?->isSuperAdmin()) {
            $rtAdminId = $user->getRtAdminId();
            $sameRt = ($user->rt_id && $pengurus->rt_id === $user->rt_id);
            $isCreatedBy = ($pengurus->created_by === $rtAdminId);

            if (! $sameRt && ! $isCreatedBy) {
                abort(403, 'Anda tidak memiliki hak untuk menghapus akun pengurus di luar RT Anda.');
            }
        }

        $pengurus->delete();

        return redirect()->back()->with('success', 'Akun pengurus berhasil dihapus.');
    }
}
