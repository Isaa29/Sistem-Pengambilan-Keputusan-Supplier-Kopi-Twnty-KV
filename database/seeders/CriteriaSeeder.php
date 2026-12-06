<?php

namespace Database\Seeders;

use App\Models\Criteria;
use Illuminate\Database\Seeder;

class CriteriaSeeder extends Seeder
{
    public function run(): void
    {
        // 4 kriteria pemilihan supplier kopi (Harga bertipe cost, lainnya benefit)
        $kriteria = [
            ['kode' => 'C1', 'nama' => 'Kualitas (%)',              'tipe' => 'benefit'],
            ['kode' => 'C2', 'nama' => 'Harga (Rp/kg)',         'tipe' => 'cost'],
            ['kode' => 'C3', 'nama' => 'Kapasitas (kg)',        'tipe' => 'benefit'],
            ['kode' => 'C4', 'nama' => 'Ketepatan Pengiriman (%)',  'tipe' => 'benefit'],
        ];

        foreach ($kriteria as $item) {
            Criteria::updateOrCreate(
                ['kode' => $item['kode']],
                ['nama' => $item['nama'], 'tipe' => $item['tipe']]
            );
        }
    }
}
