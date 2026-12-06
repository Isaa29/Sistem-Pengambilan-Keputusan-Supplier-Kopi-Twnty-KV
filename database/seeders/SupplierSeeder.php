<?php

namespace Database\Seeders;

use App\Models\Criteria;
use App\Models\Supplier;
use App\Models\SupplierScore;
use Illuminate\Database\Seeder;

class SupplierSeeder extends Seeder
{
    public function run(): void
    {
        // Nilai per kriteria, dipetakan lewat kode kriteria:
        // C1 Kualitas (%), C2 Harga (Rp/kg), C3 Kapasitas (kg/bulan), C4 Ketepatan Pengiriman (%)
        $data = [
            ['S01', 'Gayo Lestari Coffee',     'Aceh, Indonesia',                '0812-1000-0001', ['C1' => 88, 'C2' => 95000,  'C3' => 5000, 'C4' => 96]],
            ['S02', 'Toraja Highland Estate',  'Sulawesi Selatan, Indonesia',    '0812-1000-0002', ['C1' => 90, 'C2' => 110000, 'C3' => 3500, 'C4' => 92]],
            ['S03', 'Kintamani Bali Roasters', 'Bali, Indonesia',                '0812-1000-0003', ['C1' => 84, 'C2' => 85000,  'C3' => 4000, 'C4' => 90]],
            ['S04', 'Bajawa Flores Sejahtera', 'Nusa Tenggara Timur, Indonesia', '0812-1000-0004', ['C1' => 86, 'C2' => 90000,  'C3' => 6500, 'C4' => 94]],
            ['S05', 'Ijen Raung Estate',       'Jawa Timur, Indonesia',          '0812-1000-0005', ['C1' => 82, 'C2' => 78000,  'C3' => 7500, 'C4' => 88]],
        ];

        // Peta kode kriteria -> id
        $kriteriaIds = Criteria::pluck('id', 'kode');

        foreach ($data as [$kode, $nama, $asal, $kontak, $nilai]) {
            $supplier = Supplier::updateOrCreate(
                ['kode' => $kode],
                ['nama' => $nama, 'asal' => $asal, 'kontak' => $kontak]
            );

            foreach ($nilai as $kodeKriteria => $skor) {
                SupplierScore::updateOrCreate(
                    ['supplier_id' => $supplier->id, 'criteria_id' => $kriteriaIds[$kodeKriteria]],
                    ['nilai' => $skor]
                );
            }
        }
    }
}
