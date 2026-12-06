<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CriteriaSeeder::class,   // harus sebelum SupplierSeeder
            SupplierSeeder::class,
        ]);
    }
}
