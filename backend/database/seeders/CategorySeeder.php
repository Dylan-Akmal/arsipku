<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            'SIM',
            'STNK',
            'Pajak Kendaraan',
            'Paspor',
            'BPJS',
            'Garansi Barang',
            'Lainnya',
        ];

        foreach ($defaults as $name) {
            // user_id null = kategori bawaan; aman dijalankan berulang kali
            Category::firstOrCreate(['user_id' => null, 'name' => $name]);
        }
    }
}
