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

        $query = User::query()
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('jabatan', 'like', "%{$search}%")
                        ->orWhere('no_hp', 'like', "%{$search}%");
                });
            })
            ->orderBy('name');

        return Inertia::render('Admin/Pengurus/Index', [
            'pengurus' => $query->get()->map(function ($u) {
                return [
                    'id' => $u->id,
                    'name' => $u->name,
                    'jabatan' => $u->jabatan,
                    'role' => $u->role ?? 'admin',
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
            'currentUserId' => $request->user()?->id,
            'isSuperAdmin' => (bool) $request->user()?->isSuperAdmin(),
            'availablePermissions' => User::AVAILABLE_PERMISSIONS,
        ]);
    }

    public function store(StorePengurusRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);

        // Only super admin can create another super admin
        if (! $request->user()?->isSuperAdmin()) {
            $data['role'] = 'admin';
        } else {
            $data['role'] = $data['role'] ?? 'admin';
        }

        if (empty($data['permissions'])) {
            $data['permissions'] = ['penduduk', 'iuran', 'keuangan', 'pengaduan', 'laporan'];
        }

        User::create($data);

        return redirect()->back()->with('success', 'Akun pengurus baru berhasil ditambahkan.');
    }

    public function update(UpdatePengurusRequest $request, User $pengurus): RedirectResponse
    {
        // Prevent non-superadmin from modifying a super admin account
        if ($pengurus->isSuperAdmin() && ! $request->user()?->isSuperAdmin()) {
            return redirect()->back()->with('error', 'Hanya Super Admin yang dapat mengubah akun Super Admin.');
        }

        $data = $request->validated();

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        // Only super admin can change role
        if (! $request->user()?->isSuperAdmin()) {
            unset($data['role']);
        }

        $pengurus->update($data);

        return redirect()->back()->with('success', 'Data akun pengurus berhasil diperbarui.');
    }

    public function destroy(Request $request, User $pengurus): RedirectResponse
    {
        if ($request->user()->id === $pengurus->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri demi keamanan sistem.');
        }

        if ($pengurus->isSuperAdmin() && ! $request->user()?->isSuperAdmin()) {
            return redirect()->back()->with('error', 'Akun Super Admin tidak dapat dihapus oleh Admin RT.');
        }

        $pengurus->delete();

        return redirect()->back()->with('success', 'Akun pengurus berhasil dihapus.');
    }
}
