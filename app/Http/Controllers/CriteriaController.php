<?php

namespace App\Http\Controllers;

use App\Models\Criteria;
use App\Models\Ranking;
use App\Services\AhpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

class CriteriaController extends Controller
{
    public function index(AhpService $ahp): View
    {
        $criterias = AhpService::orderedCriterias();
        $stored = $ahp->storedValues();

        // Nilai terpilih untuk setiap sel segitiga atas matriks (default 1)
        $selected = [];
        foreach ($criterias as $i => $c1) {
            foreach ($criterias as $j => $c2) {
                if ($i < $j) {
                    $selected[$c1->id][$c2->id] = AhpService::toScaleKey((float) ($stored[$c1->id][$c2->id] ?? 1.0));
                }
            }
        }

        $result = $ahp->latestResult();
        $hasWeights = $result !== null && $criterias->sum('bobot') > 0;

        return view('kriteria.index', [
            'criterias' => $criterias,
            'selected' => $selected,
            'scale' => AhpService::scaleValues(),
            'result' => $result,
            'hasWeights' => $hasWeights,
            'maxCriteria' => AhpService::MAX_CRITERIA,
        ]);
    }

    public function create(): View
    {
        return view('kriteria.form', [
            'criteria' => new Criteria(['kode' => $this->nextKode(), 'tipe' => 'benefit']),
        ]);
    }

    public function store(Request $request, AhpService $ahp): RedirectResponse
    {
        if (Criteria::count() >= AhpService::MAX_CRITERIA) {
            return back()->withInput()->with('error', 'Jumlah kriteria maksimum adalah ' . AhpService::MAX_CRITERIA . '.');
        }

        Criteria::create($this->validated($request));

        // Kriteria baru membuat matriks lama tidak sesuai, jadi hasil AHP dan ranking direset
        $ahp->reset();

        return redirect()->route('kriteria.index')
            ->with('success', 'Kriteria berhasil ditambahkan. Hasil AHP dan ranking direset, silakan isi ulang matriks perbandingan lalu hitung bobot.');
    }

    public function edit(Criteria $criteria): View
    {
        return view('kriteria.form', ['criteria' => $criteria]);
    }

    public function update(Request $request, Criteria $criteria): RedirectResponse
    {
        $criteria->update($this->validated($request, $criteria));

        // Perubahan tipe (benefit/cost) memengaruhi TOPSIS, jadi ranking lama dihapus
        if ($criteria->wasChanged('tipe')) {
            Ranking::query()->delete();
        }

        return redirect()->route('kriteria.index')->with('success', 'Kriteria berhasil diperbarui.');
    }

    public function destroy(Criteria $criteria, AhpService $ahp): RedirectResponse
    {
        $criteria->delete(); // nilai supplier dan perbandingan terkait ikut terhapus (cascade)

        $ahp->reset();

        return redirect()->route('kriteria.index')
            ->with('success', 'Kriteria berhasil dihapus. Hasil AHP dan ranking direset, silakan hitung ulang bobot.');
    }

    /**
     * Simpan matriks perbandingan berpasangan dan hitung bobot AHP.
     */
    public function saveAhp(Request $request, AhpService $ahp): RedirectResponse
    {
        $criterias = AhpService::orderedCriterias();

        try {
            $result = $ahp->saveFromInput($criterias, (array) $request->input('nilai', []));
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        if ($result['is_consistent']) {
            return redirect()->route('kriteria.index')
                ->with('success', 'Bobot kriteria berhasil dihitung. Matriks konsisten (CR ≤ 0,1).');
        }

        return redirect()->route('kriteria.index')
            ->with('warning', 'Bobot tersimpan, tetapi matriks TIDAK konsisten (CR > 0,1). Perbaiki nilai perbandingan agar ranking dapat dihitung.');
    }

    private function validated(Request $request, ?Criteria $criteria = null): array
    {
        return $request->validate([
            'kode' => ['required', 'string', 'max:20', Rule::unique('criterias', 'kode')->ignore($criteria?->id)],
            'nama' => ['required', 'string', 'max:100'],
            'tipe' => ['required', Rule::in(['benefit', 'cost'])],
        ], [
            'kode.required' => 'Kode kriteria wajib diisi.',
            'kode.max' => 'Kode kriteria maksimal 20 karakter.',
            'kode.unique' => 'Kode kriteria sudah digunakan.',
            'nama.required' => 'Nama kriteria wajib diisi.',
            'nama.max' => 'Nama kriteria maksimal 100 karakter.',
            'tipe.required' => 'Tipe kriteria wajib dipilih.',
            'tipe.in' => 'Tipe kriteria harus benefit atau cost.',
        ]);
    }

    private function nextKode(): string
    {
        $n = Criteria::count() + 1;

        while (Criteria::where('kode', 'C' . $n)->exists()) {
            $n++;
        }

        return 'C' . $n;
    }
}
