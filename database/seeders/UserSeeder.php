<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $roleIds = Role::query()->pluck('id', 'name');
        $branchIds = Branch::query()->whereIn('code', ['BJM', 'SMD', 'BNT'])->pluck('id', 'code');

        $accounts = [
            ['owner@laundry.test', 'Pemilik Usaha', 'owner', ['BJM', 'SMD', 'BNT']],
            ['admin.bjm@laundry.test', 'Admin Balikpapan', 'admin_cabang', ['BJM']],
            ['kasir.bjm@laundry.test', 'Kasir Balikpapan', 'kasir', ['BJM']],
            ['kasir.smd@laundry.test', 'Kasir Samarinda', 'kasir', ['SMD']],
            ['operator.bjm@laundry.test', 'Operator Balikpapan', 'operator', ['BJM']],
            ['admin.bnt@laundry.test', 'Admin Bontang', 'admin_cabang', ['BNT']],
        ];

        foreach ($accounts as [$email, $name, $roleName, $branchCodes]) {
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => 'password',
                'role_id' => $roleIds[$roleName],
                'email_verified_at' => now(),
            ]);

            $assignments = [];

            foreach ($branchCodes as $index => $branchCode) {
                $assignments[$branchIds[$branchCode]] = ['is_default' => $index === 0];
            }

            $user->branches()->syncWithoutDetaching($assignments);
        }
    }
}
