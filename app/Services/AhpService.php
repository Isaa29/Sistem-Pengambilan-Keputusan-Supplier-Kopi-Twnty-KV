<?php

namespace App\Services;

use App\Models\AhpResult;
use App\Models\Criteria;
use App\Models\PairwiseComparison;
use App\Models\Ranking;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AhpService
{
    /** Tabel Random Index (RI) Saaty untuk n = 1..10 */
    public const RI = [
        1 => 0.00, 2 => 0.00, 3 => 0.58, 4 => 0.90, 5 => 1.12,
        6 => 1.24, 7 => 1.32, 8 => 1.41, 9 => 1.45, 10 => 1.49,
    ];

    /** Jumlah kriteria maksimum (sesuai tabel RI) */
    public const MAX_CRITERIA = 10;

    /** Batas konsistensi: CR <= 0,1 */
    public const CR_THRESHOLD = 0.1;

    /**
     * Nilai skala Saaty yang boleh dipilih (1-9 dan kebalikannya).
     */
    public static function scaleValues(): array
    {
        return [
            '9', '8', '7', '6', '5', '4', '3', '2', '1',
            '1/2', '1/3', '1/4', '1/5', '1/6', '1/7', '1/8', '1/9',
        ];
    }

    /**
     * Ubah nilai skala ("3" atau "1/3") menjadi angka desimal.
     */
    public static function parseValue(string $value): float
    {
        if (str_contains($value, '/')) {
            [$pembilang, $penyebut] = explode('/', $value, 2);

            return (float) $pembilang / (float) $penyebut;
        }

        return (float) $value;
    }

    /**
     * Cari nilai skala yang paling sesuai dengan angka desimal tersimpan.
     */
    public static function toScaleKey(float $value): string
    {
        foreach (self::scaleValues() as $key) {
            if (abs(self::parseValue($key) - $value) < 0.0005) {
                return $key;
            }
        }

        return '1';
    }

    /**
     * Tampilkan kebalikan dari sebuah nilai skala (untuk sel segitiga bawah matriks).
     */
    public static function formatReciprocal(float $value): string
    {
        $reciprocal = 1 / $value;

        if ($reciprocal >= 1) {
            return (string) round($reciprocal);
        }

        return '1/' . round($value);
    }

    /**
     * Daftar kriteria terurut alami berdasarkan kode (C1, C2, ..., C10).
     */
    public static function orderedCriterias(): Collection
    {
        return Criteria::all()
            ->sortBy('kode', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }

    /**
     * Hitung bobot, lambda max, CI, dan CR dari matriks perbandingan berpasangan.
     *
     * @param  array<int, array<int, float>>  $matrix  matriks n x n
     */
    public function compute(array $matrix): array
    {
        $n = count($matrix);

        if ($n < 1 || $n > self::MAX_CRITERIA) {
            throw new RuntimeException('Jumlah kriteria harus antara 1 sampai ' . self::MAX_CRITERIA . '.');
        }

        // Langkah 1: jumlahkan setiap kolom matriks
        $colSums = array_fill(0, $n, 0.0);
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $colSums[$j] += $matrix[$i][$j];
            }
        }

        // Langkah 2: normalisasi kolom, lalu rata-rata tiap baris = bobot prioritas
        $weights = [];
        for ($i = 0; $i < $n; $i++) {
            $rowTotal = 0.0;
            for ($j = 0; $j < $n; $j++) {
                // Pembagi nol tidak mungkin terjadi karena semua nilai matriks > 0,
                // tetapi tetap dijaga agar aman.
                $rowTotal += $colSums[$j] > 0 ? $matrix[$i][$j] / $colSums[$j] : 0.0;
            }
            $weights[$i] = $rowTotal / $n;
        }

        // Langkah 3: lambda max = rata-rata dari (A x w)_i / w_i
        $lambdaMax = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $aw = 0.0;
            for ($j = 0; $j < $n; $j++) {
                $aw += $matrix[$i][$j] * $weights[$j];
            }
            $lambdaMax += $weights[$i] > 0 ? $aw / $weights[$i] : 0.0;
        }
        $lambdaMax /= $n;

        // Langkah 4: Consistency Index, CI = (lambda max - n) / (n - 1)
        $ci = $n > 1 ? max(0.0, ($lambdaMax - $n) / ($n - 1)) : 0.0;

        // Langkah 5: Consistency Ratio, CR = CI / RI (RI = 0 untuk n <= 2, maka CR = 0)
        $ri = self::RI[$n];
        $cr = $ri > 0 ? $ci / $ri : 0.0;

        return [
            'weights' => $weights,
            'lambda_max' => $lambdaMax,
            'ci' => $ci,
            'cr' => $cr,
            'is_consistent' => round($cr, 6) <= self::CR_THRESHOLD,
        ];
    }

    /**
     * Bangun matriks dari input form (segitiga atas), hitung AHP, lalu simpan ke database.
     *
     * @param  Collection  $criterias  kriteria terurut
     * @param  array  $input  format: [criteria_id_1][criteria_id_2] => "3" atau "1/3"
     */
    public function saveFromInput(Collection $criterias, array $input): array
    {
        $ids = $criterias->pluck('id')->values()->all();
        $n = count($ids);

        if ($n < 2) {
            throw new RuntimeException('Minimal diperlukan 2 kriteria untuk melakukan perbandingan berpasangan.');
        }

        if ($n > self::MAX_CRITERIA) {
            throw new RuntimeException('Jumlah kriteria maksimum untuk AHP adalah ' . self::MAX_CRITERIA . '.');
        }

        // Matriks awal: diagonal = 1
        $matrix = [];
        for ($i = 0; $i < $n; $i++) {
            for ($j = 0; $j < $n; $j++) {
                $matrix[$i][$j] = 1.0;
            }
        }

        // Isi segitiga atas dari input, segitiga bawah otomatis kebalikannya
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                $raw = $input[$ids[$i]][$ids[$j]] ?? null;

                if (! is_scalar($raw) || ! in_array((string) $raw, self::scaleValues(), true)) {
                    throw new RuntimeException('Nilai perbandingan belum lengkap atau tidak valid. Pilih nilai skala 1-9 untuk setiap pasangan kriteria.');
                }

                $value = self::parseValue((string) $raw);
                $matrix[$i][$j] = $value;
                $matrix[$j][$i] = 1 / $value;
            }
        }

        $result = $this->compute($matrix);

        DB::transaction(function () use ($criterias, $ids, $n, $matrix, $result) {
            // Simpan seluruh sel matriks non-diagonal
            PairwiseComparison::query()->delete();

            $now = now();
            $rows = [];
            for ($i = 0; $i < $n; $i++) {
                for ($j = 0; $j < $n; $j++) {
                    if ($i === $j) {
                        continue;
                    }
                    $rows[] = [
                        'criteria_id_1' => $ids[$i],
                        'criteria_id_2' => $ids[$j],
                        'nilai' => round($matrix[$i][$j], 6),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
            PairwiseComparison::insert($rows);

            // Simpan bobot ke tabel kriteria
            foreach ($criterias->values() as $index => $criteria) {
                $criteria->update(['bobot' => round($result['weights'][$index], 6)]);
            }

            // Simpan ringkasan hasil (hanya satu baris terbaru)
            AhpResult::query()->delete();
            AhpResult::create([
                'cr' => round($result['cr'], 6),
                'ci' => round($result['ci'], 6),
                'lambda_max' => round($result['lambda_max'], 6),
                'is_consistent' => $result['is_consistent'],
            ]);

            // Bobot berubah, ranking lama tidak berlaku lagi
            Ranking::query()->delete();
        });

        return $result;
    }

    /**
     * Nilai perbandingan tersimpan: [criteria_id_1][criteria_id_2] => nilai.
     */
    public function storedValues(): array
    {
        $values = [];

        foreach (PairwiseComparison::all() as $row) {
            $values[$row->criteria_id_1][$row->criteria_id_2] = $row->nilai;
        }

        return $values;
    }

    /**
     * Hasil AHP terbaru (atau null jika belum pernah dihitung).
     */
    public function latestResult(): ?AhpResult
    {
        return AhpResult::latest('id')->first();
    }

    /**
     * Reset seluruh hasil AHP dan ranking.
     * Dipanggil saat kriteria ditambah atau dihapus karena matriks lama tidak lagi sesuai.
     */
    public function reset(): void
    {
        PairwiseComparison::query()->delete();
        AhpResult::query()->delete();
        Criteria::query()->update(['bobot' => 0]);
        Ranking::query()->delete();
    }
}
