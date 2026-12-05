<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::upsert([
            ['name' => 'owner', 'description' => 'Pemilik usaha dengan akses ke semua cabang'],
            ['name' => 'admin_cabang', 'description' => 'Admin operasional cabang'],
            ['name' => 'kasir', 'description' => 'Kasir dan penerimaan order'],
            ['name' => 'operator', 'description' => 'Operator produksi'],
            ['name' => 'keuangan', 'description' => 'Petugas keuangan'],
        ], ['name'], ['description']);
    }
}
