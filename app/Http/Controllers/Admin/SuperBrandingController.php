<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class SuperBrandingController extends Controller
{
    /**
     * Tampilkan halaman kelola branding & logo aplikasi SEMAR.
     */
    public function index(): Response
    {
        return Inertia::render('Admin/Super/Branding/Index', [
            'branding' => [
                'name' => AppSetting::get('app_name', 'SEMAR'),
                'tagline' => AppSetting::get('app_tagline', 'by Triascend'),
                'tagline_bottom' => AppSetting::get('app_tagline_bottom', 'SISTEM INFORMASI WARGA'),
                'logo' => AppSetting::getLogoUrl(),
            ],
        ]);
    }

    /**
     * Simpan pembaruan logo dan teks branding aplikasi.
     */
    public function update(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'tagline' => ['nullable', 'string', 'max:100'],
            'tagline_bottom' => ['nullable', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,svg', 'max:2048'],
            'remove_logo' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama aplikasi wajib diisi.',
            'logo.image' => 'Berkas logo harus berupa gambar.',
            'logo.max' => 'Ukuran berkas logo maksimal 2MB.',
        ]);

        // 1. Update Teks Branding
        AppSetting::set('app_name', $request->input('name', 'SEMAR'), 'branding');
        AppSetting::set('app_tagline', $request->input('tagline', 'by Triascend'), 'branding');
        AppSetting::set('app_tagline_bottom', $request->input('tagline_bottom', 'SISTEM INFORMASI WARGA'), 'branding');

        // 2. Hapus Logo Lama jika diminta
        if ($request->boolean('remove_logo')) {
            $oldPath = AppSetting::get('app_logo');
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }
            AppSetting::set('app_logo', null, 'branding');
        }

        // 3. Upload Logo Baru
        if ($request->hasFile('logo')) {
            $oldPath = AppSetting::get('app_logo');
            if ($oldPath && Storage::disk('public')->exists($oldPath)) {
                Storage::disk('public')->delete($oldPath);
            }

            $path = $request->file('logo')->store('branding', 'public');
            AppSetting::set('app_logo', $path, 'branding');
        }

        Cache::forget('app_branding_settings');
        Cache::forget('app_setting_app_logo');
        Cache::forget('app_setting_app_name');
        Cache::forget('app_setting_app_tagline');
        Cache::forget('app_setting_app_tagline_bottom');

        return back()->with('success', 'Identitas branding dan logo aplikasi SEMAR berhasil diperbarui!');
    }
}
