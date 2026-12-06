<?php

namespace App\Http\Controllers;

use App\Models\Ranking;
use App\Models\Supplier;
use App\Models\SupplierScore;
use App\Services\AhpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DatasetController extends Controller
{
    public function index(): View
    {
        $criterias = AhpService::orderedCriterias();

        $suppliers = Supplier::with('scores')->get()
            ->sortBy('kode', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        // Contoh format CSV untuk ditampilkan di halaman
        $sampleHeader = implode(';', array_merge(['kode', 'nama', 'asal', 'kontak'], $criterias->pluck('kode')->all()));
        $sampleRow = implode(';', array_merge(
            ['S16', 'Contoh Supplier Baru', 'Jawa Barat, Indonesia', '0812-0000-0000'],
            $this->sampleValues($criterias->count())
        ));

        return view('dataset.index', [
            'criterias' => $criterias,
            'suppliers' => $suppliers,
            'sampleHeader' => $sampleHeader,
            'sampleRow' => $sampleRow,
        ]);
    }

    /**
     * Export matriks keputusan ke CSV (pemisah titik koma, desimal koma, kompatibel dengan Excel Indonesia).
     */
    public function export(): StreamedResponse
    {
        $criterias = AhpService::orderedCriterias();
        $suppliers = Supplier::with('scores')->get()
            ->sortBy('kode', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $filename = 'dataset-supplier-' . now()->format('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($criterias, $suppliers) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // BOM UTF-8 agar Excel membaca karakter dengan benar

            fputcsv(
                $out,
                array_merge(['kode', 'nama', 'asal', 'kontak'], $criterias->pluck('kode')->all()),
                ';', '"', '\\'
            );

            foreach ($suppliers as $supplier) {
                $scores = $supplier->scores->pluck('nilai', 'criteria_id');

                $row = [$supplier->kode, $supplier->nama, $supplier->asal, $supplier->kontak ?? ''];
                foreach ($criterias as $criteria) {
                    $row[] = $scores->has($criteria->id)
                        ? number_format((float) $scores[$criteria->id], 2, ',', '')
                        : '';
                }

                fputcsv($out, $row, ';', '"', '\\');
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Unduh file contoh format CSV sesuai kriteria yang ada saat ini.
     */
    public function sample(): StreamedResponse
    {
        $criterias = AhpService::orderedCriterias();

        return response()->streamDownload(function () use ($criterias) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv(
                $out,
                array_merge(['kode', 'nama', 'asal', 'kontak'], $criterias->pluck('kode')->all()),
                ';', '"', '\\'
            );
            fputcsv(
                $out,
                array_merge(['S16', 'Contoh Supplier Baru', 'Jawa Barat, Indonesia', '0812-0000-0000'], $this->sampleValues($criterias->count())),
                ';', '"', '\\'
            );
            fputcsv(
                $out,
                array_merge(['S17', 'Contoh Supplier Kedua', 'Bali, Indonesia', '0812-0000-0001'], array_reverse($this->sampleValues($criterias->count()))),
                ';', '"', '\\'
            );

            fclose($out);
        }, 'contoh-dataset-supplier.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Import CSV: supplier dengan kode yang sudah ada diperbarui, kode baru ditambahkan.
     */
    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:2048'],
        ], [
            'file.required' => 'Pilih file CSV terlebih dahulu.',
            'file.file' => 'File yang diunggah tidak valid.',
            'file.mimes' => 'File harus berformat CSV.',
            'file.max' => 'Ukuran file maksimal 2 MB.',
        ]);

        $criterias = AhpService::orderedCriterias();

        if ($criterias->isEmpty()) {
            return back()->with('error', 'Belum ada kriteria. Tambahkan kriteria terlebih dahulu sebelum import dataset.');
        }

        // Baca isi file, buang BOM, dan pastikan encoding UTF-8
        $content = (string) file_get_contents($request->file('file')->getRealPath());
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        if (! mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        // Deteksi pemisah kolom dari baris pertama: ";" atau ","
        $firstLine = (string) strtok($content, "\r\n");
        $delimiter = substr_count($firstLine, ';') >= substr_count($firstLine, ',') ? ';' : ',';

        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        // ---------- Header ----------
        $header = fgetcsv($stream, 0, $delimiter, '"', '\\');
        if (! $header) {
            fclose($stream);

            return back()->withErrors(['file' => 'File CSV kosong atau header tidak terbaca.']);
        }
        $header = array_map(fn ($h) => mb_strtolower(trim((string) $h)), $header);

        $missing = [];
        $kodeIdx = array_search('kode', $header, true);
        $namaIdx = array_search('nama', $header, true);
        $asalIdx = array_search('asal', $header, true);
        $kontakIdx = array_search('kontak', $header, true);

        if ($kodeIdx === false) {
            $missing[] = 'kode';
        }
        if ($namaIdx === false) {
            $missing[] = 'nama';
        }
        if ($asalIdx === false) {
            $missing[] = 'asal';
        }
        if ($kontakIdx === false) {
            $missing[] = 'kontak';
        }

        // Petakan kolom kriteria (dicocokkan lewat kode atau nama kriteria)
        $criteriaColumns = [];
        foreach ($criterias as $criteria) {
            $idx = array_search(mb_strtolower($criteria->kode), $header, true);
            if ($idx === false) {
                $idx = array_search(mb_strtolower($criteria->nama), $header, true);
            }

            if ($idx === false) {
                $missing[] = $criteria->kode;
            } else {
                $criteriaColumns[$criteria->id] = $idx;
            }
        }

        if (! empty($missing)) {
            fclose($stream);

            return back()->withErrors([
                'file' => 'Kolom berikut tidak ditemukan pada header CSV: ' . implode(', ', $missing) . '.',
            ]);
        }

        // ---------- Baca & validasi baris ----------
        $rows = [];
        $errors = [];
        $line = 1;

        while (($row = fgetcsv($stream, 0, $delimiter, '"', '\\')) !== false) {
            $line++;

            // Lewati baris kosong
            if (count($row) === 1 && trim((string) $row[0]) === '') {
                continue;
            }

            $kode = trim((string) ($row[$kodeIdx] ?? ''));
            $nama = trim((string) ($row[$namaIdx] ?? ''));
            $asal = trim((string) ($row[$asalIdx] ?? ''));
            $kontak = trim((string) ($row[$kontakIdx] ?? ''));
            $rowErrors = [];
            if ($kode === '' || mb_strlen($kode) > 20) {
                $rowErrors[] = 'kode wajib diisi (maksimal 20 karakter)';
            }
            if ($nama === '' || mb_strlen($nama) > 150) {
                $rowErrors[] = 'nama wajib diisi (maksimal 150 karakter)';
            }
            if ($asal === '' || mb_strlen($asal) > 100) {
                $rowErrors[] = 'asal wajib diisi (maksimal 100 karakter)';
            }
            if ($kontak === '' || mb_strlen($kontak) > 100) {
                $rowErrors[] = 'kontak wajib diisi (maksimal 100 karakter)';
            }

            $scores = [];
            foreach ($criteriaColumns as $criteriaId => $idx) {
                // Terima desimal dengan koma maupun titik
                $raw = str_replace(',', '.', trim((string) ($row[$idx] ?? '')));

                if ($raw === '' || ! is_numeric($raw) || (float) $raw < 0 || (float) $raw > 999999) {
                    $rowErrors[] = 'nilai kolom ' . strtoupper($header[$idx]) . ' tidak valid';
                } else {
                    $scores[$criteriaId] = round((float) $raw, 2);
                }
            }

            if (! empty($rowErrors)) {
                $errors[] = 'Baris ' . $line . ': ' . implode('; ', $rowErrors) . '.';

                continue;
            }

            $payload = ['nama' => $nama, 'asal' => $asal, 'kontak' => $kontak];
            $rows[] = ['kode' => $kode, 'payload' => $payload, 'scores' => $scores];
        }
        fclose($stream);

        if (! empty($errors)) {
            $total = count($errors);
            $errors = array_slice($errors, 0, 15);
            if ($total > 15) {
                $errors[] = 'Terdapat ' . ($total - 15) . ' baris lain yang juga bermasalah.';
            }
            array_unshift($errors, 'Import dibatalkan, tidak ada data yang disimpan. Perbaiki file CSV berikut ini:');

            return back()->withErrors(['file' => $errors]);
        }

        if (empty($rows)) {
            return back()->withErrors(['file' => 'File CSV tidak berisi data supplier.']);
        }

        // ---------- Simpan ----------
        $created = 0;
        $updated = 0;

        DB::transaction(function () use ($rows, &$created, &$updated) {
            foreach ($rows as $data) {
                $supplier = Supplier::where('kode', $data['kode'])->first();

                if ($supplier) {
                    $supplier->update($data['payload']);
                    $updated++;
                } else {
                    $supplier = Supplier::create(array_merge(['kode' => $data['kode']], $data['payload']));
                    $created++;
                }

                foreach ($data['scores'] as $criteriaId => $nilai) {
                    SupplierScore::updateOrCreate(
                        ['supplier_id' => $supplier->id, 'criteria_id' => $criteriaId],
                        ['nilai' => $nilai]
                    );
                }
            }

            // Data berubah, ranking lama tidak berlaku lagi
            Ranking::query()->delete();
        });

        return redirect()->route('dataset.index')->with(
            'success',
            "Import selesai: {$created} supplier baru ditambahkan, {$updated} supplier diperbarui. Hitung ulang ranking agar hasil terbaru muncul."
        );
    }

    /**
     * Nilai contoh (format desimal koma) untuk sejumlah kriteria.
     */
    private function sampleValues(int $count): array
    {
        $values = [];
        for ($i = 0; $i < $count; $i++) {
            $values[] = number_format(7 + ($i % 3) * 0.5, 2, ',', '');
        }

        return $values;
    }
}
