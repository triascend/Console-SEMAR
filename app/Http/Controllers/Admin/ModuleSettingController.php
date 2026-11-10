<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ModuleManager;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ModuleSettingController extends Controller
{
    public function __construct(
        protected ModuleManager $moduleManager
    ) {}

    public function index(): Response
    {
        return Inertia::render('Admin/Pengaturan/Modul', [
            'modules' => $this->moduleManager->getAll(),
        ]);
    }

    public function toggle(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'key' => ['required', 'string'],
            'is_active' => ['required', 'boolean'],
        ]);

        $success = $this->moduleManager->toggle($validated['key'], (bool) $validated['is_active']);

        if (! $success) {
            return redirect()->back()->with('error', 'Modul dasar (Core) tidak dapat dinonaktifkan.');
        }

        $action = $validated['is_active'] ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->back()->with('success', "Modul '{$validated['key']}' berhasil {$action}.");
    }
}
