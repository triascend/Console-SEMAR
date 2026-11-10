<?php

namespace App\Http\Controllers;

use App\Services\IuranService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicIuranController extends Controller
{
    public function __construct(
        protected IuranService $iuranService
    ) {}

    public function index(Request $request): Response
    {
        $tahun = (int) $request->input('tahun', date('Y'));
        $search = trim((string) $request->input('search', ''));

        $matrix = $this->iuranService->getMatrixData($tahun, $search ?: null);

        return Inertia::render('Public/CekIuran', [
            'matrix' => $matrix,
            'filters' => [
                'tahun' => $tahun,
                'search' => $search,
            ],
            'availableYears' => range((int) date('Y') - 2, (int) date('Y') + 1),
        ]);
    }
}
