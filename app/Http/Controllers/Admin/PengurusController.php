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
            'pengurus' => $query->get(),
            'filters' => [
                'search' => $search,
            ],
            'currentUserId' => $request->user()?->id,
        ]);
    }

    public function store(StorePengurusRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['password'] = Hash::make($data['password']);

        User::create($data);

        return redirect()->back()->with('success', 'Akun pengurus baru berhasil ditambahkan.');
    }

    public function update(UpdatePengurusRequest $request, User $pengurus): RedirectResponse
    {
        $data = $request->validated();

        if (!empty($data['password'])) {
            $data['password'] = Hash::make($data['password']);
        } else {
            unset($data['password']);
        }

        $pengurus->update($data);

        return redirect()->back()->with('success', 'Data akun pengurus berhasil diperbarui.');
    }

    public function destroy(Request $request, User $pengurus): RedirectResponse
    {
        if ($request->user()->id === $pengurus->id) {
            return redirect()->back()->with('error', 'Anda tidak dapat menghapus akun Anda sendiri demi keamanan sistem.');
        }

        $pengurus->delete();

        return redirect()->back()->with('success', 'Akun pengurus berhasil dihapus.');
    }
}
