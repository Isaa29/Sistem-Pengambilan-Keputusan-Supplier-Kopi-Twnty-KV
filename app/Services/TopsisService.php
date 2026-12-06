<?php

namespace App\Services;

use App\Models\AhpResult;
use App\Models\Ranking;
use App\Models\Supplier;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class TopsisService
{
    /**
     * Hitung ranking TOPSIS, simpan ke tabel rankings, lalu kembalikan hasilnya.
     *
     * @throws RuntimeException jika syarat perhitungan belum terpenuhi
     */
    public function calculate(): Collection
    {
        // ---------- Validasi ----------
        $criterias = AhpService::orderedCriterias();

        if ($criterias->isEmpty()) {
            throw new RuntimeException('Belum ada kriteria. Tambahkan kriteria terlebih dahulu.');
        }

        $ahp = AhpResult::latest('id')->first();

        if (! $ahp || $criterias->sum('bobot') <= 0) {
            throw new RuntimeException('Bobot kriteria belum dihitung. Isi matriks perbandingan berpasangan di menu Kelola Kriteria terlebih dahulu.');
        }

        if (! $ahp->is_consistent) {
            throw new RuntimeException(
                'Matriks perbandingan AHP belum konsisten (CR = ' . number_format($ahp->cr, 4, ',', '.') . '). '
                . 'Perbaiki nilai perbandingan hingga CR ≤ 0,1 sebelum menghitung ranking.'
            );
        }

        $suppliers = Supplier::with('scores')->get()
            ->sortBy('kode', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        if ($suppliers->count() < 2) {
            throw new RuntimeException('Minimal diperlukan 2 supplier untuk menghitung ranking.');
        }

        $m = $suppliers->count();   // jumlah alternatif (supplier)
        $n = $criterias->count();   // jumlah kriteria

        // ---------- Langkah 1: matriks keputusan X (supplier x kriteria) ----------
        $x = [];
        foreach ($suppliers as $i => $supplier) {
            $scores = $supplier->scores->pluck('nilai', 'criteria_id');

            foreach ($criterias as $j => $criteria) {
                if (! $scores->has($criteria->id)) {
                    throw new RuntimeException(
                        'Supplier "' . $supplier->nama . '" belum memiliki nilai untuk kriteria "' . $criteria->nama . '". '
                        . 'Lengkapi pada menu Kelola Supplier.'
                    );
                }

                $x[$i][$j] = (float) $scores[$criteria->id];
            }
        }

        // Bobot AHP dinormalkan terhadap totalnya agar jumlahnya tepat 1 (menghindari selisih pembulatan)
        $totalBobot = (float) $criterias->sum('bobot');
        $w = [];
        foreach ($criterias as $j => $criteria) {
            $w[$j] = $criteria->bobot / $totalBobot;
        }

        // ---------- Langkah 2: normalisasi vektor, r_ij = x_ij / akar(jumlah x_ij kuadrat) ----------
        $r = [];
        for ($j = 0; $j < $n; $j++) {
            $sumSquare = 0.0;
            for ($i = 0; $i < $m; $i++) {
                $sumSquare += $x[$i][$j] ** 2;
            }
            $divisor = sqrt($sumSquare);

            for ($i = 0; $i < $m; $i++) {
                // Jika seluruh nilai kolom 0, pembagi = 0, maka hasil normalisasi dianggap 0
                $r[$i][$j] = $divisor > 0 ? $x[$i][$j] / $divisor : 0.0;
            }
        }

        // ---------- Langkah 3: normalisasi terbobot, y_ij = w_j x r_ij ----------
        $y = [];
        for ($i = 0; $i < $m; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $y[$i][$j] = $w[$j] * $r[$i][$j];
            }
        }

        // ---------- Langkah 4: solusi ideal positif (A+) dan negatif (A-) ----------
        // Benefit: A+ = nilai maksimum, A- = nilai minimum. Cost: kebalikannya.
        $idealPlus = [];
        $idealMinus = [];
        foreach ($criterias as $j => $criteria) {
            $column = array_column($y, $j);
            $max = max($column);
            $min = min($column);

            if ($criteria->tipe === 'cost') {
                $idealPlus[$j] = $min;
                $idealMinus[$j] = $max;
            } else {
                $idealPlus[$j] = $max;
                $idealMinus[$j] = $min;
            }
        }

        // ---------- Langkah 5 & 6: jarak Euclidean D+ dan D-, lalu skor V = D- / (D+ + D-) ----------
        $results = [];
        foreach ($suppliers as $i => $supplier) {
            $sumPlus = 0.0;
            $sumMinus = 0.0;

            for ($j = 0; $j < $n; $j++) {
                $sumPlus += ($y[$i][$j] - $idealPlus[$j]) ** 2;
                $sumMinus += ($y[$i][$j] - $idealMinus[$j]) ** 2;
            }

            $dPlus = sqrt($sumPlus);
            $dMinus = sqrt($sumMinus);
            $denominator = $dPlus + $dMinus;

            $results[] = [
                'supplier_id' => $supplier->id,
                'kode' => $supplier->kode,
                // Jika D+ dan D- sama-sama 0 (semua supplier identik), skor = 0
                'skor' => $denominator > 0 ? round($dMinus / $denominator, 6) : 0.0,
            ];
        }

        // ---------- Langkah 7: urutkan menurun berdasarkan skor (seri diurutkan menurut kode) ----------
        usort($results, function (array $a, array $b) {
            if ($a['skor'] === $b['skor']) {
                return strnatcasecmp($a['kode'], $b['kode']);
            }

            return $b['skor'] <=> $a['skor'];
        });

        // ---------- Simpan ke tabel rankings ----------
        DB::transaction(function () use ($results) {
            Ranking::query()->delete();

            foreach ($results as $index => $row) {
                Ranking::create([
                    'supplier_id' => $row['supplier_id'],
                    'skor' => $row['skor'],
                    'peringkat' => $index + 1,
                ]);
            }
        });

        return Ranking::with('supplier')->orderBy('peringkat')->get();
    }
}
