<?php

namespace App\Http\Controllers;

use App\Models\AhpResult;
use App\Models\Ranking;
use App\Services\AhpService;
use App\Services\TopsisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class RankingController extends Controller
{
    public function index(): View
    {
        $rankings = Ranking::with('supplier')->orderBy('peringkat')->get();

        $criterias = AhpService::orderedCriterias();
        $ahp = AhpResult::latest('id')->first();

        // Syarat TOPSIS: bobot AHP ada dan matriks konsisten
        $ahpReady = $ahp !== null && $criterias->sum('bobot') > 0 && $ahp->is_consistent;

        return view('ranking.index', [
            'rankings' => $rankings,
            'ahp' => $ahp,
            'ahpReady' => $ahpReady,
            'calculatedAt' => $rankings->max('updated_at'),
        ]);
    }

    public function calculate(TopsisService $topsis): RedirectResponse
    {
        try {
            $topsis->calculate();
        } catch (RuntimeException $e) {
            // Pesan error ramah dari service (bobot belum ada, CR > 0,1, data belum lengkap, dst.)
            return redirect()->route('ranking.index')->with('error', $e->getMessage());
        }

        return redirect()->route('ranking.index')->with('success', 'Ranking berhasil dihitung dan disimpan.');
    }
}
