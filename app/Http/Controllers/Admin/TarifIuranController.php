<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreTarifIuranRequest;
use App\Models\TarifIuran;
use Illuminate\Http\RedirectResponse;

class TarifIuranController extends Controller
{
    public function store(StoreTarifIuranRequest $request): RedirectResponse
    {
        TarifIuran::create($request->validated());

        return redirect()->back()->with('success', 'Kategori tarif iuran berhasil ditambahkan.');
    }

    public function update(StoreTarifIuranRequest $request, TarifIuran $tarif): RedirectResponse
    {
        $tarif->update($request->validated());

        return redirect()->back()->with('success', 'Kategori tarif iuran berhasil diperbarui.');
    }

    public function destroy(TarifIuran $tarif): RedirectResponse
    {
        // Cegah menghapus jika ada tagihan aktif yang menggunakannya
        if ($tarif->iurans()->exists() || $tarif->iuranHarians()->exists()) {
            return redirect()->back()->with('error', 'Tarif ini tidak dapat dihapus karena sudah digunakan pada riwayat tagihan iuran.');
        }

        $tarif->delete();

        return redirect()->back()->with('success', 'Kategori tarif iuran berhasil dihapus.');
    }
}
