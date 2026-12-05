<?php

namespace Database\Seeders;

use App\Models\Branch;
use Illuminate\Database\Seeder;

class BranchSeeder extends Seeder
{
    public function run(): void
    {
        Branch::firstOrCreate(['code' => 'BJM'], [
            'name' => 'Cabang Balikpapan',
            'phone' => '0542-111111',
            'address' => 'Jl. Contoh No. 1, Balikpapan',
        ]);

        Branch::firstOrCreate(['code' => 'SMD'], [
            'name' => 'Cabang Samarinda',
            'phone' => '0541-222222',
            'address' => 'Jl. Contoh No. 2, Samarinda',
        ]);

        Branch::firstOrCreate(['code' => 'BNT'], [
            'name' => 'Cabang Bontang',
            'phone' => '0548-333333',
            'address' => 'Jl. Contoh No. 3, Bontang',
        ]);
    }
}
