<?php

namespace App\Http\Controllers;

use App\Models\Ranking;
use App\Models\Supplier;
use App\Models\SupplierScore;
use App\Services\AhpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $suppliers = Supplier::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('kode', 'like', "%{$search}%")
                        ->orWhere('nama', 'like', "%{$search}%")
                        ->orWhere('asal', 'like', "%{$search}%");
                });
            })
            ->orderBy('kode')
            ->paginate(10)
            ->withQueryString();

        return view('supplier.index', [
            'suppliers' => $suppliers,
            'search' => $search,
        ]);
    }

    public function create(): View
    {
        return view('supplier.form', [
            'supplier' => new Supplier(['kode' => $this->nextKode()]),
            'criterias' => AhpService::orderedCriterias(),
            'scores' => collect(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $criterias = AhpService::orderedCriterias();
        $data = $this->validated($request, $criterias);

        DB::transaction(function () use ($data, $criterias) {
            $supplier = Supplier::create([
                'kode' => $data['kode'],
                'nama' => $data['nama'],
                'asal' => $data['asal'],
                'kontak' => $data['kontak'],
            ]);

            $this->saveScores($supplier, $criterias, $data['nilai'] ?? []);

            // Data berubah, ranking lama tidak berlaku lagi
            Ranking::query()->delete();
        });

        return redirect()->route('supplier.index')
            ->with('success', 'Supplier berhasil ditambahkan. Hitung ulang ranking agar hasil terbaru muncul.');
    }

    public function edit(Supplier $supplier): View
    {
        return view('supplier.form', [
            'supplier' => $supplier,
            'criterias' => AhpService::orderedCriterias(),
            'scores' => $supplier->scores()->pluck('nilai', 'criteria_id'),
        ]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $criterias = AhpService::orderedCriterias();
        $data = $this->validated($request, $criterias, $supplier);

        DB::transaction(function () use ($supplier, $data, $criterias) {
            $supplier->update([
                'kode' => $data['kode'],
                'nama' => $data['nama'],
                'asal' => $data['asal'],
                'kontak' => $data['kontak'],
            ]);

            $this->saveScores($supplier, $criterias, $data['nilai'] ?? []);

            Ranking::query()->delete();
        });

        return redirect()->route('supplier.index')
            ->with('success', 'Supplier berhasil diperbarui. Hitung ulang ranking agar hasil terbaru muncul.');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        DB::transaction(function () use ($supplier) {
            $supplier->delete(); // nilai dan ranking supplier ikut terhapus (cascade)
            Ranking::query()->delete();
        });

        return redirect()->route('supplier.index')
            ->with('success', 'Supplier berhasil dihapus. Hitung ulang ranking agar hasil terbaru muncul.');
    }

    private function validated(Request $request, Collection $criterias, ?Supplier $supplier = null): array
    {
        $rules = [
            'kode' => ['required', 'string', 'max:20', Rule::unique('suppliers', 'kode')->ignore($supplier?->id)],
            'nama' => ['required', 'string', 'max:150'],
            'asal' => ['required', 'string', 'max:100'],
            'kontak' => ['required', 'string', 'max:100'],
        ];

        $messages = [
            'kode.required' => 'Kode supplier wajib diisi.',
            'kode.max' => 'Kode supplier maksimal 20 karakter.',
            'kode.unique' => 'Kode supplier sudah digunakan.',
            'nama.required' => 'Nama supplier wajib diisi.',
            'nama.max' => 'Nama supplier maksimal 150 karakter.',
            'asal.required' => 'Asal/negara wajib diisi.',
            'asal.max' => 'Asal/negara maksimal 100 karakter.',
            'kontak.max' => 'Kontak maksimal 100 karakter.',
            'kontak.required' => 'Kontak wajib diisi.',
            'kontak.max' => 'Kontak maksimal 100 karakter.',
        ];

        foreach ($criterias as $criteria) {
            $key = 'nilai.' . $criteria->id;
            $rules[$key] = ['required', 'numeric', 'min:0', 'max:999999'];
            $messages[$key . '.required'] = 'Nilai ' . $criteria->nama . ' wajib diisi.';
            $messages[$key . '.numeric'] = 'Nilai ' . $criteria->nama . ' harus berupa angka.';
            $messages[$key . '.min'] = 'Nilai ' . $criteria->nama . ' tidak boleh negatif.';
            $messages[$key . '.max'] = 'Nilai ' . $criteria->nama . ' terlalu besar.';
        }

        return $request->validate($rules, $messages);
    }

    private function saveScores(Supplier $supplier, Collection $criterias, array $nilai): void
    {
        foreach ($criterias as $criteria) {
            SupplierScore::updateOrCreate(
                ['supplier_id' => $supplier->id, 'criteria_id' => $criteria->id],
                ['nilai' => round((float) ($nilai[$criteria->id] ?? 0), 2)]
            );
        }
    }

    private function nextKode(): string
    {
        $n = Supplier::count() + 1;

        while (Supplier::where('kode', sprintf('S%02d', $n))->exists()) {
            $n++;
        }

        return sprintf('S%02d', $n);
    }
}
