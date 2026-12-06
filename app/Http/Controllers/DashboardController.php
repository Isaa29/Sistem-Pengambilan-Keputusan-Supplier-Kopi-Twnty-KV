<?php

namespace App\Http\Controllers;

use App\Models\AhpResult;
use App\Models\Ranking;
use App\Models\Supplier;
use App\Services\AhpService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $criterias = AhpService::orderedCriterias();
        $ahp = AhpResult::latest('id')->first();
        $hasWeights = $ahp !== null && $criterias->sum('bobot') > 0;

        // Ranking tersimpan (hasil perhitungan TOPSIS terakhir), sudah urut dari skor tertinggi
        $rankings = Ranking::with('supplier')->orderBy('peringkat')->get();

        return view('dashboard', [
            'supplierCount' => Supplier::count(),
            'criteriaCount' => $criterias->count(),
            'best' => $rankings->first(),
            'ahp' => $ahp,
            'hasWeights' => $hasWeights,
            'criterias' => $criterias,
            'rankings' => $rankings,
            'top5' => $rankings->take(5),
            // Warna donut & legenda (dipakai bergantian jika kriteria lebih dari 10)
            'palette' => [
                '#4f46e5', '#7a4a2b', '#0ea5e9', '#f59e0b', '#16a34a',
                '#e11d48', '#8b5cf6', '#14b8a6', '#f97316', '#64748b',
            ],
        ]);
    }
}
